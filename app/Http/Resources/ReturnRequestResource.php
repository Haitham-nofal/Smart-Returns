<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReturnRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rma_no' => $this->rma_no,
            'order_id' => $this->order_id,
            'created_at' => $this->created_at?->toISOString(),
            'reason_code' => $this->reason_code,
            'reason_text' => $this->reason_text,
            'status' => $this->status,
            'items' => ReturnItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
