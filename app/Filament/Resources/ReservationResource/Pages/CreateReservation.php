<?php

namespace App\Filament\Resources\ReservationResource\Pages;

use App\Filament\Resources\ReservationResource;
use App\Models\Enquiry;
use Filament\Resources\Pages\CreateRecord;
use Livewire\Attributes\Locked;

class CreateReservation extends CreateRecord
{
    protected static string $resource = ReservationResource::class;

    /** The enquiry this reservation is made from (?enquiry= in the URL), if any. */
    #[Locked]
    public ?int $enquiryId = null;

    protected function fillForm(): void
    {
        $enquiry = Enquiry::whereNull('reservation_id')->find(request()->integer('enquiry'));

        if (! $enquiry) {
            parent::fillForm();

            return;
        }

        $this->enquiryId = $enquiry->id;

        $this->callHook('beforeFill');
        $this->form->fill($enquiry->reservationDefaults());
        $this->callHook('afterFill');
    }

    protected function afterCreate(): void
    {
        if ($this->enquiryId) {
            Enquiry::find($this->enquiryId)?->markConverted($this->record);
        }
    }
}
