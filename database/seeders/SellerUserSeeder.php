<?php

namespace Database\Seeders;

use App\Models\Seller;
use App\Models\SellerUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SellerUserSeeder extends Seeder
{
    public function run(): void
    {
        $ownerPass = '123456789';
        $analystAndOpPass= '554184135';
   $seller = Seller::where(
    'email',
    'demo-seller@example.com'
)->firstOrFail();

$seller2 = Seller::where(
    'email',
    'demo-seller2@example.com'
)->firstOrFail();
      $owner = SellerUser::firstOrCreate(
    ['email' => 'owner@example.com'],
    [
        'seller_id' => $seller->id,
        'name' => 'Demo Owner',
        'password' => Hash::make($ownerPass),
        'role' => 'owner',
        'two_factor_enabled' => false,
        'phone' => '01235411181',
    ],
);

$sellerUser = SellerUser::firstOrCreate(
    ['email' => 'seller@example.com'],
    [
        'seller_id' => $seller->id,
        'name' => 'Demo Seller',
        'password' => Hash::make($ownerPass),
        'role' => 'seller',
        'two_factor_enabled' => false,
        'phone' => '01235411100',
    ],
);

$sellerUser2 = SellerUser::firstOrCreate(
    ['email' => 'seller2@example.com'],
    [
        'seller_id' => $seller2->id,
        'name' => 'Demo Seller 2',
        'password' => Hash::make($ownerPass),
        'role' => 'seller',
        'two_factor_enabled' => false,
        'phone' => '01235411147',
    ],
);

        foreach (['operations', 'analyst'] as $role) {
            $seller->users()->firstOrCreate(['email' => $role.'@example.com'], [
                'name' => 'Demo '.ucfirst($role),
                'password' => Hash::make($analystAndOpPass),
                'role' => $role,
                'two_factor_enabled' => false,
                'phone'=>fake()->unique()->numerify('010########')
            ]);
        }
    }
}
