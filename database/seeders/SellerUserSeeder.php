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
        $seller = Seller::where('email', 'demo-seller@example.com')->firstOrFail();
        $owner = SellerUser::firstOrCreate(
            ['email' => 'owner@example.com'],
            [
                'seller_id' => $seller->id,
                'name' => 'Demo Owner',
                'password' => Hash::make('password'),
                'role' => 'owner',
                'two_factor_enabled' => false,
            ],
        );

        foreach (['operations', 'analyst'] as $role) {
            $seller->users()->firstOrCreate(['email' => $role.'@example.com'], [
                'name' => 'Demo '.ucfirst($role),
                'password' => Hash::make('password'),
                'role' => $role,
                'two_factor_enabled' => false,
            ]);
        }
    }
}
