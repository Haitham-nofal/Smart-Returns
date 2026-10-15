<?php

namespace Database\Seeders;

use App\Models\Seller;
use Illuminate\Database\Seeder;

class SellerSeeder extends Seeder
{
    public function run(): void
    {
        $seller = Seller::firstOrCreate(
            ['email' => 'demo-seller@example.com'],
            [
                'name' => 'Vesta Demo Store',
                'phone' => '+201000000000',
                'status' => 'active',
                'language' => 'en',
            ],
        );
        Seller::updateOrCreate(
            ['email' => 'demo-seller@example.com'],
            [
                'name' => 'Vesta Demo Store',
                'phone' => '+201000000000',
                'status' => 'active',
                'language' => 'en',
            ]
        );

        Seller::updateOrCreate(
            ['email' => 'demo-seller2@example.com'],
            [
                'name' => 'Vesta Demo Store 2',
                'phone' => '+201000000001',
                'status' => 'active',
                'language' => 'en',
            ]
        );
    }
}
