<?php

namespace Database\Seeders;

use App\Models\ExchangeRequest;
use App\Models\Seller;
use Illuminate\Database\Seeder;

class ExchangeRequestSeeder extends Seeder
{
    public function run(): void
    {
        $seller = Seller::where('email', 'demo-seller@example.com')->first()
            ?? Seller::first();

        $sellerId = $seller ? $seller->id : 1;

        $demoExchanges = [
            [
                'exchange_number'        => 'EX-10482',
                'order_id'               => 58291,
                'buyer_id'               => 12005,
                'seller_id'              => $sellerId,
                'original_variant_id'    => 7001,
                'original_product_name'  => 'iPhone 14 128GB',
                'requested_variant_id'   => 7002,
                'requested_product_name' => 'iPhone 14 256GB',
                'price_diff'             => 120.00,
                'stock_status'           => 'in_stock',
                'shipping_status'        => 'delivered',
                'status'                 => 'completed',
                'exchange_reason'        => 'Wronge storage',
                'buyer_notes'            => 'I want bigger storage',
                'photos'                 => ['https://images.unsplash.com/photo-1695048133142-1a20484d2569?auto=format&fit=crop&w=300&q=80'],
            ],
            [
                'exchange_number'        => 'EX-10483',
                'order_id'               => 56591,
                'buyer_id'               => 12009,
                'seller_id'              => $sellerId,
                'original_variant_id'    => 7003,
                'original_product_name'  => 'Nike Air Max 270',
                'requested_variant_id'   => 7004,
                'requested_product_name' => 'Nike Air Max 270 – Size 42',
                'price_diff'             => 0.00,
                'stock_status'           => 'in_stock',
                'shipping_status'        => 'pickup_pending',
                'status'                 => 'pending',
                'exchange_reason'        => 'Wrong size',
                'buyer_notes'            => null,
                'photos'                 => ['https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=300&q=80'],
            ],
            [
                'exchange_number'        => 'EX-10484',
                'order_id'               => 58307,
                'buyer_id'               => 12010,
                'seller_id'              => $sellerId,
                'original_variant_id'    => 7005,
                'original_product_name'  => 'Samsung Galaxy S23',
                'requested_variant_id'   => 7006,
                'requested_product_name' => 'Samsung Galaxy S24',
                'price_diff'             => 72.00,
                'stock_status'           => 'in_stock',
                'shipping_status'        => 'pickup_pending',
                'status'                 => 'rejected',
                'exchange_reason'        => 'Wrong model',
                'buyer_notes'            => null,
                'photos'                 => ['https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?auto=format&fit=crop&w=300&q=80'],
            ],
            [
                'exchange_number'        => 'EX-10485',
                'order_id'               => 58344,
                'buyer_id'               => 12011,
                'seller_id'              => $sellerId,
                'original_variant_id'    => 7007,
                'original_product_name'  => 'IKEA Office Chair',
                'requested_variant_id'   => 7008,
                'requested_product_name' => 'IKEA Gaming Chair',
                'price_diff'             => 250.00,
                'stock_status'           => 'in_stock',
                'shipping_status'        => 'pickup_pending',
                'status'                 => 'pending',
                'exchange_reason'        => 'Wrong Product',
                'buyer_notes'            => 'Product Preference',
                'photos'                 => ['https://images.unsplash.com/photo-1580481077195-c328a37ea71a?auto=format&fit=crop&w=300&q=80'],
            ],
        ];

        foreach ($demoExchanges as $data) {
            ExchangeRequest::updateOrCreate(
                ['exchange_number' => $data['exchange_number']],
                $data
            );
        }
    }
}
