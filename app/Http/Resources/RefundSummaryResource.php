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

        return [
            'total_refund' => [
                'value'      => (int) ($metrics['all'] ?? 0),
                'percentage' => (float) ($metrics['total_count_growth'] ?? 0),
            ],
            'refunded_amount' => [
                'value'      => (float) ($metrics['total_refunded_amount'] ?? 0),
                'percentage' => (float) ($metrics['total_amount_growth'] ?? 0),
            ],
            'completed' => [
                'value'      => (int) ($metrics['completed'] ?? 0),
                'percentage' => (float) ($metrics['completed_percentage'] ?? 0),
            ],
            'pending' => [
                'value'      => (int) ($metrics['pending'] ?? 0),
                'percentage' => (float) ($metrics['pending_percentage'] ?? 0),
            ],
            'rejected' => [
                'value'      => (int) ($metrics['failed'] ?? 0),
                'percentage' => (float) ($metrics['rejected_percentage'] ?? 0),
            ],
        ];
    }
}
