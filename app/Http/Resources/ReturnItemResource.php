<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReturnItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'order_item_id' => $this->order_item_id,
            'product_id' => $this->product_id,
            'variant_id' => $this->variant_id,
            'product_image_url' => $this->product_image_url,
            'quantity' => $this->quantity,
            'unit_price' => $this->unit_price,
        ];
    }
}
