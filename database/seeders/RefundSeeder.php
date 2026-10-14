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

        // 15 realistic refund scenarios across all status tabs (completed, pending, failed, escalated)
        // With complete fields (no nulls for reason, idempotency_key, gateway_reference, or failure_reason where applicable)
        $scenarios = [
            1002 => ['completed', 1200, 'card',          'Product Defect',         null],
            1005 => ['pending',   800,  'wallet',        'Missing Accessories',    null],
            1006 => ['failed',    500,  'card',          'Quality Not Expected',   'Payment provider timeout / gateway unavailable.'],
            1009 => ['completed', 1000, 'card',          'Defective Speaker',      null],
            1010 => ['completed', 600,  'bank_transfer', 'Wrong Variant Sent',     null],
            1011 => ['completed', 1450, 'card',          'Defective Battery',      null],
            1012 => ['pending',   920,  'wallet',        'Size Incompatibility',   null],
            1013 => ['completed', 1100, 'card',          'Delayed Delivery',       null],
            1014 => ['failed',    740,  'card',          'Wrong Item Delivered',   'Card expired or insufficient funds in issuer account.'],
            1015 => ['completed', 1350, 'store_credit',  'Hardware Defect',        null],
            1016 => ['pending',   480,  'wallet',        'Missing Parts',          null],
            1017 => ['completed', 1600, 'card',          'Optical Camera Defect',  null],
            1018 => ['escalated', 2100, 'card',          'Motherboard Failure',    'Auto-escalated: 3 consecutive gateway payment retries failed.'],
            1019 => ['completed', 850,  'bank_transfer', 'Customer Changed Mind',  null],
            1020 => ['pending',   670,  'wallet',        'Duplicate Gift Order',   null],
        ];

        foreach ($scenarios as $number => [$status, $amount, $method, $reason, $failureReason]) {
            $return = $seller->returnRequests()->where('rma_no', 'RMA-DEMO-' . $number)->firstOrFail();

            $isHistorical = $number > 1008;
            $createdAt  = $isHistorical ? now()->subDays(40 + ($number - 1009) * 2) : now()->subDays(($number % 7) + 2);
            $refundedAt = $status === 'completed'
                ? ($isHistorical ? now()->subDays(39 + ($number - 1009) * 2) : now()->subDay())
                : null;

            $refund = Refund::updateOrCreate(
                ['return_id' => $return->id],
                [
                    'seller_id'         => $seller->id,
                    'order_id'          => $return->order_id,
                    'idempotency_key'   => 'idemp_' . md5('refund_' . $return->id . '_' . $number),
                    'gateway_reference' => 'PAY-REF-' . (50000 + $number),
                    'original_amount'   => $amount,
                    'refund_amount'     => $amount,
                    'method'            => $method,
                    'status'            => $status,
                    'reason'            => $reason,
                    'failure_reason'    => $failureReason,
                    'retries_count'     => match ($status) {
                        'failed'    => 1,
                        'escalated' => 3,
                        default     => 0,
                    },
                    'refunded_at'       => $refundedAt,
                ]
            );

            $refund->timestamps = false;
            $refund->created_at = $createdAt;
            $refund->updated_at = $createdAt;
            $refund->refunded_at = $refundedAt;
            $refund->save();
        }
    }
}
