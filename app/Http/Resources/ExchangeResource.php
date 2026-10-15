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

        // Format exchange_id as #EX- followed by ID / number
        $exchangeId = $this->exchange_number
            ? (str_starts_with((string) $this->exchange_number, '#EX-')
                ? $this->exchange_number
                : '#EX-'.ltrim(preg_replace('/^#?EX[-_]?/i', '', (string) $this->exchange_number)))
            : '#EX-'.$this->id;

        $buyerName = $this->customer?->name ?? ($this->buyer_id ? "Buyer #{$this->buyer_id}" : 'Unknown');
        $buyerEmail = $this->customer?->email ?? '-';

        return [
            // Row identifier
            'id' => $this->id,

            // Column 1: Exchange ID (formatted as #EX-...)
            'exchange_id' => $exchangeId,

            // Column 2: Order ID (formatted as #ORD-...)
            'order_id' => str_starts_with((string) $this->order_id, '#')
                ? (string) $this->order_id
                : ('#ORD-'.str_replace(['#ORD-', 'ORD-'], '', (string) $this->order_id)),

            // Column 3: Product Delivered
            'product_delivered' => $this->original_product_name ?? "Variant #{$this->original_variant_id}",

            // Column 4: Requested Product
            'requested_product' => $this->requested_product_name ?? "Variant #{$this->requested_variant_id}",

            // Column 5: Buyer Object with name and email
            'buyer' => [
                'id' => $this->customer?->id ?? $this->buyer_id,
                'name' => $buyerName,
                'email' => $buyerEmail,

            ],

            // Column 6: Price Difference
            'price_difference' => ((float) $this->price_diff).'$',

            // Column 7: Stock Availability
            'stock_availability' => $this->stock_status === 'in_stock' ? 'Available' : 'Out of stock',

            // Column 8: Exchange Reason
            'exchange_reason' => $this->exchange_reason,

            // Column 9: Buyer Notes
            'buyer_notes' => $this->buyer_notes ?? '-',

            // Column 10: Photos
            'photos' => $photos ?: [],

            // Column 11: Exchange Settings Status
            'exchange_settings_status' => ucfirst($this->status),

            // Raw status for programmatic usage
            'status' => $this->status,
        ];
    }
}
