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
    }
}
