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
        $seller = Seller::where('email', 'demo-seller@example.com')->firstOrFail();
        $policy = $seller->returnPolicies()->where('version', 1)->firstOrFail();

        // 20 rich scenarios ensuring all 7 statuses are covered and no null values
        $scenarios = [
            1001 => ['pending',    null,        899,  'customer_changed_mind',   'The customer prefers a different color.',               'Item is brand new and untouched in box.'],
            1002 => ['refunded',   'completed', 1200, 'product_defect',          'Screen flickers intermittently upon powering on.',      'Defective screen issue observed right after unboxing.'],
            1003 => ['approved',   null,        350,  'wrong_item',              'Received black shoes instead of white ones.',           'Requesting replacement or approved return.'],
            1004 => ['in_transit', null,        650,  'damaged_in_transit',      'Package arrived with crushed external cardboard.',      'Shipping carrier dropped parcel; outer seal torn.'],
            1005 => ['received',   'pending',   800,  'missing_accessories',     'Charging cable and adapter are missing from parcel.',   'Returned without charger; warehouse is inspecting.'],
            1006 => ['received',   'failed',    500,  'quality_not_expected',    'Fabric material does not match product images.',        'Customer dissatisfied with cotton blend quality.'],
            1007 => ['rejected',   null,        250,  'customer_changed_mind',   'The return window has expired past 30 days policy.',    'Attempted return after policy deadline.'],
            1008 => ['cancelled',  null,        450,  'customer_changed_mind',   'Customer decided to keep the product after all.',       'Buyer cancelled return request voluntarily.'],
            1009 => ['refunded',   'completed', 1000, 'product_defect',          'Left audio channel stopped working after 2 days.',      'Speaker malfunction verified and accepted.'],
            1010 => ['refunded',   'completed', 600,  'wrong_item',              'Sent 128GB version instead of requested 256GB model.',  'Incorrect SKU picked at fulfillment stage.'],
            1011 => ['refunded',   'completed', 1450, 'product_defect',          'Device battery drains from 100% to 0% in two hours.',   'Defective lithium cell confirmed by warehouse.'],
            1012 => ['received',   'pending',   920,  'size_incompatibility',    'Shoe size 42 is too narrow for buyer feet.',            'Needs size 43 or complete refund.'],
            1013 => ['refunded',   'completed', 1100, 'delayed_delivery',        'Item arrived 14 days late after event deadline.',       'Package delivered after customer needed it.'],
            1014 => ['received',   'failed',    740,  'wrong_item',              'Received standard edition instead of pro package.',     'Wrong item shipped; waiting for retry.'],
            1015 => ['refunded',   'completed', 1350, 'product_defect',          'Power button is jammed and fails to click.',            'Mechanical button defect approved for refund.'],
            1016 => ['received',   'pending',   480,  'missing_accessories',     'Mounting screws and wall bracket missing from box.',    'Partial shipment missing essential mounting kit.'],
            1017 => ['refunded',   'completed', 1600, 'product_defect',          'Camera lens exhibits permanent internal lens smudge.',  'Optical defect verified upon warehouse intake.'],
            1018 => ['received',   'escalated', 2100, 'product_defect',          'Laptop motherboard fails to post; kernel panic.',       'High value item auto-escalated for senior review.'],
            1019 => ['refunded',   'completed', 850,  'quality_not_expected',    'Leather texture differs significantly from catalogue.', 'Returned within 14 days statutory cooling period.'],
            1020 => ['received',   'pending',   670,  'customer_changed_mind',   'Buyer received duplicate birthday gift from family.',   'Unopened packaging, eligible for full wallet refund.'],
        ];

        foreach ($scenarios as $number => [$status, $refundStatus, $amount, $reasonCode, $reasonText, $buyerNotes]) {
            $isHistorical = $number > 1008;
            $orderDate = $isHistorical ? now()->subDays(50 + ($number - 1009) * 3) : now()->subDays(($number % 8) + 4);
            $createdAt = $isHistorical ? now()->subDays(42 + ($number - 1009) * 3) : now()->subDays(($number % 8) + 2);

            $return = ReturnRequest::updateOrCreate(
                ['rma_no' => 'RMA-DEMO-' . $number],
                [
                    'seller_id'        => $seller->id,
                    'policy_id'        => $policy->id,
                    'order_id'         => 8965444533 + $number,
                    'order_date'       => $orderDate,
                    'buyer_id'         => 11000 + $number, // Maps to customers 12001 .. 12020
                    'status'           => $status,
                    'reason_code'      => $reasonCode,
                    'reason_text'      => $reasonText,
                    'rejection_reason' => $status === 'rejected' ? 'Return request exceeded the 14-day policy limit.' : null,
                    'buyer_notes'      => $buyerNotes,
                    'evidence'         => [
                        'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=600&q=80',
                    ],
                    'sla_due_at'       => now()->addHours(48),
                ]
            );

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
