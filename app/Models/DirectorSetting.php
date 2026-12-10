<?php

namespace App\Models;

use App\Enums\DirectorWidget;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['access_password', 'visible_widgets'])]
#[Hidden(['access_password'])]
class DirectorSetting extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'visible_widgets' => 'array',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'visible_widgets' => array_keys(DirectorWidget::options()),
        ]);
    }

    public function visibleWidgetList(): array
    {
        $widgets = collect($this->visible_widgets ?? [])
            ->filter(fn ($widget) => is_string($widget) && DirectorWidget::tryFrom($widget) !== null)
            ->values()
            ->all();

        return $widgets === [] ? array_keys(DirectorWidget::options()) : $widgets;
    }
}
