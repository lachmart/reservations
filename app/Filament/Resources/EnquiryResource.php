<?php

namespace App\Filament\Resources;

use App\Enums\EnquiryStatus;
use App\Filament\Resources\EnquiryResource\Pages;
use App\Models\Enquiry;
use Filament\Forms;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * "Poptávky" sent from the website form. They only come from the web, so there
 * is no create page: the admin changes the status, keeps an internal note and
 * turns an enquiry into a reservation (ViewEnquiry).
 */
class EnquiryResource extends Resource
{
    protected static ?string $model = Enquiry::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-inbox';

    protected static ?string $navigationLabel = 'Poptávky';

    protected static ?string $modelLabel = 'poptávka';

    protected static ?string $pluralModelLabel = 'poptávky';

    public static function getNavigationBadge(): ?string
    {
        $new = Enquiry::where('status', EnquiryStatus::New)->count();

        return $new > 0 ? (string) $new : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\Select::make('status')
                    ->label('Stav')
                    ->options(EnquiryStatus::class)
                    ->required(),
                Forms\Components\Textarea::make('admin_note')
                    ->label('Interní poznámka')
                    ->rows(4)
                    ->maxLength(5000)
                    ->columnSpanFull(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('created_at')->label('Přijato')->dateTime('j. n. Y H:i'),
                TextEntry::make('status')->label('Stav')->badge(),
                TextEntry::make('name')->label('Jméno'),
                TextEntry::make('phone')->label('Telefon')->placeholder('—'),
                TextEntry::make('email')->label('E-mail')->placeholder('—'),
                TextEntry::make('event_date')->label('Datum akce')->date('j. n. Y')->placeholder('—'),
                TextEntry::make('event_type')->label('Typ akce')->placeholder('—'),
                TextEntry::make('event_place')->label('Místo akce')->placeholder('—'),
                TextEntry::make('guests')->label('Počet hostů')->placeholder('—'),
                TextEntry::make('reservation_id')
                    ->label('Rezervace')
                    ->formatStateUsing(fn ($state): string => "#{$state}")
                    ->url(fn (Enquiry $record): ?string => $record->reservation_id
                        ? ReservationResource::getUrl('view', ['record' => $record->reservation_id])
                        : null)
                    ->placeholder('—'),
                TextEntry::make('message')->label('Zpráva')->columnSpanFull(),
                TextEntry::make('admin_note')->label('Interní poznámka')->placeholder('—')->columnSpanFull(),
                TextEntry::make('page')->label('Odesláno ze stránky')->placeholder('—')->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Přijato')
                    ->dateTime('j. n. Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Jméno')
                    ->searchable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Telefon')
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('E-mail')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('event_date')
                    ->label('Datum akce')
                    ->date('j. n. Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('event_type')
                    ->label('Typ')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('event_place')
                    ->label('Místo')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('guests')
                    ->label('Hostů')
                    ->numeric()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Stav')
                    ->badge(),
                Tables\Columns\TextColumn::make('message')
                    ->label('Zpráva')
                    ->limit(60),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Stav')
                    ->options(EnquiryStatus::class),
            ])
            ->recordActions([
                \Filament\Actions\ViewAction::make(),
                \Filament\Actions\EditAction::make(),
            ])
            ->toolbarActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEnquiries::route('/'),
            'view' => Pages\ViewEnquiry::route('/{record}'),
            'edit' => Pages\EditEnquiry::route('/{record}/edit'),
        ];
    }
}
