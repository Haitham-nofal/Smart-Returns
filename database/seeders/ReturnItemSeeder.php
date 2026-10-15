<?php

namespace Database\Seeders;

use App\Models\ReturnItem;
use App\Models\Seller;
use Database\Factories\ReturnItemFactory;
use Illuminate\Database\Seeder;

class ReturnItemSeeder extends Seeder
{
    /**
     * Long-tail catalog products (15 items) that appear occasionally.
     */
    private const LONG_TAIL_PRODUCT_IDS = [
        505, 506, 507, 508, 509,
        511, 512, 513, 514, 515,
        516, 517, 518, 519, 520,
    ];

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
        $patternLength = count($paretoPattern);

        foreach ($returnRequests as $returnRequest) {
            $rmaNumber = (int) str_replace('RMA-DEMO-', '', $returnRequest->rma_no);

            // Preserve historical product IDs for original 10 demo RMAs (501..510)
            if ($rmaNumber >= 1001 && $rmaNumber <= 1010) {
                $productId = 500 + ($rmaNumber - 1000);
            } else {
                $slot = $paretoPattern[($rmaNumber - 1011) % $patternLength];
                if ($slot !== null) {
                    $productId = $slot;
                } else {
                    $productId = self::LONG_TAIL_PRODUCT_IDS[$longTailIndex % $longTailCount];
                    $longTailIndex++;
                }
            }

            $factory = ReturnItem::factory()
                ->forReturnRequest($returnRequest)
                ->forCatalogProduct($productId);

            // Quantity & Inspection results (natural multi-unit clustering for top products)
            if ($productId === 501) {
                // High-turnover apparel orders: occasional 2-pack/multi-size return
                $quantity = ($rmaNumber % 7 === 0 || $rmaNumber % 3 === 0) ? 2 : 1;
            } elseif ($productId === 503) {
                // Electronics: occasional multi-unit return
                $quantity = ($rmaNumber % 3 === 0) ? 2 : 1;
            } elseif ($productId === 504) {
                $quantity = ($rmaNumber % 4 === 0) ? 2 : 1;
            } else {
                $quantity = ($rmaNumber % 14 === 0) ? 2 : 1;
            }
            $status      = $returnRequest->status;
            $isCompleted = in_array($status, ['received', 'refunded'], true);
            $isDefect    = ($returnRequest->reason_code === 'product_defect');

            if ($isCompleted) {
                if ($isDefect && ($rmaNumber % 4 === 0)) {
                    $factory = $factory->rejectedInspection();
                } elseif ($rmaNumber % 8 === 0) {
                    $factory = $factory->acceptedWithDeduction();
                } else {
                    $factory = $factory->accepted();
                }
            } elseif ($status === 'rejected' && ($rmaNumber % 2 === 0)) {
                $factory = $factory->rejectedInspection();
            }

            $factory = $factory->withQuantity($quantity);

        $productImages = [
            'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=300&q=80',
            'https://images.unsplash.com/photo-1695048133142-1a20484d2569?auto=format&fit=crop&w=300&q=80',
            'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=300&q=80',
            'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=300&q=80',
            'https://images.unsplash.com/photo-1580481077195-c328a37ea71a?auto=format&fit=crop&w=300&q=80',
        ];

        foreach (
          as $number => $amount) {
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