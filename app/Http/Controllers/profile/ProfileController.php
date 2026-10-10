<?php

namespace App\Http\Controllers\profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\EditProfileRequest;
use App\Http\Requests\Profile\ChangeEmailRequest;
use App\Http\Requests\Profile\TwofactorConfigration;
use App\Http\Requests\Profile\VerifyEmailChangeRequest;
use App\Http\Resources\profile\ProfileResource;
use App\Services\Profile\ProfileService;
use App\Traits\ApiResponse;


class ProfileController extends Controller
{
    public function __construct(protected ProfileService $profile_servies) {}
    use ApiResponse;



    public function show()
    {
        $user = auth('api')->user();

        return $this->successResponse(
            new ProfileResource(
                $this->profile_servies->show($user)
            )
        );
    }

    public function edit(EditProfileRequest $request)
    {
        $data = $request->validated();
        $user = auth('api')->user();
        $this->profile_servies->edit($user, $data);
        return $this->successResponse(
            new ProfileResource($user)
        );
    }

    public function requestEmailChange(ChangeEmailRequest $request)
    {
        $user = auth('api')->user();

        $result = $this->profile_servies->requestEmailChange(
            $user,
            $request->validated('email')
        );

        return $this->successResponse(
            data: $result,
            message: 'Verification code generated successfully.'
        );
    }
    
    public function verifyEmailChange(
        VerifyEmailChangeRequest $request
    ) {
        $user = auth('api')->user();

        $this->profile_servies->verifyEmailChange(
            $user,
            $request->validated('email'),
            $request->validated('code')
        );

        return $this->successResponse(
            message: 'Email changed successfully.'
        );
    }
    public function TwofactorConfigration(TwofactorConfigration $request)
{
    $user = auth('api')->user();

    $result = $this->profile_servies->TwofactorConfigration(
        $user,
        $request->validated()
    );

    return $this->successResponse(
        $result,
        'Two-factor authentication settings updated successfully.'
    );
}
}
