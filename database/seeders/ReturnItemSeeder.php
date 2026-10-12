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
        $seller = Seller::query()->where('email', 'demo-seller@example.com')->firstOrFail();

        $returnRequests = $seller->returnRequests()
            ->orderBy('id', 'ASC')
            ->get();

        $longTailCount = count(self::LONG_TAIL_PRODUCT_IDS);
        $longTailIndex = 0;

        // Build 35-slot Pareto distribution block (Top 5 leaders account for ~74% of returns):
        // 501: 8 times (~23%), 503: 6 times (~17%), 504: 5 times (~14%), 502: 4 times (~11%), 510: 3 times (~9%),
        // + 9 rotating slots for the remaining 15 long-tail catalog items.
        $paretoPattern = [
            501, 503, 501, 504, 502, 501, null,
            503, 510, 501, 504, 503, 502, null,
            501, 504, 503, null, 501, 502, 510,
            504, 501, null, 503, 502, 504, null,
            501, 503, 510, null, 501, null, null,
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

            $attributes = $factory->raw([
                'order_item_id' => 1111111000 + $rmaNumber,
            ]);

            ReturnItem::query()->updateOrCreate(
                [
                    'return_id'  => $returnRequest->id,
                    'product_id' => $productId,
                ],
                $attributes
            );
        }
    }
}