<?php

namespace App\Http\Resources\profile;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return[
            'user'=>[
                'id'=>$this->id,
                'name'=>$this->name,
                'email'=>$this->email,
                'seller'=>$this->seller?->name,
                'phone'=>$this->phone,
                'avatar_url'=>$this->avatar_url,
                'role'=>$this->role,
            

            ]
        ];
    }
}
