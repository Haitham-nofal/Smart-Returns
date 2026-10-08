<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RefundResource extends JsonResource
{
    /**
     * Transform the resource into a clean, decoupled API contract.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $customer = $this->returnRequest?->customer;

        return [
            // Table Row Direct Attributes
            'id'              => $this->id,
            'refund_id'       => $this->id,
            'order_id'        => $this->order_id,
            'order_number'    => '#ORD' . $this->order_id,
            'order_date'      => $this->returnRequest?->order_date?->toDateString(),
            'return_id'       => $this->return_id,
            'rma_no'          => $this->returnRequest?->rma_no,

            // Real Customer Model Relationship
            'customer'        => [
                'id'         => $customer?->id ?? $this->returnRequest?->buyer_id,
                'name'       => $customer?->name ?? ($this->returnRequest?->buyer_id ? "Customer #{$this->returnRequest->buyer_id}" : null),
                'email'      => $customer?->email,
                'phone'      => $customer?->phone,
                'avatar_url' => $customer?->avatar_url,
            ],

            // Refund Details & Reason
            'reason'          => $this->reason 
                ?? ($this->returnRequest?->reason_text ?: ($this->returnRequest?->reason_code ? ucwords(str_replace('_', ' ', $this->returnRequest->reason_code)) : null)),
            'amount'          => (float) $this->refund_amount,
            'refund_amount'   => (float) $this->refund_amount,
            'original_amount' => (float) $this->original_amount,

            // Status & Payment Method
            'status'          => $this->status,
            'status_label'    => $this->status === 'failed' ? 'Rejected' : ucfirst($this->status),
            'method'          => $this->method,
            'refund_method'   => $this->method,
            'refund_date'     => $this->refunded_at?->toDateString(),

            // Technical details for modals & retries
            'failure_reason'  => $this->failure_reason,
            'retries_count'   => (int) $this->retries_count,
            'refunded_at'     => $this->refunded_at?->toIso8601String(),
            'created_at'      => $this->created_at?->toIso8601String(),

            // Relations loaded conditionally via whenLoaded to prevent N+1 queries
            'return_request'  => $this->whenLoaded('returnRequest', function () {
                return [
                    'id'         => $this->returnRequest->id,
                    'rma_no'     => $this->returnRequest->rma_no,
                    'buyer_id'   => $this->returnRequest->buyer_id,
                    'order_date' => $this->returnRequest->order_date?->toDateString(),
                    'items'      => $this->returnRequest->relationLoaded('items')
                        ? RefundItemResource::collection($this->returnRequest->items)
                        : [],
                ];
            }),
        ];
    }
}
