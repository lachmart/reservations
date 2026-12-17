<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(\Illuminate\Http\Request $request): array
    {
        $term = \App\Support\Term::tryFromInterval($this->start_date, $this->end_date);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            // The stored interval (end excluded) and, for people, the event days.
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'first_day' => $term?->firstDay()->toDateString(),
            'last_day' => $term?->lastDay()->toDateString(),
            'days' => $term?->days(),
            'total_price' => (float) $this->price,
            'note' => $this->note,
            'is_active' => $this->is_active,
            'is_paid' => $this->is_paid,
            'items' => ReservationItemResource::collection($this->whenLoaded('reservationItems')),
        ];
    }
}
