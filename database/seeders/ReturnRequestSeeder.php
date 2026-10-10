<?php

namespace Database\Seeders;

use App\Models\ReturnRequest;
use App\Models\Seller;
use Illuminate\Database\Seeder;

class ReturnRequestSeeder extends Seeder
{
    public function run(): void
    {
        $seller = Seller::where('email', 'demo-seller@example.com')->firstOrFail();
        $policy = $seller->returnPolicies()->where('version', 1)->firstOrFail();
        $return = ReturnRequest::firstOrCreate(
            ['rma_no' => 'RMA-DEMO-1001'],
            [
                'seller_id' => $seller->id,
                'policy_id' => $policy->id,
                'order_id' => 8965445534,
                'order_date' => now()->subDays(10),
                'buyer_id' => 12001,
                'status' => ReturnRequest::STATUS_PENDING,
                'reason_code' => 'customer_changed_mind',
                'reason_text' => null,
                'buyer_notes' => 'The item is unused and in its original packaging.',
                'evidence' => [],
                'sla_due_at' => now()->addHours(48),
            ],
        );

        $completedReturn = ReturnRequest::firstOrCreate(
            ['rma_no' => 'RMA-DEMO-1002'],
            [
                'seller_id' => $seller->id,
                'policy_id' => $policy->id,
                'order_id' => 8965445535,
                'order_date' => now()->subDays(7),
                'buyer_id' => 12002,
                'status' => ReturnRequest::STATUS_REFUNDED,
                'reason_code' => 'product_defect',
                'evidence' => ['returns/demo-1002-defect.jpg'],
                'sla_due_at' => now()->subDays(3),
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
            $isHistorical = $number > 1008;
            $orderDate = $isHistorical ? now()->subDays(50 + ($number - 1009) * 5) : now()->subDays(($number % 8) + 3);
            $createdAt = $isHistorical ? now()->subDays(42 + ($number - 1009) * 5) : now()->subDays(($number % 8) + 3);

            $return = $seller->returnRequests()->firstOrCreate(['rma_no' => 'RMA-DEMO-'.$number], [
                'policy_id' => $policy->id,
                'order_id' => 8965444533 + $number,
                'order_date' => $orderDate,
                'buyer_id' => 11000 + $number,
                'status' => $status,
                'reason_code' => 'customer_changed_mind',
                'rejection_reason' => $status === 'rejected' ? 'The return window has expired.' : null,
                'buyer_notes' => 'Demo return for reviewing the '.$status.' workflow.',
                'evidence' => [],
                'sla_due_at' => now()->addHours(48),
            ]);

            $return->timestamps = false;
            $return->created_at = $createdAt;
            $return->updated_at = $createdAt;
            $return->save();
        }
    }
}
