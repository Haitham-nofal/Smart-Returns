<?php

namespace Database\Seeders;

use App\Models\ExchangeRequest;
use App\Models\Notification;
use App\Models\Otp;
use App\Models\Refund;
use App\Models\ReturnItem;
use App\Models\ReturnPolicy;
use App\Models\ReturnRequest;
use App\Models\Seller;
use App\Models\SellerUser;
use App\Models\StatusEvent;
use App\Models\SupportTicket;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ReturnsPortalSeeder extends Seeder
{
    public function run(): void
    {
        $seller = Seller::firstOrCreate(
            ['email' => 'demo-seller@example.com'],
            [
                'name' => 'Vesta Demo Store',
                'phone' => '+201000000000',
                'status' => 'active',
                'language' => 'en',
            ],
        );

        $owner = SellerUser::firstOrCreate(
            ['email' => 'owner@example.com'],
            [
                'seller_id' => $seller->id,
                'name' => 'Demo Owner',
                'password' => Hash::make('password'),
                'role' => 'owner',
                'two_factor_enabled' => false,
            ],
        );

        $policy = ReturnPolicy::firstOrCreate(
            ['seller_id' => $seller->id, 'version' => 1],
            [
                'return_days' => 14,
                'refund_days' => 7,
                'conditions' => ['original_packaging' => true, 'tags_attached' => true],
                'shipping_payer_rule' => 'reason_dependent',
                'exchange_allowed' => true,
                'policy_text_ar' => 'يمكن إرجاع المنتج خلال 14 يومًا من تاريخ التسليم.',
                'policy_text_en' => 'Items may be returned within 14 days of delivery.',
                'effective_from' => now()->subMonth(),
            ],
        );

        $return = ReturnRequest::firstOrCreate(
            ['rma_no' => 'RMA-DEMO-1001'],
            [
                'seller_id' => $seller->id,
                'policy_id' => $policy->id,
                'order_id' => 8965445534,
                'buyer_id' => 12001,
                'status' => ReturnRequest::STATUS_PENDING,
                'reason_code' => 'customer_changed_mind',
                'reason_text' => null,
                'buyer_notes' => 'The item is unused and in its original packaging.',
                'evidence' => [],
                'sla_due_at' => now()->addHours(48),
            ],
        );

        ReturnItem::firstOrCreate(
            ['return_id' => $return->id, 'order_item_id' => 1111112236],
            [
                'product_id' => 501,
                'variant_id' => 5012,
                'product_image_url' => 'https://example.com/products/501.jpg',
                'quantity' => 1,
                'unit_price' => 899.00,
            ],
        );

        $completedReturn = ReturnRequest::firstOrCreate(
            ['rma_no' => 'RMA-DEMO-1002'],
            [
                'seller_id' => $seller->id,
                'policy_id' => $policy->id,
                'order_id' => 8965445535,
                'buyer_id' => 12002,
                'status' => ReturnRequest::STATUS_REFUNDED,
                'reason_code' => 'product_defect',
                'evidence' => ['returns/demo-1002-defect.jpg'],
                'sla_due_at' => now()->subDays(3),
            ],
        );

        Refund::firstOrCreate(
            ['return_id' => $completedReturn->id],
            [
                'seller_id' => $seller->id,
                'order_id' => $completedReturn->order_id,
                'original_amount' => 1200.00,
                'refund_amount' => 1200.00,
                'method' => 'card',
                'status' => 'completed',
                'retries_count' => 0,
                'refunded_at' => now()->subDay(),
            ],
        );

        ExchangeRequest::firstOrCreate(
            ['seller_id' => $seller->id, 'order_id' => 8965445536],
            [
                'original_variant_id' => 7001,
                'requested_variant_id' => 7002,
                'price_diff' => 0,
                'stock_status' => 'in_stock',
                'shipping_status' => 'pickup_pending',
                'status' => 'pending',
                'exchange_reason' => 'wrong_size',
            ],
        );

        Otp::firstOrCreate(
            ['seller_user_id' => $owner->id, 'action' => 'login_2fa', 'identifier' => $owner->email],
            [
                'channel' => 'email',
                'code' => Hash::make('123456'),
                'expires_at' => now()->addMinutes(10),
            ],
        );

        Notification::firstOrCreate(
            ['seller_user_id' => $owner->id, 'event_type' => 'new_return'],
            [
                'title' => 'New return request',
                'body' => 'Return request RMA-DEMO-1001 needs your review.',
                'action_url' => '/returns/RMA-DEMO-1001',
            ],
        );

        StatusEvent::firstOrCreate(
            ['entity_type' => 'return_request', 'entity_id' => $return->id, 'to_status' => 'pending'],
            [
                'from_status' => 'created',
                'actor_type' => 'system',
                'comment' => 'Return request received from the buyer application.',
            ],
        );

        $ticket = SupportTicket::firstOrCreate(
            ['seller_id' => $seller->id, 'subject' => 'Question about return RMA-DEMO-1001'],
            [
                'created_by' => $owner->id,
                'return_id' => $return->id,
                'category' => 'returns',
                'status' => 'open',
            ],
        );

        $ticket->messages()->firstOrCreate(
            ['sender_type' => 'seller_user', 'sender_id' => $owner->id],
            ['message' => 'Please confirm whether the pickup label has been generated.', 'attachments' => []],
        );
    }
}
