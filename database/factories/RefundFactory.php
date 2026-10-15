<?php

namespace Database\Factories;

use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Models\Seller;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Refund>
 */
class RefundFactory extends Factory
{
    protected $model = Refund::class;

    public function definition(): array
    {
        $amount = fake()->randomFloat(2, 50, 1500);

        return [
            'return_id'       => fn () => ReturnRequest::query()->first()?->id ?? ReturnRequest::factory()->create()->id,
            'seller_id'       => fn () => Seller::query()->first()?->id ?? Seller::factory()->create()->id,
            'order_id'        => fake()->numberBetween(8965440000, 8965499999),
            'original_amount' => $amount,
            'refund_amount'   => $amount,
            'method'          => fake()->randomElement([Refund::METHOD_CARD, Refund::METHOD_WALLET]),
            'status'          => Refund::STATUS_COMPLETED,
            'failure_reason'  => null,
            'retries_count'   => 0,
            'refunded_at'     => now(),
        ];
    }

    public function forReturnRequest(ReturnRequest $returnRequest, ?float $amount = null): static
    {
        return $this->state(function () use ($returnRequest, $amount) {
            $item = $returnRequest->items()->first();
            $refundVal = $amount ?? ($item ? (float) ($item->unit_price * $item->quantity) : 800.00);

            return [
                'return_id'       => $returnRequest->id,
                'seller_id'       => $returnRequest->seller_id,
                'order_id'        => $returnRequest->order_id,
                'original_amount' => $refundVal,
                'refund_amount'   => $refundVal,
                'refunded_at'     => $returnRequest->updated_at ?? now(),
                'created_at'      => $returnRequest->created_at ?? now(),
                'updated_at'      => $returnRequest->updated_at ?? now(),
            ];
        });
    }

    public function completed(?Carbon $refundedAt = null): static
    {
        return $this->state(fn () => [
            'status'         => Refund::STATUS_COMPLETED,
            'refunded_at'    => $refundedAt ?? now(),
            'failure_reason' => null,
            'retries_count'  => 0,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'status'         => Refund::STATUS_PENDING,
            'refunded_at'    => null,
            'failure_reason' => null,
            'retries_count'  => 0,
        ]);
    }

    public function failed(?string $reason = null): static
    {
        return $this->state(fn () => [
            'status'         => Refund::STATUS_FAILED,
            'refunded_at'    => null,
            'failure_reason' => $reason ?? 'Payment provider temporarily unavailable.',
            'retries_count'  => 1,
        ]);
    }
}
