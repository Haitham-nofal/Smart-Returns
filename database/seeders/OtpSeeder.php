<?php

namespace Database\Seeders;

use App\Models\Otp;
use App\Models\Seller;
use App\Models\Two_factorModel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class OtpSeeder extends Seeder
{
public function run(): void
{
    $seller = Seller::where('email', 'demo-seller@example.com')
        ->firstOrFail();

    $owner = $seller->users()
        ->where('email', 'owner@example.com')
        ->firstOrFail();

    $challenge = Two_factorModel::firstOrCreate(
        ['seller_user_id' => $owner->id, 'token_hash' => hash('sha256', 'test-challenge-token')],
        ['expires_at' => now()->addMinutes(10)]
    );

    Otp::firstOrCreate(
        ['seller_user_id' => $owner->id, 'two_factor_challenge_id' => $challenge->id],
        [
            'channel' => 'email',
            'identifier' => $owner->email,
            'code' => Hash::make('123456'),
            'action' => 'login_2fa',
            'expires_at' => now()->addMinutes(10),
        ]
    );
}
}
