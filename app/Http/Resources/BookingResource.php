<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    /**
     * The customer's view of a booking. The passport number is masked (only the last 3 characters show).
     */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'status' => $this->status,
            'passengers_count' => $this->passengers_count,
            'price_per_passenger' => (float) $this->price_per_passenger,
            'total_price' => (float) $this->total_price,

            // Payment: only while "pending". Pay before expires_at (can_pay tells if it is still possible).
            'expires_at' => $this->expires_at,
            'can_pay' => $this->canBePaid(),
            'paid_at' => $this->paid_at,

            // Cancellation: filled when status is "cancelled"
            'cancelled_at' => $this->cancelled_at,
            'cancel_reason' => $this->cancel_reason,
            'cancellation_fee' => $this->cancellation_fee === null ? null : (float) $this->cancellation_fee,
            'refund_amount' => $this->refund_amount === null ? null : (float) $this->refund_amount,
            'refund_status' => $this->refund_status,

            // What the customer would get back if the booking were cancelled right now (confirmed bookings only)
            'refund_if_cancelled_now' => $this->isConfirmed() ? $this->refundIfCancelledNow() : null,

            'flight' => new FlightResource($this->whenLoaded('flight')),
            'passengers' => $this->whenLoaded('passengers', fn () => $this->passengers->map(fn ($passenger) => [
                'full_name' => $passenger->full_name,
                'passport_number' => $passenger->maskedPassport(),
                'birth_date' => $passenger->birth_date->toDateString(),
            ])),
            'created_at' => $this->created_at,
        ];
    }
}
