<?php

namespace Database\Seeders;

use App\Models\Seller;
use App\Models\SupportTicket;
use Illuminate\Database\Seeder;

class SupportTicketSeeder extends Seeder
{
    public function run(): void
    {
        $seller = Seller::where('email', 'demo-seller@example.com')->firstOrFail();
        $owner = $seller->users()->where('email', 'owner@example.com')->firstOrFail();
        $return = $seller->returnRequests()->where('rma_no', 'RMA-DEMO-1001')->firstOrFail();
        $ticket = SupportTicket::firstOrCreate(
            ['seller_id' => $seller->id, 'subject' => 'Question about return RMA-DEMO-1001'],
            [
                'created_by' => $owner->id,
                'return_id' => $return->id,
                'category' => 'returns',
                'status' => 'open',
            ],
        );

        foreach (['in_progress', 'awaiting_seller', 'resolved', 'closed'] as $index => $status) {
            $ticket = $seller->supportTickets()->firstOrCreate(['subject' => 'Demo support: '.$status], [
                'created_by' => $owner->id,
                'category' => ['orders', 'returns', 'refunds', 'account'][$index],
                'status' => $status,
                'rating' => in_array($status, ['resolved', 'closed']) ? 5 : null,
            ]);
        }
    }
}
