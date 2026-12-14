<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Enquiry;
use App\Models\Reservation;
use Laravel\Mcp\Server\Attributes\Title;

/**
 * Admin flavour of create-reservation: items are optional (add more later with
 * add-reservation-item), price / active / paid may be overridden, warehouse
 * extras may be listed and the reservation may close an enquiry.
 */
#[Title('Create reservation')]
class AdminCreateReservation extends CreateReservation
{
    /** Admin fields stored on the reservation as given. */
    private const OVERRIDE_FIELDS = ['price', 'is_active', 'is_paid', 'extra_items'];

    public function name(): string
    {
        return 'create-reservation';
    }

    public function description(): string
    {
        return 'Create a reservation, optionally with items (availability is checked and the '
            .'price computed from them). Add more items later with add-reservation-item. '
            .'price, is_active and is_paid override the computed values. extra_items lists '
            .'warehouse extras that are not catalog products. enquiry_id links the enquiry '
            .'it is made from and marks it handled. Sends no e-mails.';
    }

    protected function isAdmin(): bool
    {
        return true;
    }

    protected function rules(): array
    {
        return array_merge(parent::rules(), [
            'items' => ['nullable', 'array'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'is_paid' => ['nullable', 'boolean'],
            'extra_items' => ['nullable', 'array'],
            'extra_items.*.name' => ['required', 'string', 'max:255'],
            'extra_items.*.amount' => ['required', 'integer', 'min:1'],
            'enquiry_id' => ['nullable', 'integer'],
        ]);
    }

    protected function precheck(array $data): ?string
    {
        if (empty($data['enquiry_id'])) {
            return null;
        }

        $enquiry = Enquiry::find($data['enquiry_id']);

        if (! $enquiry) {
            return "No enquiry found with id {$data['enquiry_id']}. Nothing was saved.";
        }

        if ($enquiry->reservation_id) {
            return "Enquiry #{$enquiry->id} is already linked to reservation #{$enquiry->reservation_id}. Nothing was saved.";
        }

        return null;
    }

    protected function afterCreate(Reservation $reservation, array $data): void
    {
        $overrides = array_filter(
            array_intersect_key($data, array_flip(self::OVERRIDE_FIELDS)),
            fn ($v) => ! is_null($v),
        );

        if ($overrides) {
            $reservation->update($overrides);
        }

        if (! empty($data['enquiry_id'])) {
            Enquiry::find($data['enquiry_id'])?->markConverted($reservation);
        }
    }

    protected function present(Reservation $reservation): array
    {
        return parent::present($reservation) + [
            'extra_items' => $reservation->extra_items ?? [],
            'enquiry_id' => Enquiry::where('reservation_id', $reservation->id)->value('id'),
        ];
    }
}
