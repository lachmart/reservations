<?php

namespace App\Filament\Resources\EnquiryResource\Pages;

use App\Enums\EnquiryStatus;
use App\Filament\Resources\EnquiryResource;
use App\Filament\Resources\ReservationResource;
use App\Models\Enquiry;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewEnquiry extends ViewRecord
{
    protected static string $resource = EnquiryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createReservation')
                ->label('Vytvořit rezervaci')
                ->icon('heroicon-o-calendar-days')
                ->url(fn (Enquiry $record): string => ReservationResource::getUrl('create', ['enquiry' => $record->id]))
                ->hidden(fn (Enquiry $record): bool => filled($record->reservation_id)),
            Action::make('markHandled')
                ->label('Vyřízeno')
                ->icon('heroicon-o-check')
                ->color('success')
                ->action(fn (Enquiry $record) => $record->update(['status' => EnquiryStatus::Handled]))
                ->hidden(fn (Enquiry $record): bool => $record->status === EnquiryStatus::Handled),
            Action::make('reject')
                ->label('Zamítnout')
                ->icon('heroicon-o-x-mark')
                ->color('gray')
                ->requiresConfirmation()
                ->action(fn (Enquiry $record) => $record->update(['status' => EnquiryStatus::Rejected]))
                ->hidden(fn (Enquiry $record): bool => $record->status === EnquiryStatus::Rejected),
            EditAction::make(),
        ];
    }
}
