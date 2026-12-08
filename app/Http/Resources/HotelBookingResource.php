<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HotelBookingResource extends JsonResource
{
    /**
     * The customer's view of a hotel booking.
     */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'status' => $this->status,
            'check_in' => $this->check_in->toDateString(),
            'check_out' => $this->check_out->toDateString(),
            'nights' => $this->nights,
            'rooms_count' => $this->rooms_count,
            'guests_count' => $this->guests_count,
            'guest_name' => $this->guest_name,
            'guest_phone' => $this->guest_phone,
            'price_per_night' => (float) $this->price_per_night,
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
            'hotel' => new HotelResource($this->whenLoaded('hotel')),
            'room' => new RoomResource($this->whenLoaded('room')),
            'created_at' => $this->created_at,
        ];
    }
}
