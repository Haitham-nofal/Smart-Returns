<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\ReturnRequest;
use App\Models\Seller;
use Database\Factories\ReturnRequestFactory;
use Illuminate\Database\Seeder;

class ReturnRequestSeeder extends Seeder
{
    /**
     * Total demo returns generated across rolling 365 days.
     */
    public const TOTAL_RETURNS = 360;

    /**
     * Realistic return reason rotation weights.
     */
    private const WEIGHTED_REASONS = [
        'size_mismatch', 'size_mismatch', 'size_mismatch',
        'customer_changed_mind', 'customer_changed_mind',
        'product_defect', 'product_defect',
        'not_as_described',
        'wrong_item',
    ];

    public function run(): void
    {
        $seller = Seller::query()->where('email', 'demo-seller@example.com')->firstOrFail();
        $policy = $seller->returnPolicies()->where('version', 1)->first()
            ?? $seller->returnPolicies()->firstOrFail();

        // 1. Ensure distinct customer pool exists (50 buyers)
        if (Customer::query()->count() < 50) {
            $this->call(CustomerSeeder::class);
        }
        $customers = Customer::query()->orderBy('id')->limit(50)->get();

        // 2. Build buyer assignments across all 3 customer segments (50 distinct buyers):
        // - 8 Loyal buyers (>= 5 returns): 285 returns
        // - 15 Returning buyers (2-4 returns): 48 returns
        // - 27 New buyers (1 return): 27 returns
        // Total = 360 returns
        $buyerAssignments = $this->buildBuyerAssignments($customers);

        // 3. Status progression distribution following realistic funnel drop-off
        $statusDistribution = $this->buildStatusDistribution();

        $reasonPool = self::WEIGHTED_REASONS;
        $reasonCount = count($reasonPool);

        // 4. Orchestrate 360 Return Requests (RMA-DEMO-1001 to RMA-DEMO-1360)
        for ($i = 0; $i < self::TOTAL_RETURNS; $i++) {
            $rmaNumber = 1001 + $i;
            $customer  = $buyerAssignments[$i];
            $status    = $statusDistribution[$i];
            $reason    = $reasonPool[$i % $reasonCount];
            $daysAgo   = $this->calculateDaysAgo($i);

            $factory = ReturnRequest::factory()
                ->forSeller($seller)
                ->forPolicy($policy)
                ->forCustomer($customer)
                ->withRma($rmaNumber)
                ->withReason($reason)
                ->createdDaysAgo($daysAgo);

            $factory = match ($status) {
                'pending'    => $factory->pending(),
                'approved'   => $factory->approved(),
                'in_transit' => $factory->inTransit(),
                'received'   => $factory->received(),
                'refunded'   => $factory->refunded(),
                'rejected'   => $factory->rejected(),
                'cancelled'  => $factory->cancelled(),
                default      => $factory->pending(),
            };

            $attributes = $factory->raw([
                'order_id' => 8965444500 + $rmaNumber,
            ]);

            $existing = ReturnRequest::query()->where('rma_no', "RMA-DEMO-{$rmaNumber}")->first();

            if (! $existing) {
                $return = ReturnRequest::query()->create($attributes);
            } else {
                $existing->update($attributes);
                $return = $existing;
            }

            // Ensure exact past timestamps are preserved
            $return->timestamps = false;
            $return->created_at = $attributes['created_at'];
            $return->updated_at = $attributes['updated_at'];
            $return->save();
        }
    }

    /**
     * Compute natural date variance (peaks/valleys) across the 365-day rolling year.
     * Designates 4-6 high-volume peak days in the rolling 30-day window where daily returns
     * across the store reach 20-30 requests, alongside moderate and quiet days.
     */
    private function calculateDaysAgo(int $index): int
    {
        // First 10 RMA numbers preserve historical scenario recency
        if ($index < 10) {
            $demoRecency = [1, 2, 2, 4, 4, 4, 6, 7, 7, 8];
            return $demoRecency[$index];
        }

        $idx = $index - 10; // 0 .. 349
        if ($idx < 130) {
            // Days 1..30 (recent month: 5 major peaks reaching 18-21 requests/day + moderate & low clusters)
            static $recentClusters = null;
            if ($recentClusters === null) {
                $clusterMap = [
                    3  => 15,
                    7  => 19,
                    14 => 16,
                    21 => 18,
                    27 => 15,
                    4  => 9,
                    10 => 9,
                    17 => 8,
                    24 => 7,
                    1  => 3,
                    6  => 3,
                    12 => 2,
                    18 => 2,
                    23 => 2,
                    29 => 2,
                ];
                $recentClusters = [];
                foreach ($clusterMap as $day => $count) {
                    for ($c = 0; $c < $count; $c++) {
                        $recentClusters[] = $day;
                    }
                }
            }
            return $recentClusters[$idx];
        } elseif ($idx < 190) {
            // Days 31..60 (previous comparison period: 60 returns with weekly clusters)
            $u = ($idx - 130) / 59;
            $day = (int) round(31 + 28 * $u + 2.5 * sin(4 * M_PI * $u));
        } elseif ($idx < 240) {
            // Days 61..90 (quarterly comparison: 50 returns)
            $u = ($idx - 190) / 49;
            $day = (int) round(61 + 28 * $u + 2.5 * sin(4 * M_PI * $u));
        } else {
            // Days 91..358 (seasonal waves, summer valley, Q4 holiday peaks: 110 returns)
            $u = ($idx - 240) / 109;
            $season = 0.08 * sin(2 * M_PI * $u) + 0.05 * sin(6 * M_PI * $u);
            $day = (int) round(91 + 266 * ($u + $season));
        }

        return max(1, min(358, $day));
    }

    /**
     * Dynamically map return requests to 50 distinct customers ensuring:
     * - 8 Loyal buyers (>= 5 returns): 285 total
     * - 15 Returning buyers (2-4 returns): 48 total
     * - 27 New buyers (1 return): 27 total
     * Total = 360 returns
     */
    private function buildBuyerAssignments($customers): array
    {
        $loyal     = $customers->slice(0, 8)->values();
        $returning = $customers->slice(8, 15)->values();
        $new       = $customers->slice(23, 27)->values();

        // First 10 historical demo RMA buyers
        $firstTen = [
            $loyal[0],     // 1001 (Loyal)
            $loyal[1],     // 1002 (Loyal)
            $loyal[2],     // 1003 (Loyal)
            $loyal[0],     // 1004 (Loyal)
            $loyal[1],     // 1005 (Loyal)
            $loyal[2],     // 1006 (Loyal)
            $returning[0], // 1007 (Returning)
            $returning[1], // 1008 (Returning)
            $loyal[0],     // 1009 (Loyal)
            $loyal[1],     // 1010 (Loyal)
        ];

        // Remaining 350 assignments:
        // Loyal remaining counts: [55, 48, 42, 36, 30, 26, 22, 19] -> 278
        $loyalCounts = [55, 48, 42, 36, 30, 26, 22, 19];
        $pool = [];
        foreach ($loyal as $k => $buyer) {
            $count = $loyalCounts[$k] ?? 19;
            for ($c = 0; $c < $count; $c++) {
                $pool[] = $buyer;
            }
        }

        // Returning remaining counts: returning[0,1] have 2 remaining (total 3),
        // returning[2..6] have 4, returning[7..11] have 3, returning[12..14] have 2 -> 45
        $returningCounts = [2, 2, 4, 4, 4, 4, 4, 3, 3, 3, 3, 3, 2, 2, 2];
        foreach ($returning as $k => $buyer) {
            $count = $returningCounts[$k] ?? 2;
            for ($c = 0; $c < $count; $c++) {
                $pool[] = $buyer;
            }
        }

        // New buyers: exactly 1 return each (27)
        foreach ($new as $singleBuyer) {
            $pool[] = $singleBuyer;
        }

        // Interleave smoothly across the timeline
        $total = count($pool);
        $interleaved = [];
        $stride = 31;
        $visited = [];
        for ($m = 0; $m < $total; $m++) {
            $target = ($m * $stride) % $total;
            while (isset($visited[$target])) {
                $target = ($target + 1) % $total;
            }
            $visited[$target] = true;
            $interleaved[] = $pool[$target];
        }

        return array_merge($firstTen, $interleaved);
    }

    /**
     * Build status progression distribution:
     * First 10 RMA numbers preserve historical scenarios,
     * remaining 350 follow realistic funnel drop-off order.
     */
    private function buildStatusDistribution(): array
    {
        $firstTen = [
            'pending',    // 1001
            'refunded',   // 1002
            'approved',   // 1003
            'in_transit', // 1004
            'received',   // 1005
            'received',   // 1006
            'rejected',   // 1007
            'cancelled',  // 1008
            'refunded',   // 1009
            'refunded',   // 1010
        ];

        // 350 records: 22 pending, 25 approved, 25 in_transit, 28 received, 225 refunded, 15 rejected, 10 cancelled
        $pool = [];
        for ($k = 0; $k < 22; $k++)  $pool[] = 'pending';
        for ($k = 0; $k < 25; $k++)  $pool[] = 'approved';
        for ($k = 0; $k < 25; $k++)  $pool[] = 'in_transit';
        for ($k = 0; $k < 28; $k++)  $pool[] = 'received';
        for ($k = 0; $k < 225; $k++) $pool[] = 'refunded';
        for ($k = 0; $k < 15; $k++)  $pool[] = 'rejected';
        for ($k = 0; $k < 10; $k++)  $pool[] = 'cancelled';

        $total = count($pool);
        $interleaved = [];
        $stride = 29;
        $visited = [];
        for ($m = 0; $m < $total; $m++) {
            $target = ($m * $stride) % $total;
            while (isset($visited[$target])) {
                $target = ($target + 1) % $total;
            }
            $visited[$target] = true;
            $interleaved[] = $pool[$target];
        }

        return array_merge($firstTen, $interleaved);
    }
}
