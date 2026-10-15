<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RefundDetailResource extends JsonResource
{
    /**
     * Transform the resource into a comprehensive Refund Detail representation.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $customer = $this->returnRequest?->customer;

        return [
            // Core Identifiers
            'id'              => $this->id,
            'order_id'        => $this->order_id,
            'order_number'    => '#ORD' . $this->order_id,
            'return_id'       => $this->return_id,
            'rma_no'          => $this->returnRequest?->rma_no,

            // Financial Summary
            'refund_amount'   => (float) $this->refund_amount,
            'original_amount' => (float) $this->original_amount,
            'method'          => $this->method,

            // Status & Diagnostics
            'status'          => $this->status,
            'status_label'    => $this->status === 'failed' ? 'Rejected' : ucfirst($this->status),
            'failure_reason'  => $this->failure_reason,
            'retries_count'   => (int) $this->retries_count,
            'can_retry'       => $this->status === 'failed' && $this->retries_count < 3,

            // Reason & Timestamps
            'reason'          => $this->reason 
                ?? ($this->returnRequest?->reason_text ?: ($this->returnRequest?->reason_code ? ucwords(str_replace('_', ' ', $this->returnRequest->reason_code)) : 'Standard Return')),
            'refunded_at'     => $this->refunded_at?->toIso8601String(),
            'created_at'      => $this->created_at?->toIso8601String(),
            'order_date'      => $this->returnRequest?->order_date?->format('M d, Y'),

            // Full Customer Details
            'customer'        => [
                'id'         => $customer?->id ?? $this->returnRequest?->buyer_id,
                'name'       => $customer?->name ?? ($this->returnRequest?->buyer_id ? "Customer #{$this->returnRequest->buyer_id}" : null),
                'email'      => $customer?->email,
                'phone'      => $customer?->phone,
                'avatar_url' => $customer?->avatar_url,
            ],

            // Full Return Request & Items (for Details Modal / Drawer)
            'return_request'  => $this->whenLoaded('returnRequest', function () {
                return [
                    'id'               => $this->returnRequest->id,
                    'rma_no'           => $this->returnRequest->rma_no,
                    'status'           => $this->returnRequest->status,
                    'reason_code'      => $this->returnRequest->reason_code,
                    'reason_text'      => $this->returnRequest->reason_text,
                    'rejection_reason' => $this->returnRequest->rejection_reason,
                    'buyer_notes'      => $this->returnRequest->buyer_notes,
                    'evidence'         => $this->returnRequest->evidence,
                    'created_at'       => $this->returnRequest->created_at?->toIso8601String(),
                    'items'            => $this->returnRequest->relationLoaded('items')
                        ? RefundItemResource::collection($this->returnRequest->items)
                        : [],
                ];
            }),

            // Status Audit Events
            'status_events'   => $this->whenLoaded('statusEvents'),
        ];
    }
}
