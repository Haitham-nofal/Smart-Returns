<?php

namespace Database\Seeders;

use App\Models\Otp;
use App\Models\Seller;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class OtpSeeder extends Seeder
{
    public function run(): void
    {
        $seller = Seller::where('email', 'demo-seller@example.com')->firstOrFail();
        $owner = $seller->users()->where('email', 'owner@example.com')->firstOrFail();
        Otp::firstOrCreate(
            ['seller_user_id' => $owner->id, 'action' => 'login_2fa', 'identifier' => $owner->email],
            [
                'channel' => 'email',
                'code' => Hash::make('123456'),
                'expires_at' => now()->addMinutes(10),
            ],
        );
    }
}
