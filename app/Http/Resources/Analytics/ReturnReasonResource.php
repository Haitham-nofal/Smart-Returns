<?php

namespace App\Http\Resources\Analytics;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReturnReasonResource extends JsonResource
{
    /**
     * Transform the resource into an array matching the standard categorical schema.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $item = is_array($this->resource) ? $this->resource : (array) $this->resource;

        $key   = (string) ($item['key'] ?? $item['reason'] ?? '');
        $count = (int) ($item['count'] ?? 0);
        $perc  = (float) ($item['percentage'] ?? 0.0);

        return [
            'key'        => $key,
            'label'      => $item['label'] ?? ucwords(str_replace('_', ' ', $key)),
            'count'      => $count,
            'percentage' => round($perc, 1),
            'reason'     => $key, // backwards compatibility alias with Overview baseline
        ];
    }
}
