<?php

namespace Database\Seeders;

use App\Models\Seller;
use App\Models\StatusEvent;
use Illuminate\Database\Seeder;

class StatusEventSeeder extends Seeder
{
    public function run(): void
    {
        $seller = Seller::where('email', 'demo-seller@example.com')->firstOrFail();
        $return = $seller->returnRequests()->where('rma_no', 'RMA-DEMO-1001')->firstOrFail();
        StatusEvent::firstOrCreate(
            ['entity_type' => 'return_request', 'entity_id' => $return->id, 'to_status' => 'pending'],
            [
                'from_status' => 'created',
                'actor_type' => 'system',
                'comment' => 'Return request received from the buyer application.',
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
            $return = $seller->returnRequests()->where('rma_no', 'RMA-DEMO-'.$number)->firstOrFail();
            $paths = [
                'pending' => ['pending'],
                'approved' => ['pending', 'approved'],
                'in_transit' => ['pending', 'approved', 'in_transit'],
                'received' => ['pending', 'approved', 'in_transit', 'received'],
                'refunded' => ['pending', 'approved', 'in_transit', 'received', 'refunded'],
                'rejected' => ['pending', 'rejected'],
                'cancelled' => ['pending', 'cancelled'],
            ];
            if ($return->wasRecentlyCreated || $return->status === $status) {
                $this->history('return_request', $return->id, $paths[$status]);
            }

        }
        foreach ($seller->refunds()->whereHas('returnRequest', fn ($query) => $query->whereIn('rma_no', array_map(fn ($number) => 'RMA-DEMO-'.$number, array_keys($scenarios))))->get() as $refund) {
            $this->history('refund', $refund->id, $refund->status === 'pending' ? ['pending'] : ['pending', $refund->status]);
        }
        foreach ($seller->exchangeRequests()->whereIn('order_id', [8965445536, 8965445537, 8965445538, 8965445539])->get() as $exchange) {
            $this->history('exchange_request', $exchange->id, match ($exchange->status) {
                'pending' => ['pending'],
                'completed' => ['pending', 'approved', 'completed'],
                default => ['pending', $exchange->status],
            });
        }
    }

    private function history(string $type, int $id, array $statuses): void
    {
        $previous = 'created';
        foreach ($statuses as $status) {
            StatusEvent::firstOrCreate([
                'entity_type' => $type,
                'entity_id' => $id,
                'to_status' => $status,
            ], [
                'from_status' => $previous,
                'actor_type' => 'system',
                'comment' => 'Demo workflow: '.$status.'.',
            ]);
            $previous = $status;
        }
    }
}
