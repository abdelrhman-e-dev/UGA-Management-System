<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum RevenueType: string implements HasLabel
{
    case Private = 'private';
    case Cafeteria = 'cafeteria';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Private => 'حصص فردية (برايفيت)',
            self::Cafeteria => 'الكافتيريا',
            self::Other => 'أخرى',
        };
    }
}
