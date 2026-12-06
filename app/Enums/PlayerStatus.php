<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PlayerStatus: string implements HasLabel
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Expired = 'expired';

    public function getLabel(): string
    {
        return match ($this) {
            self::Active => 'نشط',
            self::Suspended => 'موقوف',
            self::Expired => 'منتهي الاشتراك',
        };
    }
}
