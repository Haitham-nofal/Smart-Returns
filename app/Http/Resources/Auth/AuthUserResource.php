<?php

namespace App\Http\Resources\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthUserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {

        $user = $this->resource['user'];

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'avatar' => $user->avatar_url,
            ],

            // 'seller' => $user->seller ? [
            //     'id' => $user->seller->id,
            //     'name' => $user->seller->name,
            //     'email' => $user->seller->email,
            //     'phone' => $user->seller->phone,
            //     'status' => $user->seller->status,
            // ] : null,

            'requires_2fa' => $this->resource['requires_2fa'],
            'access_token' => $this->resource['access_token'],
            'refresh_token' => $this->resource['refresh_token'],
        ];
    }
}
