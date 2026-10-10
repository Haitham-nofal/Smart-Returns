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
        $users = $seller->users()->get();

        $notificationsData = [
            [
                'event_type' => 'new_return_request',
                'title' => 'New Return Request',
                'body' => 'Buyer requested a return for order #8965445534 (RMA-DEMO-1001). Reason: Customer Changed Mind.',
                'action_url' => '/returns/RMA-DEMO-1001',
                'read_at' => null,
                'created_at' => now()->subMinutes(15),
            ],
            [
                'event_type' => 'sla_reminder',
                'title' => 'SLA Action Required',
                'body' => 'Return request RMA-DEMO-1001 decision SLA expires in 24 hours. Please review.',
                'action_url' => '/returns/RMA-DEMO-1001',
                'read_at' => null,
                'created_at' => now()->subHours(2),
            ],
            [
                'event_type' => 'refund_update',
                'title' => 'Refund Failed - Action Needed',
                'body' => 'Payment gateway failed to process refund for RMA-DEMO-1006. Gateway error: Card expired.',
                'action_url' => '/refunds?status=failed',
                'read_at' => null,
                'created_at' => now()->subHours(5),
            ],
            [
                'event_type' => 'exchange_request',
                'title' => 'New Exchange Request',
                'body' => 'Buyer requested a size exchange for Order #8965444535. Requested variant: XL.',
                'action_url' => '/exchanges/1',
                'read_at' => null,
                'created_at' => now()->subHours(10),
            ],
            [
                'event_type' => 'new_message',
                'title' => 'New Message from Buyer',
                'body' => 'Buyer sent a message regarding RMA-DEMO-1001: "When will the courier pick up the item?"',
                'action_url' => '/returns/RMA-DEMO-1001#messages',
                'read_at' => now()->subHours(12),
                'created_at' => now()->subDay(),
            ],
            [
                'event_type' => 'refund_update',
                'title' => 'Refund Completed Successfully',
                'body' => 'Refund of EGP 1,200.00 for RMA-DEMO-1002 has been successfully issued to original payment method.',
                'action_url' => '/refunds?status=completed',
                'read_at' => now()->subDay(),
                'created_at' => now()->subDays(2),
            ],
            [
                'event_type' => 'product_approval_rejection',
                'title' => 'Product Approved',
                'body' => 'Your catalog listing "Wireless Noise-Cancelling Headphones" has been approved by marketplace admin.',
                'action_url' => '/catalog/products/12',
                'read_at' => now()->subDays(2),
                'created_at' => now()->subDays(3),
            ],
            [
                'event_type' => 'product_approval_rejection',
                'title' => 'Product Rejected',
                'body' => 'Your catalog listing "Smart Fitness Band Pro" was rejected. Reason: Product description missing technical specifications.',
                'action_url' => '/catalog/products/15',
                'read_at' => null,
                'created_at' => now()->subHours(6),
            ],
            [
                'event_type' => 'account_security_alerts',
                'title' => 'Security Alert: New Sign-in',
                'body' => 'A new sign-in was detected from Cairo, Egypt (Chrome on Windows).',
                'action_url' => '/settings/profile',
                'read_at' => now()->subDays(3),
                'created_at' => now()->subDays(4),
            ],
        ];

        foreach ($users as $user) {
            foreach ($notificationsData as $data) {
                Notification::firstOrCreate(
                    [
                        'seller_user_id' => $user->id,
                        'title' => $data['title'],
                    ],
                    [
                        'seller_user_id' => $user->id,
                        'event_type' => $data['event_type'],
                        'body' => $data['body'],
                        'action_url' => $data['action_url'],
                        'read_at' => $data['read_at'],
                        'created_at' => $data['created_at'],
                    ]
                );
            }
        }
    }
}
