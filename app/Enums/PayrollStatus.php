<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PayrollStatus: string implements HasLabel
{
    case Draft = 'draft';
    case Approved = 'approved';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'مسودة',
            self::Approved => 'معتمد',
        };
    }
}
