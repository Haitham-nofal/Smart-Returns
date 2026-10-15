<?php

namespace App\Http\Resources\Analytics;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReturnProductResource extends JsonResource
{
    /**
     * Transform the resource into an array matching the standard product analytics schema.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $item = is_array($this->resource) ? $this->resource : (array) $this->resource;

        $imageUrl        = $item['product_image'] ?? $item['product_image_url'] ?? 'https://placehold.co/100x100?text=Product';
        $numberOfReturns = (int) ($item['number_of_returns'] ?? $item['total_quantity_returned'] ?? 0);

        return [
            'product_id'              => (int) ($item['product_id'] ?? 0),
            'product_name'            => (string) ($item['product_name'] ?? ''),
            'product_image'           => $imageUrl, // primary key
            'product_image_url'       => $imageUrl, // backwards compatibility alias matching Overview
            'number_of_returns'       => $numberOfReturns,
            'total_quantity_returned' => (int) ($item['total_quantity_returned'] ?? $numberOfReturns),
            'delivered_units'         => (int) ($item['delivered_units'] ?? 0),
            'return_rate'             => (float) ($item['return_rate'] ?? 0.0),
            'trend'                   => $item['trend'] ?? [],
            'rank'                    => $item['rank'] ?? null,
        ];
    }
}
