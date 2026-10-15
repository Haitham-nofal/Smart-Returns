<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\ReturnRequest;
use App\Models\Seller;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

class ReturnRequestSeeder extends Seeder
{
    public const TOTAL_RETURNS = 360;

    private const WEIGHTED_REASONS = [
        'size_mismatch',
        'size_mismatch',
        'size_mismatch',
        'customer_changed_mind',
        'customer_changed_mind',
        'product_defect',
        'product_defect',
        'not_as_described',
        'wrong_item',
    ];

    private const SCENARIOS = [
        1001 => ['pending', null, 899, 'customer_changed_mind', 'The customer prefers a different color.', 'Item is brand new and untouched in box.'],
        1002 => ['refunded', 'completed', 1200, 'product_defect', 'Screen flickers intermittently upon powering on.', 'Defective screen issue observed right after unboxing.'],
        1003 => ['approved', null, 350, 'wrong_item', 'Received black shoes instead of white ones.', 'Requesting replacement or approved return.'],
        1004 => ['in_transit', null, 650, 'damaged_in_transit', 'Package arrived with crushed external cardboard.', 'Shipping carrier dropped parcel; outer seal torn.'],
        1005 => ['received', 'pending', 800, 'missing_accessories', 'Charging cable and adapter are missing from parcel.', 'Returned without charger; warehouse is inspecting.'],
        1006 => ['received', 'failed', 500, 'quality_not_expected', 'Fabric material does not match product images.', 'Customer dissatisfied with cotton blend quality.'],
        1007 => ['rejected', null, 250, 'customer_changed_mind', 'The return window has expired past 30 days policy.', 'Attempted return after policy deadline.'],
        1008 => ['cancelled', null, 450, 'customer_changed_mind', 'Customer decided to keep the product after all.', 'Buyer cancelled return request voluntarily.'],
        1009 => ['refunded', 'completed', 1000, 'product_defect', 'Left audio channel stopped working after 2 days.', 'Speaker malfunction verified and accepted.'],
        1010 => ['refunded', 'completed', 600, 'wrong_item', 'Sent 128GB version instead of requested 256GB model.', 'Incorrect SKU picked at fulfillment stage.'],
        1011 => ['refunded', 'completed', 1450, 'product_defect', 'Device battery drains from 100% to 0% in two hours.', 'Defective lithium cell confirmed by warehouse.'],
        1012 => ['received', 'pending', 920, 'size_incompatibility', 'Shoe size 42 is too narrow for buyer feet.', 'Needs size 43 or complete refund.'],
        1013 => ['refunded', 'completed', 1100, 'delayed_delivery', 'Item arrived 14 days late after event deadline.', 'Package delivered after customer needed it.'],
        1014 => ['received', 'failed', 740, 'wrong_item', 'Received standard edition instead of pro package.', 'Wrong item shipped; waiting for retry.'],
        1015 => ['refunded', 'completed', 1350, 'product_defect', 'Power button is jammed and fails to click.', 'Mechanical button defect approved for refund.'],
        1016 => ['received', 'pending', 480, 'missing_accessories', 'Mounting screws and wall bracket missing from box.', 'Partial shipment missing essential mounting kit.'],
        1017 => ['refunded', 'completed', 1600, 'product_defect', 'Camera lens exhibits permanent internal lens smudge.', 'Optical defect verified upon warehouse intake.'],
        1018 => ['received', 'escalated', 2100, 'product_defect', 'Laptop motherboard fails to post; kernel panic.', 'High value item auto-escalated for senior review.'],
        1019 => ['refunded', 'completed', 850, 'quality_not_expected', 'Leather texture differs significantly from catalogue.', 'Returned within 14 days statutory cooling period.'],
        1020 => ['received', 'pending', 670, 'customer_changed_mind', 'Buyer received duplicate birthday gift from family.', 'Unopened packaging, eligible for full wallet refund.'],
    ];

    public function run(): void
    {
        $seller = Seller::where(
            'email',
            'demo-seller@example.com'
        )->firstOrFail();

        $policy = $seller->returnPolicies()
            ->where('version', 1)
            ->first();

        if (! $policy) {
            throw new RuntimeException(
                'ReturnPolicy version 1 was not found for demo-seller@example.com. Run the ReturnPolicySeeder first.'
            );
        }

        $customers = Customer::query()
            ->orderBy('id')
            ->limit(50)
            ->get();

        if ($customers->count() < 50) {
            throw new RuntimeException(
                'ReturnRequestSeeder requires at least 50 customers. Found '.$customers->count().'. Run CustomerSeeder first.'
            );
        }

        $buyerAssignments = $this->buildBuyerAssignments($customers);
        $statuses = $this->buildStatusDistribution();

        $image = 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=600&q=80';

        for ($index = 0; $index < self::TOTAL_RETURNS; $index++) {
            $number = 1001 + $index;

            $isScenario = isset(self::SCENARIOS[$number]);

            if ($isScenario) {
                [
                    $status,
                    $refundStatus,
                    $amount,
                    $reasonCode,
                    $reasonText,
                    $buyerNotes,
                ] = self::SCENARIOS[$number];
            } else {
                $status = $statuses[$index];

                $reasonCode = self::WEIGHTED_REASONS[
                    ($index - 20) % count(self::WEIGHTED_REASONS)
                ];

                $reasonText = 'Customer submitted a return request for the selected reason: '.$reasonCode.'.';

                $buyerNotes = 'Demo return request generated for reporting and dashboard testing.';

                $refundStatus = $status === 'refunded'
                    ? 'completed'
                    : null;

                $amount = 0;
            }

            $buyer = $buyerAssignments[$index];

            $daysAgo = $this->calculateDaysAgo($index);

            $createdAt = Carbon::now()->subDays($daysAgo);

            $orderDate = $createdAt->copy()->subDays(7);

            $attributes = [
                'seller_id' => $seller->id,
                'policy_id' => $policy->id,
                'order_id' => 8965444533 + $number,
                'order_date' => $orderDate,
                'buyer_id' => $buyer->id,
                'status' => $status,
                'reason_code' => $reasonCode,
                'reason_text' => $reasonText,
                'rejection_reason' => $status === 'rejected'
                    ? 'Return request exceeded the 14-day policy limit.'
                    : null,
                'buyer_notes' => $buyerNotes,
                'evidence' => [$image],
                'sla_due_at' => $createdAt->copy()->addHours(48),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];

            ReturnRequest::updateOrCreate(
                ['rma_no' => 'RMA-DEMO-'.$number],
                $attributes
            );
        }
    }

    /**
     * Calculate a realistic date within the rolling year.
     */
    private function calculateDaysAgo(int $index): int
    {
        if ($index < 10) {
            $demoRecency = [1, 2, 2, 4, 4, 4, 6, 7, 7, 8];

            return $demoRecency[$index];
        }

        $idx = $index - 10;

        if ($idx < 130) {
            static $recentClusters = null;

            if ($recentClusters === null) {
                $clusterMap = [
                    3 => 15,
                    7 => 19,
                    14 => 16,
                    21 => 18,
                    27 => 15,
                    4 => 9,
                    10 => 9,
                    17 => 8,
                    24 => 7,
                    1 => 3,
                    6 => 3,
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
        }

        if ($idx < 190) {
            $u = ($idx - 130) / 59;
            $day = (int) round(
                31 + 28 * $u + 2.5 * sin(4 * M_PI * $u)
            );
        } elseif ($idx < 240) {
            $u = ($idx - 190) / 49;
            $day = (int) round(
                61 + 28 * $u + 2.5 * sin(4 * M_PI * $u)
            );
        } else {
            $u = ($idx - 240) / 109;

            $season = 0.08 * sin(2 * M_PI * $u)
                + 0.05 * sin(6 * M_PI * $u);

            $day = (int) round(91 + 266 * ($u + $season));
        }

        return max(1, min(358, $day));
    }

    /**
     * Assign 360 returns across 50 existing customers.
     */
    private function buildBuyerAssignments($customers): array
    {
        $loyal = $customers->slice(0, 8)->values();
        $returning = $customers->slice(8, 15)->values();
        $new = $customers->slice(23, 27)->values();

        $firstTen = [
            $loyal[0],
            $loyal[1],
            $loyal[2],
            $loyal[0],
            $loyal[1],
            $loyal[2],
            $returning[0],
            $returning[1],
            $loyal[0],
            $loyal[1],
        ];

        $pool = [];

        $loyalCounts = [55, 48, 42, 36, 30, 26, 22, 19];

        foreach ($loyal as $key => $buyer) {
            for ($i = 0; $i < $loyalCounts[$key]; $i++) {
                $pool[] = $buyer;
            }
        }

        $returningCounts = [2, 2, 4, 4, 4, 4, 4, 3, 3, 3, 3, 3, 2, 2, 2];

        foreach ($returning as $key => $buyer) {
            for ($i = 0; $i < $returningCounts[$key]; $i++) {
                $pool[] = $buyer;
            }
        }

        foreach ($new as $buyer) {
            $pool[] = $buyer;
        }

        if (count($pool) !== 350) {
            throw new RuntimeException(
                'Buyer assignment distribution must contain exactly 350 records.'
            );
        }

        $interleaved = $this->interleave($pool, 31);

        return array_merge($firstTen, $interleaved);
    }

    /**
     * Build the status distribution for 360 return requests.
     */
    private function buildStatusDistribution(): array
    {
        $firstTen = [
            'pending',
            'refunded',
            'approved',
            'in_transit',
            'received',
            'received',
            'rejected',
            'cancelled',
            'refunded',
            'refunded',
        ];

        $pool = [];

        foreach ([
            'pending' => 22,
            'approved' => 25,
            'in_transit' => 25,
            'received' => 28,
            'refunded' => 225,
            'rejected' => 15,
            'cancelled' => 10,
        ] as $status => $count) {
            for ($i = 0; $i < $count; $i++) {
                $pool[] = $status;
            }
        }

        if (count($pool) !== 350) {
            throw new RuntimeException(
                'Status distribution must contain exactly 350 records.'
            );
        }

        return array_merge(
            $firstTen,
            $this->interleave($pool, 29)
        );
    }

    /**
     * Interleave records without losing or duplicating entries.
     */
    private function interleave(array $items, int $stride): array
    {
        $total = count($items);

        if ($total === 0) {
            return [];
        }

        $result = [];
        $visited = [];

        for ($i = 0; $i < $total; $i++) {
            $target = ($i * $stride) % $total;

            while (isset($visited[$target])) {
                $target = ($target + 1) % $total;
            }

            $visited[$target] = true;
            $result[] = $items[$target];
        }

        return $result;
    }
}
