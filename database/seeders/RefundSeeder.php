<?php

namespace Database\Seeders;

use App\Models\Refund;
use App\Models\Seller;
use Illuminate\Database\Seeder;

class RefundSeeder extends Seeder
{
    public function run(): void
    {
        $seller = Seller::where('email', 'demo-seller@example.com')->firstOrFail();
        $scenarios = [
            1001 => ['pending', null, 899],
            1002 => ['refunded', 'completed', 1200],
            1003 => ['approved', null, 350],
            1004 => ['in_transit', null, 650],
            1005 => ['received', 'pending', 800],
            1006 => ['received', 'failed', 500],
            1007 => ['rejected', null, 250],
            1008 => ['cancelled', null, 450],
        ];

        foreach ($scenarios as $number => [$status, $refundStatus, $amount]) {
            $return = $seller->returnRequests()->where('rma_no', 'RMA-DEMO-'.$number)->firstOrFail();
            if ($refundStatus !== null) {
                $refund = Refund::firstOrCreate(['return_id' => $return->id], [
                    'seller_id' => $seller->id,
                    'order_id' => $return->order_id,
                    'original_amount' => $amount,
                    'refund_amount' => $amount,
                    'method' => $refundStatus === 'pending' ? 'wallet' : 'card',
                    'status' => $refundStatus,
                    'failure_reason' => $refundStatus === 'failed' ? 'Payment provider temporarily unavailable.' : null,
                    'retries_count' => $refundStatus === 'failed' ? 1 : 0,
                    'refunded_at' => $refundStatus === 'completed' ? now()->subDay() : null,
                ]);
            }
        }
    }
}
