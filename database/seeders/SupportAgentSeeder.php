<?php

namespace Database\Seeders;

use App\Models\SupportAgent;
use Illuminate\Database\Seeder;

class SupportAgentSeeder extends Seeder
{
    public function run(): void
    {
        $agents = [
            [
                'name' => 'Ahmed Support',
                'email' => 'ahmed.support@example.com',
                'phone' => '01000000001',
                'status' => 'active',
            ],
            [
                'name' => 'Mohamed Support',
                'email' => 'mohamed.support@example.com',
                'phone' => '01000000002',
                'status' => 'active',
            ],
            [
                'name' => 'Sara Support',
                'email' => 'sara.support@example.com',
                'phone' => '01000000003',
                'status' => 'active',
            ],
            [
                'name' => 'Omar Support',
                'email' => 'omar.support@example.com',
                'phone' => '01000000004',
                'status' => 'active',
            ],
        ];

        foreach ($agents as $agent) {
            SupportAgent::updateOrCreate(
                ['email' => $agent['email']],
                $agent
            );
        }
    }
}