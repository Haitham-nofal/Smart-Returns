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
        $return = $seller->returnRequests()->where('rma_no', 'RMA-DEMO-1001')->firstOrFail();
        ReturnItem::firstOrCreate(
            ['return_id' => $return->id, 'order_item_id' => 1111112236],
            [
                'product_id' => 501,
                'variant_id' => 5012,
                'product_image_url' => 'https://example.com/products/501.jpg',
                'quantity' => 1,
                'unit_price' => 899.00,
            ],
        );

        $scenarios = [
            1001 => ['pending', null, 899],
            1002 => ['refunded', 'completed', 1200],
            1003 => ['approved', null, 350],
            1004 => ['in_transit', null, 650],
            1005 => ['received', 'pending', 800],
            1006 => ['received', 'failed', 500],
            1007 => ['rejected', null, 250],
            1008 => ['cancelled', null, 450],
            1009 => ['refunded', 'completed', 1000],
            1010 => ['refunded', 'completed', 600],
        ];

        foreach ($scenarios as $number => [$status, $refundStatus, $amount]) {
            $return = $seller->returnRequests()->where('rma_no', 'RMA-DEMO-'.$number)->firstOrFail();
            $return->items()->firstOrCreate(['order_item_id' => 1111111235 + $number], [
                'product_id' => 501 + $number - 1001,
                'variant_id' => 5012 + $number - 1001,
                'quantity' => 1,
                'unit_price' => $amount,
                'inspection_result' => in_array($status, ['received', 'refunded']) ? 'accepted' : null,
                'restock_flag' => in_array($status, ['received', 'refunded']) ? $number !== 1002 : null,
            ]);

        }
    }
}
