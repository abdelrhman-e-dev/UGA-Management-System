<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ExpenseCategory: string implements HasLabel
{
    case AcademyOps = 'academy_ops';
    case Cafeteria = 'cafeteria';
    case Advances = 'advances';
    case Salaries = 'salaries';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::AcademyOps => 'تشغيل الأكاديمية',
            self::Cafeteria => 'الكافتيريا',
            self::Advances => 'سلف وعهد',
            self::Salaries => 'رواتب',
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
