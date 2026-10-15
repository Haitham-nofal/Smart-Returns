<?php

namespace App\Services\Profile;

use App\Models\Otp;
use App\Models\SellerUser;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProfileService
{
    public function show(SellerUser $user): SellerUser
    {
        return $user->load('seller');
    }

    public function edit(SellerUser $user, array $data): SellerUser
    {
        return DB::transaction(function () use ($user, $data) {
            if(!$data['phone']){
                throw new RuntimeException("phone is not here");
            }
            $updateData = [];

            if (array_key_exists('name', $data)) {
                $updateData['name'] = $data['name'];
            }

            $oldAvatar = $user->avatar_url;

            if (
                array_key_exists('avatar', $data)
                && $data['avatar'] instanceof UploadedFile
            ) {
                $newAvatar = $data['avatar']->store(
                    'avatars',
                    'public'
                );

                $updateData['avatar_url'] = $newAvatar;
            }
            if (array_key_exists('password', $data)) {
                $updateData['password'] = Hash::make($data['password']);
            }
            if (array_key_exists('phone', $data)) {
                $updateData['phone'] = $data['phone'];
            }

            if ($updateData) {
                $user->update($updateData);
            }


            if (
                isset($updateData['avatar_url'])
                && $oldAvatar
                && $oldAvatar !== $updateData['avatar_url']
            ) {
                Storage::disk('public')->delete($oldAvatar);
            }

            return $user->fresh();
        });
    }
    public function requestEmailChange(SellerUser $user, string $newEmail)
    {
        if ($user->email === $newEmail) {
            throw new RuntimeException(
                'The new email must be different from the current email.'
            );
        }

        $emailExists = SellerUser::query()
            ->where('email', $newEmail)
            ->where('id', '!=', $user->id)
            ->exists();

        if ($emailExists) {
            throw new RuntimeException(
                'Email is already in use.'
            );
        }

        DB::transaction(function () use ($user, $newEmail) {

            Otp::query()
                ->where('seller_user_id', $user->id)
                ->where('action', 'change_email')
                ->whereNull('consumed_at')
                ->update([
                    'consumed_at' => now(),
                ]);

            // $otpCode = random_int(100000, 999999); production


            Otp::query()->create([
                'seller_user_id' => $user->id,
                'channel' => 'email',
                'identifier' => $newEmail,
                'code' => '123456',
                'action' => 'change_email',
                'expires_at' => now()->addMinutes(5),
            ]);
        });
        return [
            'otp' => '123456'
        ];
    }
    public function verifyEmailChange(
        SellerUser $user,
        string $newEmail,
        string $code
    ): void {
        DB::transaction(function () use (
            $user,
            $newEmail,
            $code
        ) {

            $lockedUser = SellerUser::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $otp = Otp::query()
                ->where('seller_user_id', $lockedUser->id)
                ->where('action', 'change_email')
                ->where('identifier', $newEmail)
                ->whereNull('consumed_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (!$otp) {
                throw new RuntimeException(
                    'Invalid verification code.'
                );
            }

            if ($otp->expires_at->isPast()) {
                throw new RuntimeException(
                    'Verification code has expired.'
                );
            }

            if ($otp->code !== $code) {
                throw new RuntimeException(
                    'Invalid verification code.'
                );
            }

            $emailExists = SellerUser::query()
                ->where('email', $newEmail)
                ->where('id', '!=', $lockedUser->id)
                ->exists();

            if ($emailExists) {
                throw new RuntimeException(
                    'Email is already in use.'
                );
            }

            $lockedUser->update([
                'email' => $newEmail,
            ]);

            $otp->update([
                'consumed_at' => now(),
            ]);
        });
    }
    public function TwofactorConfigration(
        SellerUser $user,
        array $data
    ): SellerUser {
        $enabled = (bool) $data['two_factor_enabled'];

        $user->update([
            'two_factor_enabled' => $enabled,
            'two_factor_type' => $enabled
                ? $data['two_factor_type']
                : null,
        ]);

        return $user->refresh();
    }
}
