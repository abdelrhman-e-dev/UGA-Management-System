<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasLabel
{
    case Cash = 'cash';
    case InstaPay = 'instapay';

    public function getLabel(): string
    {
        return match ($this) {
            self::Cash => 'كاش',
            self::InstaPay => 'إنستاباي',
        };
    }
}
