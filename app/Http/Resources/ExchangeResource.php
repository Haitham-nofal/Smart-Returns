<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExchangeResource extends JsonResource
{
    /**
     * Transform the resource into an array matching the Exchange Requests UI table.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $photos = is_array($this->photos) ? $this->photos : json_decode($this->photos ?? '[]', true);

return [
    'id'                  => $this->id,
    'order_id'            => $this->order_id,
    'product_delivered'   => $this->original_product_name,
    'requested_product'   => $this->requested_product_name,
    'buyer'               => $this->customer?->name,
    'price_difference'    => $this->price_diff,
    'stock_availability'  => $this->stock_status,
    'exchange_reason'     => $this->exchange_reason,
    'buyer_notes'         => $this->buyer_notes,
    'photos'              => $this->photos,
    'status'              => $this->status,
];

    }
}
