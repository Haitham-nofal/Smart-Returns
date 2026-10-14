<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgetPasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordVerifyRequest;
use App\Http\Requests\Auth\loginRequest;
use App\Http\Requests\Auth\RefreshTokenRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerificationRequest;
use App\Http\Requests\Profile\TwofactorConfigration;
use App\Http\Resources\Auth\AuthUserResource;
use App\Services\Auth\AuthService;
use App\Traits\ApiResponse;


class AuthController extends Controller
{
    use ApiResponse;
    public function __construct(protected AuthService $auth_service) {}

    public function login(loginRequest $requset)
    {
        $data = $requset->validated();

        $result = $this->auth_service->login($data['email'], $data["password"]);

            if($result === false){
                return $this->errorResponse("Invalid email or password",401);
            }
        if ($result['requires_2fa']) {
            return $this->successResponse(
                $result,
                'OTP verification required.'
            );
        }
        return $this->successResponse(new AuthUserResource($result));
    }
    public function twoFactorVerification(VerificationRequest $requset)
    {
        $data = $requset->validated();
        $result = $this->auth_service->twoFactorVerification($data['code'], $data['challenge_token']);
        return $this->successResponse($result);
    }
    public function refresh(RefreshTokenRequest $requset)
    {
        $data = $requset->validated();
        $result = $this->auth_service->refresh($data['refreshToken']);
        return $this->successResponse($result);
    }

    public function logout()
    {
        $this->auth_service->logout();
        return $this->successResponse(['message' => 'logged out successfully']);
    }


    public function forgotPassword(ForgetPasswordRequest $request)
    {
        $data = $request->validated();
        $result = $this->auth_service->forgotPassword($data['email']);
        return $this->successResponse($result, 'If the account exists, a verification code has been sent.');
    }


    public function verifyForgotPasswordOtp(
        ForgotPasswordVerifyRequest $request
    ) {
        $data = $request->validated();

        $result = $this->auth_service->verifyForgotPasswordOtp(
            $data['email'],
            $data['code']
        );

        return $this->successResponse($result);
    }



    public function resetPassword(ResetPasswordRequest $request)
    {
        $data = $request->validated();

        $this->auth_service->resetPassword(
            $data['reset_token'],
            $data['password']
        );

        return $this->successResponse([
            'message' => 'Password reset successfully.',
        ]);
    }
}
