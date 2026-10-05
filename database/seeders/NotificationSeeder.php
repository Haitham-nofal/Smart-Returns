<?php

namespace Database\Seeders;

use App\Models\Notification;
use App\Models\Seller;
use Illuminate\Database\Seeder;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $seller = Seller::where('email', 'demo-seller@example.com')->firstOrFail();
        $owner = $seller->users()->where('email', 'owner@example.com')->firstOrFail();
        Notification::firstOrCreate(
            ['seller_user_id' => $owner->id, 'event_type' => 'new_return'],
            [
                'title' => 'New return request',
                'body' => 'Return request RMA-DEMO-1001 needs your review.',
                'action_url' => '/returns/RMA-DEMO-1001',
            ],
        );

        $owner->notifications()->firstOrCreate(['event_type' => 'refund_completed'], [
            'title' => 'Refund completed',
            'body' => 'The refund for RMA-DEMO-1002 has been completed.',
            'action_url' => '/returns/RMA-DEMO-1002',
            'read_at' => now(),
        ]);
    }
}
