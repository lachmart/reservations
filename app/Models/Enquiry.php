<?php

namespace App\Models;

use App\Enums\EnquiryStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A "poptávka" sent from the website form: the customer asks instead of
 * building a cart. The admin (Filament or MCP) turns it into a reservation.
 */
class Enquiry extends Model
{
    use HasFactory;

    /** Longest note the reservation form accepts. */
    public const NOTE_LIMIT = 1000;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'event_date',
        'event_type',
        'event_place',
        'message',
        'page',
        'status',
        'admin_note',
        'reservation_id',
    ];

    protected $attributes = [
        'status' => 'new',
    ];

    protected $casts = [
        'event_date' => 'date',
        'status' => EnquiryStatus::class,
        'reservation_id' => 'integer',
    ];

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    /**
     * Values for a new reservation made from this enquiry. The term is a guess
     * (event day 10:00 to the next day 10:00) for the admin to adjust.
     *
     * @return array<string, mixed>
     */
    public function reservationDefaults(): array
    {
        $start = $this->event_date?->copy()->setTime(10, 0);

        return [
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'event_type' => $this->event_type,
            'event_place' => $this->event_place,
            'note' => Str::limit("Poptávka #{$this->id}: {$this->message}", self::NOTE_LIMIT - 1, '…'),
            'start_date' => $start?->format('Y-m-d H:i:s'),
            'end_date' => $start?->copy()->addDay()->format('Y-m-d H:i:s'),
            'is_active' => true,
            'is_paid' => false,
        ];
    }

    /** Link the reservation made from this enquiry and close the enquiry. */
    public function markConverted(Reservation $reservation): void
    {
        $this->update([
            'reservation_id' => $reservation->id,
            'status' => EnquiryStatus::Handled,
        ]);
    }

    /**
     * Every field, as the admin MCP tools report it.
     *
     * @return array<string, mixed>
     */
    public function toAdminArray(): array
    {
        return [
            'id' => $this->id,
            'received_at' => $this->created_at?->toIso8601String(),
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'event_date' => $this->event_date?->toDateString(),
            'event_type' => $this->event_type,
            'event_place' => $this->event_place,
            'status' => $this->status->value,
            'reservation_id' => $this->reservation_id,
            'message' => $this->message,
            'admin_note' => $this->admin_note,
            'page' => $this->page,
        ];
    }
}
