<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FaqSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('faqs')->insert([
            [
                'category' => 'Returns',
                'question' => 'How can I return a product?',
                'answer' => 'Contact our support team to start the return process.',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category' => 'Refunds',
                'question' => 'How long does a refund take?',
                'answer' => 'Refunds are usually processed within 5–10 business days.',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category' => 'Reports',
                'question' => 'Where can I find my reports?',
                'answer' => 'You can find available reports in your account dashboard.',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category' => 'Account',
                'question' => 'How can I reset my password?',
                'answer' => 'Use the Forgot Password option on the login page.',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category' => 'Integrations',
                'question' => 'How can I connect an integration?',
                'answer' => 'Open the integrations section and follow the setup instructions.',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category' => 'Billing',
                'question' => 'Where can I view my billing details?',
                'answer' => 'Your billing details are available in your account settings.',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
