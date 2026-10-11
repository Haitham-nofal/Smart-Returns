<?php

namespace Database\Seeders;

use App\Models\ReturnItem;
use App\Models\Seller;
use Database\Factories\ReturnItemFactory;
use Illuminate\Database\Seeder;

class ReturnItemSeeder extends Seeder
{
    /**
     * Skewed product distribution so top products (501, 503, 504) repeat heavily to produce rich sparklines.
     */
    private const SKEWED_PRODUCT_IDS = [
        501, 501, 501, 501, // ~23.5% (T-Shirt)
        503, 503, 503,      // ~17.6% (Headphones)
        504, 504, 504,      // ~17.6% (Sneakers)
        502,                // ~5.9%  (Jeans)
        505,                // ~5.9%  (Wallet)
        506,                // ~5.9%  (Water Bottle)
        507,                // ~5.9%  (Sunglasses)
        508,                // ~5.9%  (Backpack)
        509,                // ~5.9%  (Beanie)
        510,                // ~5.9%  (Fitness Tracker)
    ];

    public function run(): void
    {
        $seller = Seller::query()->where('email', 'demo-seller@example.com')->firstOrFail();

        $returnRequests = $seller->returnRequests()
            ->orderBy('id', 'ASC')
            ->get();

        $skewCount = count(self::SKEWED_PRODUCT_IDS);

        foreach ($returnRequests as $returnRequest) {
            $rmaNumber = (int) str_replace('RMA-DEMO-', '', $returnRequest->rma_no);

            // Determine product ID
            if ($rmaNumber >= 1001 && $rmaNumber <= 1010) {
                $productId = 500 + ($rmaNumber - 1000);
            } else {
                $skewIndex = ($rmaNumber - 1011) % $skewCount;
                $productId = self::SKEWED_PRODUCT_IDS[$skewIndex];
            }

            $factory = ReturnItem::factory()
                ->forReturnRequest($returnRequest)
                ->forCatalogProduct($productId);

            // Quantity & Inspection results
            $quantity    = ($rmaNumber % 14 === 0) ? 2 : 1;
            $status      = $returnRequest->status;
            $isCompleted = in_array($status, ['received', 'refunded'], true);
            $isDefect    = ($returnRequest->reason_code === 'product_defect');

            if ($isCompleted) {
                if ($isDefect && ($rmaNumber % 3 === 0)) {
                    $factory = $factory->rejectedInspection();
                } elseif ($rmaNumber % 9 === 0) {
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