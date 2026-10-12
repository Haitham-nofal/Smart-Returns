<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $existingCount = Customer::query()->count();
        $targetCount   = 50;

        if ($existingCount < $targetCount) {
            Customer::factory()
                ->count($targetCount - $existingCount)
                ->create();
        }
    }
}
