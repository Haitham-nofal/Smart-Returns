<?php

namespace Database\Seeders;

use App\Models\ReturnItem;
use App\Models\Seller;
use Illuminate\Database\Seeder;

class ReturnItemSeeder extends Seeder
{
    public function run(): void
    {
        $seller = Seller::where('email', 'demo-seller@example.com')->firstOrFail();

        $amounts = [
            1001 => 899,
            1002 => 1200,
            1003 => 350,
            1004 => 650,
            1005 => 800,
            1006 => 500,
            1007 => 250,
            1008 => 450,
            1009 => 1000,
            1010 => 600,
            1011 => 1450,
            1012 => 920,
            1013 => 1100,
            1014 => 740,
            1015 => 1350,
            1016 => 480,
            1017 => 1600,
            1018 => 2100,
            1019 => 850,
            1020 => 670,
        ];

        $productImages = [
            'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=300&q=80',
            'https://images.unsplash.com/photo-1695048133142-1a20484d2569?auto=format&fit=crop&w=300&q=80',
            'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=300&q=80',
            'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=300&q=80',
            'https://images.unsplash.com/photo-1580481077195-c328a37ea71a?auto=format&fit=crop&w=300&q=80',
        ];

        foreach ($amounts as $number => $amount) {
            $return = $seller->returnRequests()->where('rma_no', 'RMA-DEMO-' . $number)->firstOrFail();

            ReturnItem::updateOrCreate(
                ['return_id' => $return->id, 'order_item_id' => 1111111235 + $number],
                [
                    'product_id'        => 500 + ($number % 50),
                    'variant_id'        => 5000 + ($number % 50),
                    'product_image_url' => $productImages[$number % count($productImages)],
                    'quantity'          => 1,
                    'unit_price'        => $amount,
                    'inspection_result' => match ($return->status) {
                        'rejected' => 'rejected',
                        'received' => 'accepted_with_deduction',
                        default    => 'accepted',
                    },
                    'restock_flag'      => $return->status !== 'rejected',
                ]
            );
        }
    }
}
