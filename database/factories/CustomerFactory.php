<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'name'       => fake()->name(),
            'email'      => fake()->unique()->safeEmail(),
            'phone'      => fake()->phoneNumber(),
            'avatar_url' => 'https://images.unsplash.com/photo-' . fake()->randomElement([
                '1535713875002-d1d0cf377fde',
                '1494790108377-be9c29b29330',
                '1507003211169-0a1dd7228f2d',
                '1500648767791-00dcc994a43e',
                '1534528741775-53994a69daeb',
                '1544005313-94ddf0286df2',
                '1580489944761-15a19d654956',
                '1438761681033-6461ffad8d80',
            ]) . '?auto=format&fit=crop&w=150&q=80',
        ];
    }
}
