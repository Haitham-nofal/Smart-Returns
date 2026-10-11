<?php

namespace App\Services\Auth;

use App\Exceptions\InvalidCredentialException;
use App\Models\Otp;
use App\Models\PasswordResetToken;
use App\Models\RefreshToken;
use App\Models\SellerUser;
use App\Models\Two_factorModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Illuminate\Support\Str;

class AuthService
{
    public function login(string $email, string $password)
    {
        $user = SellerUser::query()->where('email', $email)->first();
        if (!$user || !Hash::check($password, $user->password)) {
            throw new InvalidCredentialException;
        }
        // $user->load('seller');
        // if ($user->seller->status !== 'active') {
        //     throw new InvalidCredentialException;
        // }
        if ($user->two_factor_enabled) {
            if (!$user->two_factor_type) {
                throw new RuntimeException('2fa type is not configure');
            }
            return $this->startTwoFactorVerification($user, $user->two_factor_type);
        }
        $refreshToken = $this->createRefreshToken($user);
        $token = auth('api')->claims([
            'token_id' => $refreshToken['token_id'],
        ])->login($user);
        $user->update(['last_login_at' => now()]);

        return [
            'requires_2fa' => false,
            'user' => $user,
            'access_token' => $token,
            'refresh_token' => $refreshToken['refreshToken'],
        ];
    }
    private function startTwoFactorVerification(SellerUser $user, string $type)
    {
        $identifier = match ($type) {
            'sms' => $user->phone,
            'email' => $user->email,
            default => null
        };
        if ($identifier === null) {
            throw new RuntimeException('unsupported 2fa type');
        }
        //    $otp_code = random_int(100000,999999); for production
        $challenge_code = Str::random(64);
        $challenge = Two_factorModel::query()->create([
            "seller_user_id" => $user->id,
            "token_hash" => hash('sha256', $challenge_code),
            "expires_at" => now()->addMinutes(5),
        ]);
        $otp = Otp::query()->create([
            "seller_user_id" => $user->id,
            "channel" => $type,
            "identifier" => $identifier,
            "code" => '123456',
            "action" => "login_2fa",
            "expires_at" => now()->addMinutes(5),
            "two_factor_challenge_id" => $challenge->id,
        ]);
        return [
            'requires_2fa' => true,
            'channel' => $otp->channel,
            'challenge_token' => $challenge_code,
            'otp'=>'123456'
        ];
    }

    public function twoFactorVerification(string $code, string $challenge_code)
    {
        return DB::transaction(function () use ($code, $challenge_code) {
            $challenge_hashed = hash('sha256', $challenge_code);
            $challenge_token = Two_factorModel::query()->where('token_hash', $challenge_hashed)->lockForUpdate()->first();
            if (!$challenge_token) {
                throw new RuntimeException('missing challenge token');
            }
            if ($challenge_token->expires_at->isPast()) {
                throw new RuntimeException('challenge token is expired');
            }
            if ($challenge_token->verified_at !== null) {
                throw new RuntimeException('challenge token is used before');
            }

            $otp = Otp::query()->where('two_factor_challenge_id', $challenge_token->id)->where('action', 'login_2fa')->whereNull('consumed_at')->lockForUpdate()->first();

            if (!$otp) {
                throw new RuntimeException('missing otp');
            }
            if ($otp->code !== $code) {
                throw new RuntimeException('invalid otp code');
            }
            if ($otp->expires_at->isPast()) {
                throw new RuntimeException('otp is expired');
            }
            $user = SellerUser::query()->findOrFail($challenge_token->seller_user_id);
            // $user->load('seller');
            // if ($user->seller->status !== 'active') {
            //     throw  new InvalidCredentialException;
            // }
            $challenge_token->update(['verified_at' => now()]);
            $otp->update(['consumed_at' => now()]);
            $refreshToken = $this->createRefreshToken($user);
            $token = auth('api')->claims(['token_id' => $refreshToken['token_id']])->login($user);

            $user->update(['last_login_at' => now()]);

            return [
                'requires_2fa' => false,
                'user' => $user,
                'access_token' => $token,
                'refresh_token' => $refreshToken['refreshToken'],
            ];
        });
    }
    private function createRefreshToken(SellerUser $user)
    {
        $token_id = (string) Str::uuid();
        $refreshToken_unhashed = Str::random(64);
        $Refresh_token_hashed = hash('sha256', $refreshToken_unhashed);
        RefreshToken::query()->create([
            "seller_user_id" => $user->id,
            "token_hash" => $Refresh_token_hashed,
            "expires_at" => now()->addDays(30),
            'token_id' => $token_id
        ]);
        return [
            'refreshToken' => $refreshToken_unhashed,
            'token_id' => $token_id

        ];
    }
    public function refresh(string $refreshToken)
    {
        return DB::transaction(function () use ($refreshToken) {
            $Refresh_token_hashed = hash('sha256', $refreshToken);
            $current_refresh_token = RefreshToken::query()->where('token_hash', $Refresh_token_hashed)->lockForUpdate()->first();
            if (!$current_refresh_token) {
                throw new RuntimeException('missing refresh token');
            }
            if ($current_refresh_token->expires_at->isPast()) {
                throw new RuntimeException('refresh token has expired');
            }
            if ($current_refresh_token->revoked_at !== null) {
                throw new RuntimeException('refresh already used');
            }
            // $user = $current_refresh_token->sellerUser->with('seller')->first();
            $user = $current_refresh_token->sellerUser;
            if (!$user) {
                throw new RuntimeException('User not found.');
            }
            // if ($user->seller->status !== 'active') {
            //     throw new InvalidCredentialException;
            // }

            $current_refresh_token->update([
                'revoked_at' => now(),
            ]);

            $newRefreshToken = $this->createRefreshToken($user);
            $accessToken = auth('api')
                ->claims([
                    'token_id' => $newRefreshToken['token_id'],
                ])
                ->login($user);

            return [
                'access_token' => $accessToken,
                'refresh_token' => $newRefreshToken['refreshToken'],
            ];
        });
    }
    public function logout()
    {
        $payload = auth('api')->payload();
        $token_id = $payload->get('token_id');
        if (!$token_id) {
            throw new RuntimeException('Invalid token session.');
        }
        DB::transaction(function () use ($token_id) {

            $refreshToken = RefreshToken::query()
                ->where('token_id', $token_id)
                ->lockForUpdate()
                ->first();

            if ($refreshToken && $refreshToken->revoked_at === null) {
                $refreshToken->update([
                    'revoked_at' => now(),
                ]);
            }

            auth('api')->invalidate();
        });
    }
    public function forgotPassword(string $email)
    {
        $user = SellerUser::query()->where('email', $email)->first();
        if (!$user) {
            return;
        }
        // $otpCode = random_int(100000, 999999);

        Otp::query()
            ->where('seller_user_id', $user->id)
            ->where('action', 'forgot_password')
            ->whereNull('consumed_at')
            ->update([
                'consumed_at' => now(),
            ]);
        Otp::query()->create([
            'seller_user_id' => $user->id,
            'channel' => 'email',
            'identifier' => $user->email,
            'code' => '123456',
            'action' => 'forgot_password',
            'expires_at' => now()->addMinutes(5),
        ]);
        return [
            'otp'=>'123456'
        ];
    }
    public function verifyForgotPasswordOtp(string $email, string $code)
    {
        $user = SellerUser::query()
            ->where('email', $email)
            ->first();

        if (!$user) {
            throw new RuntimeException('Invalid verification code.');
        }

        $otp = Otp::query()
            ->where('seller_user_id', $user->id)
            ->where('action', 'forgot_password')
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if (!$otp) {
            throw new RuntimeException('Invalid verification code.');
        }

        if ($otp->expires_at->isPast()) {
            throw new RuntimeException('Verification code has expired.');
        }

        if ($otp->code !== $code) {
            throw new RuntimeException('Invalid verification code.');
        }

        $otp->update([
            'consumed_at' => now(),
        ]);

        $resetToken = Str::random(64);

        PasswordResetToken::query()->create([
            'seller_user_id' => $user->id,
            'token_hash' => hash('sha256', $resetToken),
            'expires_at' => now()->addMinutes(10),
        ]);

        return [
            'reset_token' => $resetToken,
        ];
    }
    public function resetPassword(
    string $resetToken,
    string $password
): void {
    DB::transaction(function () use ($resetToken, $password) {

        $tokenHash = hash('sha256', $resetToken);

        $resetTokenRecord = PasswordResetToken::query()
            ->where('token_hash', $tokenHash)
            ->lockForUpdate()
            ->first();

        if (!$resetTokenRecord) {
            throw new RuntimeException('Invalid reset token.');
        }

        if ($resetTokenRecord->expires_at->isPast()) {
            throw new RuntimeException('Reset token has expired.');
        }

        if ($resetTokenRecord->used_at !== null) {
            throw new RuntimeException('Reset token has already been used.');
        }

        $user = SellerUser::query()
            ->find($resetTokenRecord->seller_user_id);

        if (!$user) {
            throw new RuntimeException('User not found.');
        }

        $user->update([
            'password' => Hash::make($password),
        ]);


        RefreshToken::query()
            ->where('seller_user_id', $user->id)
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => now(),
            ]);


        $resetTokenRecord->update([
            'used_at' => now(),
        ]);
    });
}

}
