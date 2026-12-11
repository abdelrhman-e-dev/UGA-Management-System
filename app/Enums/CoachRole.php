<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CoachRole: string implements HasLabel
{
    case Trainer = 'trainer';
    case Assistant = 'assistant';

    public function getLabel(): string
    {
        return match ($this) {
            self::Trainer => 'مدرب',
            self::Assistant => 'مساعد',
        };
    }

    public static function fromJobGradeTitle(string $title): ?self
    {
        return match (true) {
            str_contains($title, 'مساعد') => self::Assistant,
            str_contains($title, 'مدرب') => self::Trainer,
            default => null,
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $role): array => [$role->value => $role->getLabel()])
            ->all();
    }
}
