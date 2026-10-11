<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\ReturnRequest;
use App\Models\Seller;
use Database\Factories\ReturnRequestFactory;
use Illuminate\Database\Seeder;

class ReturnRequestSeeder extends Seeder
{
    public function run(): void
    {
        $seller = Seller::query()->where('email', 'demo-seller@example.com')->firstOrFail();
        $policy = $seller->returnPolicies()->where('version', 1)->first()
            ?? $seller->returnPolicies()->firstOrFail();

        // 1. Ensure dynamic customer pool exists
        if (Customer::query()->count() < 35) {
            $this->call(CustomerSeeder::class);
        }
        $customers = Customer::query()->orderBy('id')->get();

        // 2. Build customer assignments to strictly support segmentation:
        // - 3 Loyal customers (>= 5 returns): 85 returns
        // - 6 Returning customers (2-4 returns): 19 returns
        // - 26 New customers (exactly 1 return): 26 returns
        // Total = 130 returns
        $buyerAssignments = $this->buildBuyerAssignments($customers);

        // 3. Status progression distribution
        $statusDistribution = $this->buildStatusDistribution();

        // Reason rotation pool from Factory definitions
        $reasons = array_keys(ReturnRequestFactory::REASON_TEMPLATES);
        $reasonCount = count($reasons);

        // 4. Orchestrate 130 Return Requests (RMA-DEMO-1001 to RMA-DEMO-1130)
        // Cleanly spread across the full rolling 365-day year
        for ($i = 0; $i < 130; $i++) {
            $rmaNumber = 1001 + $i;
            $customer  = $buyerAssignments[$i];
            $status    = $statusDistribution[$i];
            $reason    = $reasons[$i % $reasonCount];

            // Distribute dates smoothly across the 365 days (1 to 355 days ago)
            $baseDaysAgo = (int) round(($i / 129) * 350) + 1;
            $jitter      = ($i % 5) - 2;
            $daysAgo     = max(1, min(358, $baseDaysAgo + $jitter));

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
     * Dynamically map return requests to customers ensuring:
     * - 3 Loyal buyers (>= 5 returns): 85 total
     * - 6 Returning buyers (2-4 returns): 19 total
     * - 26 New buyers (1 return): 26 total
     */
    private function buildBuyerAssignments($customers): array
    {
        $loyal     = $customers->slice(0, 3)->values();
        $returning = $customers->slice(3, 6)->values();
        $new       = $customers->slice(9, 26)->values();

        // First 10 historical demo RMA buyers
        $assignments = [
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

        // Remaining 120 assignments:
        // Loyal remaining: loyal[0] (31), loyal[1] (25), loyal[2] (21) -> total 77
        // Returning remaining: returning[0] (3), returning[1] (2), returning[2..5] (3 each) -> total 17
        // New remaining: new[0..25] (1 each) -> total 26
        // Total = 77 + 17 + 26 = 120
        $pool = [];

        for ($k = 0; $k < 31; $k++) {
            $pool[] = $loyal[0];
        }
        for ($k = 0; $k < 25; $k++) {
            $pool[] = $loyal[1];
        }
        for ($k = 0; $k < 21; $k++) {
            $pool[] = $loyal[2];
        }
        for ($k = 0; $k < 3; $k++) {
            $pool[] = $returning[0];
        }
        for ($k = 0; $k < 2; $k++) {
            $pool[] = $returning[1];
        }
        for ($r = 2; $r <= 5; $r++) {
            for ($k = 0; $k < 3; $k++) {
                $pool[] = $returning[$r];
            }
        }
        foreach ($new as $singleBuyer) {
            $pool[] = $singleBuyer;
        }

        // Interleave smoothly across the timeline
        $chunkSize = count($pool);
        $interleaved = [];
        $stride = 17;
        $visited = [];
        for ($m = 0; $m < $chunkSize; $m++) {
            $target = ($m * $stride) % $chunkSize;
            while (isset($visited[$target])) {
                $target = ($target + 1) % $chunkSize;
            }
            $visited[$target] = true;
            $interleaved[] = $pool[$target];
        }

        return array_merge($assignments, $interleaved);
    }

    /**
     * Build status progression distribution:
     * First 10 RMA numbers preserve historical scenarios,
     * remaining 120 follow funnel drop-off order.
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

        // 120 records: 45 refunded, 18 received, 18 in_transit, 15 approved, 12 pending, 6 rejected, 6 cancelled
        $pool = [];
        for ($k = 0; $k < 45; $k++) {
            $pool[] = 'refunded';
        }
        for ($k = 0; $k < 18; $k++) {
            $pool[] = 'received';
        }
        for ($k = 0; $k < 18; $k++) {
            $pool[] = 'in_transit';
        }
        for ($k = 0; $k < 15; $k++) {
            $pool[] = 'approved';
        }
        for ($k = 0; $k < 12; $k++) {
            $pool[] = 'pending';
        }
        for ($k = 0; $k < 6; $k++) {
            $pool[] = 'rejected';
        }
        for ($k = 0; $k < 6; $k++) {
            $pool[] = 'cancelled';
        }

        $total = count($pool);
        $interleaved = [];
        $stride = 19;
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
