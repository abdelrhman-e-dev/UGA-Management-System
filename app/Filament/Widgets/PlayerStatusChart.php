<?php

namespace App\Filament\Widgets;

use App\Enums\PlayerStatus;
use App\Models\Player;
use Filament\Widgets\ChartWidget;

class PlayerStatusChart extends ChartWidget
{
    protected static ?int $sort = 5;

    protected static bool $isLazy = false;

    protected static ?string $heading = 'توزيع حالات اللاعبين';

    protected static ?string $description = 'عدد اللاعبين حسب الحالة';

    protected static ?string $maxHeight = '180px';

    protected int|string|array $columnSpan = 1;

    protected function getData(): array
    {
        $players = Player::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $labels = [];
        $data = [];
        $colors = [];

        foreach (PlayerStatus::cases() as $status) {
            $total = (int) ($players[$status->value] ?? 0);

            if ($total <= 0) {
                continue;
            }

            $labels[] = $status->getLabel();
            $data[] = $total;
            $colors[] = match ($status) {
                PlayerStatus::Active => '#10b981',
                PlayerStatus::Suspended => '#f59e0b',
                PlayerStatus::Expired => '#6b7280',
            };
        }

        if ($data === []) {
            $labels = ['لا يوجد لاعبون'];
            $data = [1];
            $colors = ['#e5e7eb'];
        }

        return [
            'datasets' => [
                [
                    'data' => $data,
                    'backgroundColor' => $colors,
                    'borderWidth' => 0,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'pie';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                ],
            ],
        ];
    }
}
