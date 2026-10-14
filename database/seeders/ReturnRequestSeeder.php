<?php

namespace Database\Seeders;

use App\Models\ReturnRequest;
use App\Models\Seller;
use Illuminate\Database\Seeder;

class ReturnRequestSeeder extends Seeder
{
    public function run(): void
    {
        $seller = Seller::where('email', 'demo-seller@example.com')->firstOrFail();
        $policy = $seller->returnPolicies()->where('version', 1)->firstOrFail();

        // 20 rich scenarios ensuring all 7 statuses are covered and no null values
        $scenarios = [
            1001 => ['pending',    null,        899,  'customer_changed_mind',   'The customer prefers a different color.',               'Item is brand new and untouched in box.'],
            1002 => ['refunded',   'completed', 1200, 'product_defect',          'Screen flickers intermittently upon powering on.',      'Defective screen issue observed right after unboxing.'],
            1003 => ['approved',   null,        350,  'wrong_item',              'Received black shoes instead of white ones.',           'Requesting replacement or approved return.'],
            1004 => ['in_transit', null,        650,  'damaged_in_transit',      'Package arrived with crushed external cardboard.',      'Shipping carrier dropped parcel; outer seal torn.'],
            1005 => ['received',   'pending',   800,  'missing_accessories',     'Charging cable and adapter are missing from parcel.',   'Returned without charger; warehouse is inspecting.'],
            1006 => ['received',   'failed',    500,  'quality_not_expected',    'Fabric material does not match product images.',        'Customer dissatisfied with cotton blend quality.'],
            1007 => ['rejected',   null,        250,  'customer_changed_mind',   'The return window has expired past 30 days policy.',    'Attempted return after policy deadline.'],
            1008 => ['cancelled',  null,        450,  'customer_changed_mind',   'Customer decided to keep the product after all.',       'Buyer cancelled return request voluntarily.'],
            1009 => ['refunded',   'completed', 1000, 'product_defect',          'Left audio channel stopped working after 2 days.',      'Speaker malfunction verified and accepted.'],
            1010 => ['refunded',   'completed', 600,  'wrong_item',              'Sent 128GB version instead of requested 256GB model.',  'Incorrect SKU picked at fulfillment stage.'],
            1011 => ['refunded',   'completed', 1450, 'product_defect',          'Device battery drains from 100% to 0% in two hours.',   'Defective lithium cell confirmed by warehouse.'],
            1012 => ['received',   'pending',   920,  'size_incompatibility',    'Shoe size 42 is too narrow for buyer feet.',            'Needs size 43 or complete refund.'],
            1013 => ['refunded',   'completed', 1100, 'delayed_delivery',        'Item arrived 14 days late after event deadline.',       'Package delivered after customer needed it.'],
            1014 => ['received',   'failed',    740,  'wrong_item',              'Received standard edition instead of pro package.',     'Wrong item shipped; waiting for retry.'],
            1015 => ['refunded',   'completed', 1350, 'product_defect',          'Power button is jammed and fails to click.',            'Mechanical button defect approved for refund.'],
            1016 => ['received',   'pending',   480,  'missing_accessories',     'Mounting screws and wall bracket missing from box.',    'Partial shipment missing essential mounting kit.'],
            1017 => ['refunded',   'completed', 1600, 'product_defect',          'Camera lens exhibits permanent internal lens smudge.',  'Optical defect verified upon warehouse intake.'],
            1018 => ['received',   'escalated', 2100, 'product_defect',          'Laptop motherboard fails to post; kernel panic.',       'High value item auto-escalated for senior review.'],
            1019 => ['refunded',   'completed', 850,  'quality_not_expected',    'Leather texture differs significantly from catalogue.', 'Returned within 14 days statutory cooling period.'],
            1020 => ['received',   'pending',   670,  'customer_changed_mind',   'Buyer received duplicate birthday gift from family.',   'Unopened packaging, eligible for full wallet refund.'],
        ];

        foreach ($scenarios as $number => [$status, $refundStatus, $amount, $reasonCode, $reasonText, $buyerNotes]) {
            $isHistorical = $number > 1008;
            $orderDate = $isHistorical ? now()->subDays(50 + ($number - 1009) * 3) : now()->subDays(($number % 8) + 4);
            $createdAt = $isHistorical ? now()->subDays(42 + ($number - 1009) * 3) : now()->subDays(($number % 8) + 2);

            $return = ReturnRequest::updateOrCreate(
                ['rma_no' => 'RMA-DEMO-' . $number],
                [
                    'seller_id'        => $seller->id,
                    'policy_id'        => $policy->id,
                    'order_id'         => 8965444533 + $number,
                    'order_date'       => $orderDate,
                    'buyer_id'         => 11000 + $number, // Maps to customers 12001 .. 12020
                    'status'           => $status,
                    'reason_code'      => $reasonCode,
                    'reason_text'      => $reasonText,
                    'rejection_reason' => $status === 'rejected' ? 'Return request exceeded the 14-day policy limit.' : null,
                    'buyer_notes'      => $buyerNotes,
                    'evidence'         => [
                        'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=600&q=80',
                    ],
                    'sla_due_at'       => now()->addHours(48),
                ]
            );

            $return->timestamps = false;
            $return->created_at = $createdAt;
            $return->updated_at = $createdAt;
            $return->save();
        }
    }
}
