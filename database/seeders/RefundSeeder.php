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
            1009 => ['refunded', 'completed', 1000],
            1010 => ['refunded', 'completed', 600],
        ];

        foreach ($scenarios as $number => [$status, $refundStatus, $amount]) {
            $return = $seller->returnRequests()->where('rma_no', 'RMA-DEMO-'.$number)->firstOrFail();
            if ($refundStatus !== null) {
                $isHistorical = $number > 1008;
                $createdAt = $isHistorical ? now()->subDays(42 + ($number - 1009) * 5) : now()->subDays(($number % 8) + 3);
                $refundedAt = $refundStatus === 'completed'
                    ? ($isHistorical ? now()->subDays(41 + ($number - 1009) * 5) : now()->subDay())
                    : null;

                $refund = Refund::firstOrCreate(['return_id' => $return->id], [
                    'seller_id' => $seller->id,
                    'order_id' => $return->order_id,
                    'original_amount' => $amount,
                    'refund_amount' => $amount,
                    'method' => $refundStatus === 'pending' ? 'wallet' : 'card',
                    'status' => $refundStatus,
                    'failure_reason' => $refundStatus === 'failed' ? 'Payment provider temporarily unavailable.' : null,
                    'retries_count' => $refundStatus === 'failed' ? 1 : 0,
                    'refunded_at' => $refundedAt,
                ]);

                $refund->timestamps = false;
                $refund->created_at = $createdAt;
                $refund->updated_at = $createdAt;
                $refund->refunded_at = $refundedAt;
                $refund->save();
            }
        }
    }
}
