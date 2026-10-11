<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\ReturnPolicy;
use App\Models\ReturnRequest;
use App\Models\Seller;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReturnRequest>
 */
class ReturnRequestFactory extends Factory
{
    protected $model = ReturnRequest::class;

    public const REASON_TEMPLATES = [
        'customer_changed_mind' => [
            'reason_text' => 'Customer changed mind / no longer needed.',
            'buyer_notes' => 'Product is brand new, completely sealed in original packaging. Found a replacement locally.',
            'evidence'    => [],
        ],
        'product_defect' => [
            'reason_text' => 'Hardware malfunction or manufacturing cosmetic defect.',
            'buyer_notes' => 'Device arrived with minor casing defect and failed to maintain steady charge during initial test.',
            'evidence'    => ['returns/demo-defect.jpg'],
        ],
        'wrong_item' => [
            'reason_text' => 'Received wrong item or incorrect variant.',
            'buyer_notes' => 'The shipment contained a different color and model compared to my invoice order confirmation.',
            'evidence'    => [],
        ],
        'size_mismatch' => [
            'reason_text' => 'Size does not match sizing chart expectations.',
            'buyer_notes' => 'Ordered standard size, but the fit is noticeably smaller than expected. Need to return for refund.',
            'evidence'    => [],
        ],
        'not_as_described' => [
            'reason_text' => 'Item differs noticeably from catalog photos and specifications.',
            'buyer_notes' => 'Fabric blend and build quality do not reflect the premium description on the storefront.',
            'evidence'    => [],
        ],
    ];

    public const REJECTION_REASONS = [
        'Return policy window (14 days) has expired.',
        'Item missing manufacturer original tags or barcode packaging.',
        'Physical damage inconsistent with standard transit or manufacturing defect.',
    ];

    public function definition(): array
    {
        $reasonKey      = fake()->randomElement(array_keys(self::REASON_TEMPLATES));
        $reasonTemplate = self::REASON_TEMPLATES[$reasonKey];

        return [
            'seller_id'        => fn () => Seller::query()->first()?->id ?? Seller::factory()->create()->id,
            'policy_id'        => fn () => ReturnPolicy::query()->first()?->id ?? ReturnPolicy::factory()->create()->id,
            'order_id'         => fake()->numberBetween(8965440000, 8965499999),
            'order_date'       => now()->subDays(10),
            'buyer_id'         => fn () => Customer::query()->first()?->id ?? Customer::factory()->create()->id,
            'rma_no'           => 'RMA-' . fake()->unique()->numerify('#####'),
            'status'           => ReturnRequest::STATUS_PENDING,
            'reason_code'      => $reasonKey,
            'reason_text'      => $reasonTemplate['reason_text'],
            'rejection_reason' => null,
            'buyer_notes'      => $reasonTemplate['buyer_notes'],
            'evidence'         => $reasonTemplate['evidence'],
            'sla_due_at'       => now()->addHours(48),
        ];
    }

    public function forSeller(Seller|int $seller): static
    {
        $id = $seller instanceof Seller ? $seller->id : $seller;

        return $this->state(fn () => ['seller_id' => $id]);
    }

    public function forPolicy(ReturnPolicy|int $policy): static
    {
        $id = $policy instanceof ReturnPolicy ? $policy->id : $policy;

        return $this->state(fn () => ['policy_id' => $id]);
    }

    public function forCustomer(Customer|int $customer): static
    {
        $id = $customer instanceof Customer ? $customer->id : $customer;

        return $this->state(fn () => ['buyer_id' => $id]);
    }

    public function withRma(string|int $rmaNo): static
    {
        $formatted = is_numeric($rmaNo) ? "RMA-DEMO-{$rmaNo}" : $rmaNo;

        return $this->state(fn () => ['rma_no' => $formatted]);
    }

    public function withReason(string $reasonCode): static
    {
        $template = self::REASON_TEMPLATES[$reasonCode] ?? self::REASON_TEMPLATES['customer_changed_mind'];

        return $this->state(fn () => [
            'reason_code' => $reasonCode,
            'reason_text' => $template['reason_text'],
            'buyer_notes' => $template['buyer_notes'],
            'evidence'    => $template['evidence'],
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => ReturnRequest::STATUS_PENDING]);
    }

    public function approved(): static
    {
        return $this->state(fn () => ['status' => ReturnRequest::STATUS_APPROVED]);
    }

    public function inTransit(): static
    {
        return $this->state(fn () => ['status' => ReturnRequest::STATUS_IN_TRANSIT]);
    }

    public function received(): static
    {
        return $this->state(fn () => ['status' => ReturnRequest::STATUS_RECEIVED]);
    }

    public function refunded(): static
    {
        return $this->state(fn () => ['status' => ReturnRequest::STATUS_REFUNDED]);
    }

    public function rejected(?string $reason = null): static
    {
        return $this->state(fn () => [
            'status'           => ReturnRequest::STATUS_REJECTED,
            'rejection_reason' => $reason ?? fake()->randomElement(self::REJECTION_REASONS),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => ReturnRequest::STATUS_CANCELLED]);
    }

    /**
     * Expressive timestamp synchronization across the full rolling year.
     */
    public function createdDaysAgo(int $days, ?int $jitterHours = 0): static
    {
        return $this->state(function (array $attributes) use ($days, $jitterHours) {
            $created = Carbon::now()
                ->subDays($days)
                ->subHours($jitterHours ?? 0);

            $orderDate = $created->copy()->subDays(fake()->numberBetween(3, 10));

            $status = $attributes['status'] ?? ReturnRequest::STATUS_PENDING;

            $updated = match ($status) {
                'pending'    => $created->copy()->addMinutes(30),
                'approved'   => $created->copy()->addHours(6),
                'in_transit' => $created->copy()->addDays(2)->addHours(4),
                'received'   => $created->copy()->addDays(4)->addHours(2),
                'refunded'   => $created->copy()->addDays(5)->addHours(8),
                'rejected'   => $created->copy()->addHours(12),
                'cancelled'  => $created->copy()->addHours(8),
                default      => $created->copy(),
            };

            if ($updated->isFuture()) {
                $updated = Carbon::now()->subMinutes(15);
            }

            $slaDueAt = ($status === 'pending' && $days <= 2)
                ? Carbon::now()->addHours(36)
                : $created->copy()->addHours(48);

            return [
                'order_date' => $orderDate,
                'created_at' => $created,
                'updated_at' => $updated,
                'sla_due_at' => $slaDueAt,
            ];
        });
    }
}
