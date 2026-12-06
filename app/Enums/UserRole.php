<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasLabel
{
    case Admin = 'admin';
    case Accountant = 'accountant';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => 'مدير النظام',
            self::Accountant => 'محاسب',
        };
    }
}
