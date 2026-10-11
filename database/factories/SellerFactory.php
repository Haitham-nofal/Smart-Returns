<?php

namespace Database\Factories;

use App\Models\Seller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Seller>
 */
class SellerFactory extends Factory
{
    protected $model = Seller::class;

    public function definition(): array
    {
        return [
            'name'     => fake()->company(),
            'email'    => fake()->unique()->companyEmail(),
            'phone'    => fake()->phoneNumber(),
            'logo_url' => 'https://images.unsplash.com/photo-1599305445671-ac291c95aaa9?w=150',
            'status'   => 'active',
            'language' => 'en',
        ];
    }
}
