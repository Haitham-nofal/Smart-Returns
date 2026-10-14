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

        // 1. Historical demo scenarios for RMA 1001 to 1010
        $scenarios = [
            1001 => ['status' => 'pending',   'refund_status' => null,        'amount' => 899.00],
            1002 => ['status' => 'refunded',  'refund_status' => 'completed', 'amount' => 1200.00],
            1003 => ['status' => 'approved',  'refund_status' => null,        'amount' => 350.00],
            1004 => ['status' => 'in_transit','refund_status' => null,        'amount' => 650.00],
            1005 => ['status' => 'received',  'refund_status' => 'pending',   'amount' => 800.00],
            1006 => ['status' => 'received',  'refund_status' => 'failed',    'amount' => 500.00],
            1007 => ['status' => 'rejected',  'refund_status' => null,        'amount' => 250.00],
            1008 => ['status' => 'cancelled', 'refund_status' => null,        'amount' => 450.00],
            1009 => ['status' => 'refunded',  'refund_status' => 'completed', 'amount' => 1000.00],
            1010 => ['status' => 'refunded',  'refund_status' => 'completed', 'amount' => 600.00],
        ];

        foreach ($scenarios as $number => $config) {
            $return = $seller->returnRequests()->where('rma_no', "RMA-DEMO-{$number}")->first();
            if (! $return || $config['refund_status'] === null) {
                continue;
            }

            $refundStatus = $config['refund_status'];
            $factory = Refund::factory()->forReturnRequest($return, $config['amount']);

            $factory = match ($refundStatus) {
                'completed' => $factory->completed($return->updated_at),
                'pending'   => $factory->pending(),
                'failed'    => $factory->failed(),
                default     => $factory->completed($return->updated_at),
            };

            $attributes = $factory->raw();

            $refund = Refund::firstOrCreate(
                ['return_id' => $return->id],
                $attributes
            );

            $refund->timestamps = false;
            $refund->created_at  = $return->created_at;
            $refund->updated_at  = $return->updated_at;
            $refund->refunded_at = $attributes['refunded_at'];
            $refund->save();
        }

        // 2. Synchronize all remaining refunded return requests (RMA 1011..1130)
        $extendedRefunded = $seller->returnRequests()
            ->where('status', 'refunded')
            ->where('rma_no', 'not like', 'RMA-DEMO-100%')
            ->where('rma_no', '!=', 'RMA-DEMO-1010')
            ->with('items')
            ->get();

        foreach ($extendedRefunded as $return) {
            $itemTotal = $return->items->sum(fn ($item) => (float) ($item->quantity * $item->unit_price));
            $refundAmount = $itemTotal > 0 ? $itemTotal : 650.00;

            $attributes = Refund::factory()
                ->forReturnRequest($return, $refundAmount)
                ->completed($return->updated_at)
                ->raw();

            $refund = Refund::updateOrCreate(
                ['return_id' => $return->id],
                $attributes
            );

            $refund->timestamps = false;
            $refund->created_at  = $return->created_at;
            $refund->updated_at  = $return->updated_at;
            $refund->refunded_at = $return->updated_at;
            $refund->save();
        }
    }
}
