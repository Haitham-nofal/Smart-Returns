<?php

namespace App\Http\Resources\Analytics;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReturnCustomerResource extends JsonResource
{
    /**
     * Transform the resource into an array matching the customer segmentation schema.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = is_array($this->resource) ? $this->resource : (array) $this->resource;

        $segments = collect($data['segments'] ?? [])->map(function ($s) {
            $s = is_array($s) ? $s : (array) $s;
            $key = (string) ($s['key'] ?? $s['segment'] ?? '');

            return [
                'key'        => $key,
                'label'      => $s['label'] ?? ucwords(str_replace('_', ' ', $key)),
                'count'      => (int) ($s['count'] ?? 0),
                'percentage' => round((float) ($s['percentage'] ?? 0.0), 1),
                'segment'    => $key, // backwards compatibility alias
            ];
        })->values()->all();

        return [
            'total_customers' => (int) ($data['total_customers'] ?? 0),
            'segments'        => $segments,
        ];
    }
}
