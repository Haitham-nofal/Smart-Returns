<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RefundListResource extends JsonResource
{
    /**
     * Transform the resource into a clean Table Row representation matching the UI.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $customer = $this->returnRequest?->customer;

        return [
            // Row Identifier (Used for Action links: View Details)
            'id'            => $this->id,

            // Column 1: Order Id
            'order_id'      => $this->order_id,
            'order_number'  => '#ORD' . $this->order_id,

            // Column 2: Order Date
            'order_date'    => $this->returnRequest?->order_date?->format('M d, Y'),

            // Column 3: Customer (Avatar + Name + Email)
            'customer'      => [
                'id'         => $customer?->id ,
                'name'       => $customer->name ,
                'email'      => $customer?->email,
                'avatar_url' => $customer?->avatar_url,
            ],

            // Column 4: Refund Reason
            'refund_reason' => $this->reason,
           
            // Column 5: Refund Amount
            'refund_amount' => (float) $this->refund_amount,

            // Column 6: Status
            'status'        => $this->status,

            // Column 7: Refund Date
            'refund_date'   => $this->refunded_at?->format('M d, Y'),
        ];
    }
}
