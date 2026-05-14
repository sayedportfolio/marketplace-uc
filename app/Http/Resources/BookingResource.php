<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'booking_status_id' => $this->booking_status_id,
            'e_service_id' => $this->e_service_id,
            'e_provider_id' => $this->e_provider_id,
            'user_id' => $this->user_id,
            'address_id' => $this->address_id,
            'coupon_id' => $this->coupon_id,
            'quantity' => $this->quantity,
            'price' => $this->price,
            'total' => $this->total,
            'tax' => $this->tax,
            'service_fee' => $this->service_fee,
            'booking_at' => $this->booking_at,
            'hint' => $this->hint,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relations
            'booking_status' => new BookingStatusResource($this->whenLoaded('bookingStatus')),
            'e_service' => new EServiceResource($this->whenLoaded('eService')),
            'e_provider' => new EProviderResource($this->whenLoaded('eProvider')),
            'user' => new UserResource($this->whenLoaded('user')),
            'address' => new AddressResource($this->whenLoaded('address')),
            'coupon' => new CouponResource($this->whenLoaded('coupon')),
            'options' => OptionResource::collection($this->whenLoaded('options')),
            'taxes' => TaxResource::collection($this->whenLoaded('taxes')),
        ];
    }
}
