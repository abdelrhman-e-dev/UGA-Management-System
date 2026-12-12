<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ExpenseCategory: string implements HasLabel
{
    case AcademyOps = 'academy_ops';
    case Cafeteria = 'cafeteria';
    case Salaries = 'salaries';
    case Utilities = 'utilities';
    case Private = 'private';
    case Advances = 'advances';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::AcademyOps => 'مصروفات الأكاديمية',
            self::Cafeteria => 'مصروفات الكافتيريا',
            self::Salaries => 'رواتب',
            self::Utilities => 'إيجار ومياه وكهرباء',
            self::Private => 'برايفيت (نصيب المدرب)',
            self::Advances => 'سلف وعهد',
            self::Other => 'أخرى',
        };
    }

    public static function manualOptions(): array
    {
        return collect(self::cases())
            ->reject(fn (self $category) => $category === self::Salaries)
            ->mapWithKeys(fn (self $category) => [$category->value => $category->getLabel()])
            ->all();
    }
}
