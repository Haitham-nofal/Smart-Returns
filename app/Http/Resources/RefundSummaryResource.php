<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RefundSummaryResource extends JsonResource
{
    /**
     * Transform the summary metrics into clean values matching the design cards.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $metrics = $this->resource;

        $completedValue = is_array($metrics['completed'] ?? null)
            ? ($metrics['completed']['value'] ?? 0)
            : ($metrics['completed'] ?? 0);

        $pendingValue = is_array($metrics['pending'] ?? null)
            ? ($metrics['pending']['value'] ?? 0)
            : ($metrics['pending'] ?? 0);

        $rejectedValue = is_array($metrics['rejected'] ?? null)
            ? ($metrics['rejected']['value'] ?? 0)
            : ($metrics['rejected'] ?? 0);

        $totalValue = is_array($metrics['total_refund'] ?? null)
            ? ($metrics['total_refund']['value'] ?? 0)
            : ($metrics['all'] ?? 0);

        $amountValue = is_array($metrics['refunded_amount'] ?? null)
            ? ($metrics['refunded_amount']['value'] ?? 0)
            : ($metrics['total_refunded_amount'] ?? 0);

        return [
            'total_refund' => [
                'value'      => (int) $totalValue,
                'percentage' => (float) ($metrics['total_count_growth'] ?? 0),
            ],
            'refunded_amount' => [
                'value'      => (float) $amountValue,
                'percentage' => (float) ($metrics['total_amount_growth'] ?? 0),
            ],
            'completed' => [
                'value'      => (int) $completedValue,
                'percentage' => (float) ($metrics['completed_percentage'] ?? 0),
            ],
            'pending' => [
                'value'      => (int) $pendingValue,
                'percentage' => (float) ($metrics['pending_percentage'] ?? 0),
            ],
            'rejected' => [
                'value'      => (int) $rejectedValue,
                'percentage' => (float) ($metrics['rejected_percentage'] ?? 0),
            ],
        ];
    }
}
