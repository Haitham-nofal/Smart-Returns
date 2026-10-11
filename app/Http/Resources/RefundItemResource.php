<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RefundItemResource extends JsonResource
{
    /**
     * Transform the return item into a clean resource array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'order_item_id'     => $this->order_item_id,
            'product_id'        => $this->product_id,
            'variant_id'        => $this->variant_id,
            'product_image_url' => $this->product_image_url ? asset("storage/".$this->product_image_url) :null,
            'quantity'          => (int) $this->quantity,
            'unit_price'        => (float) $this->unit_price,
            'inspection_result' => $this->inspection_result,
            'restock_flag'      => $this->restock_flag,
        ];
    }
}
