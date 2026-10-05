<?php

namespace Database\Seeders;

use App\Models\Seller;
use Illuminate\Database\Seeder;

class TicketMessageSeeder extends Seeder
{
    public function run(): void
    {
        $seller = Seller::where('email', 'demo-seller@example.com')->firstOrFail();
        $owner = $seller->users()->where('email', 'owner@example.com')->firstOrFail();
        $ticket = $seller->supportTickets()->where('subject', 'Question about return RMA-DEMO-1001')->firstOrFail();
        $ticket->messages()->firstOrCreate(
            ['sender_type' => 'seller_user', 'sender_id' => $owner->id],
            ['message' => 'Please confirm whether the pickup label has been generated.', 'attachments' => []],
        );
        foreach (['in_progress', 'awaiting_seller', 'resolved', 'closed'] as $status) {
            $ticket = $seller->supportTickets()->where('subject', 'Demo support: '.$status)->firstOrFail();
            $ticket->messages()->firstOrCreate([
                'sender_type' => 'seller_user',
                'sender_id' => $owner->id,
                'message' => 'Please help me review this '.$ticket->category.' question.',
            ], ['attachments' => []]);
            $ticket->messages()->firstOrCreate([
                'sender_type' => 'support_agent',
                'sender_id' => 1,
                'message' => 'Your question has been reviewed. Current status: '.$status.'.',
            ], ['attachments' => []]);
        }
    }
}
