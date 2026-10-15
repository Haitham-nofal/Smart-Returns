<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->call([
                SellerSeeder::class,
                SellerUserSeeder::class,
                CustomerSeeder::class,
                ReturnPolicySeeder::class,
                ReturnRequestSeeder::class,
                ReturnItemSeeder::class,
                RefundSeeder::class,
                ExchangeRequestSeeder::class,
                OtpSeeder::class,
                NotificationSeeder::class,
                StatusEventSeeder::class,
                SupportAgentSeeder::class,
                // SupportTicketSeeder::class,
                // TicketMessageSeeder::class,
            ]);
        });
    }
}
