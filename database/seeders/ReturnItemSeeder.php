<?php

namespace Database\Seeders;

use App\Models\ReturnItem;
use App\Models\Seller;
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

    /**
     * Demo return item prices keyed by RMA number suffix.
     */
    private const AMOUNTS = [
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

    private const PRODUCT_IMAGES = [
        'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=300&q=80',
        'https://images.unsplash.com/photo-1695048133142-1a20484d2569?auto=format&fit=crop&w=300&q=80',
        'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=300&q=80',
        'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=300&q=80',
        'https://images.unsplash.com/photo-1580481077195-c328a37ea71a?auto=format&fit=crop&w=300&q=80',
    ];

    public function run(): void
    {
        $seller = Seller::where('email', 'demo-seller@example.com')
            ->firstOrFail();

        $returnRequests = $seller->returnRequests()
            ->whereIn(
                'rma_no',
                array_map(
                    fn (int $number): string => 'RMA-DEMO-'.$number,
                    array_keys(self::AMOUNTS)
                )
            )
            ->get()
            ->keyBy('rma_no');

        $longTailIndex = 0;
        $longTailCount = count(self::LONG_TAIL_PRODUCT_IDS);

        foreach (self::AMOUNTS as $rmaNumber => $amount) {
            $rmaNo = 'RMA-DEMO-'.$rmaNumber;
            $returnRequest = $returnRequests->get($rmaNo);

            if (! $returnRequest) {
                continue;
            }

            // Preserve historical product IDs for the original 10 demo RMAs.
            if ($rmaNumber >= 1001 && $rmaNumber <= 1010) {
                $productId = 500 + ($rmaNumber - 1000);
            } else {
                $productId = self::LONG_TAIL_PRODUCT_IDS[
                    $longTailIndex % $longTailCount
                ];

                $longTailIndex++;
            }

            $quantity = match ($productId) {
                501 => ($rmaNumber % 7 === 0 || $rmaNumber % 3 === 0) ? 2 : 1,
                503 => ($rmaNumber % 3 === 0) ? 2 : 1,
                504 => ($rmaNumber % 4 === 0) ? 2 : 1,
                default => ($rmaNumber % 14 === 0) ? 2 : 1,
            };

            $status = $returnRequest->status;
            $isCompleted = in_array($status, ['received', 'refunded'], true);
            $isDefect = $returnRequest->reason_code === 'product_defect';

            $factory = ReturnItem::factory()
                ->forReturnRequest($returnRequest)
                ->forCatalogProduct($productId)
                ->withQuantity($quantity);

            if ($isCompleted) {
                if ($isDefect && $rmaNumber % 4 === 0) {
                    $factory = $factory->rejectedInspection();
                } elseif ($rmaNumber % 8 === 0) {
                    $factory = $factory->acceptedWithDeduction();
                } else {
                    $factory = $factory->accepted();
                }
            } elseif ($status === 'rejected' && $rmaNumber % 2 === 0) {
                $factory = $factory->rejectedInspection();
            }

            $factory->create([
                'unit_price' => $amount,
            ]);
        }
    }
}
