<?php

namespace Database\Seeders;

use App\Models\ReturnPolicy;
use App\Models\Seller;
use Illuminate\Database\Seeder;

class ReturnPolicySeeder extends Seeder
{
    public function run(): void
    {
        $seller = Seller::where('email', 'demo-seller@example.com')->firstOrFail();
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
    }
}
