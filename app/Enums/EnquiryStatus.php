<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Where an enquiry ("poptávka") from the website stands. */
enum EnquiryStatus: string implements HasLabel, HasColor
{
    case New = 'new';
    case Handled = 'handled';
    case Rejected = 'rejected';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'Nová',
            self::Handled => 'Vyřízená',
            self::Rejected => 'Zamítnutá',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'warning',
            self::Handled => 'success',
            self::Rejected => 'gray',
        };
    }
}
