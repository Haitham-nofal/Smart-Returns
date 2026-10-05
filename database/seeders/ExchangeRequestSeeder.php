<?php

namespace Database\Seeders;

use App\Models\ExchangeRequest;
use App\Models\Seller;
use Illuminate\Database\Seeder;

class ExchangeRequestSeeder extends Seeder
{
    public function run(): void
    {
        $seller = Seller::where('email', 'demo-seller@example.com')->firstOrFail();
        foreach (['pending', 'approved', 'completed', 'rejected'] as $index => $status) {
            $exchange = ExchangeRequest::firstOrCreate([
                'seller_id' => $seller->id,
                'order_id' => 8965445536 + $index,
            ], [
                'original_variant_id' => 7001 + $index * 2,
                'requested_variant_id' => 7002 + $index * 2,
                'price_diff' => 0,
                'stock_status' => $status === 'rejected' ? 'out_of_stock' : 'in_stock',
                'shipping_status' => match ($status) {
                    'approved' => 'in_transit',
                    'completed' => 'delivered',
                    default => 'pickup_pending',
                },
                'status' => $status,
                'exchange_reason' => 'wrong_size',
                'rejection_reason' => $status === 'rejected' ? 'Requested size is out of stock.' : null,
            ]);
        }
    }
}
