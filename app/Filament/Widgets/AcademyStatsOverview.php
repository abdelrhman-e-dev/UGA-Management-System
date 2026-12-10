<?php

namespace App\Filament\Widgets;

use App\Enums\PlayerStatus;
use App\Models\Player;
use App\Models\Staff;
use App\Models\Subscription;
use App\Support\Months;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AcademyStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $year = now()->year;
        $month = now()->month;

        $subscriptions = Subscription::query()
            ->where('year', $year)
            ->where('month', $month);

        $subscriptionCount = (clone $subscriptions)->count();
        $required = (float) (clone $subscriptions)->sum('required_amount');
        $collected = (float) (clone $subscriptions)->sum('paid_amount');
        $arrears = (float) (clone $subscriptions)->sum('arrears_amount');

        $totalPlayers = Player::count();
        $activePlayers = Player::query()
            ->where('status', PlayerStatus::Active->value)
            ->count();

        $totalStaff = Staff::count();
        $activeStaff = Staff::query()
            ->where('is_active', true)
            ->count();

        return [
            Stat::make('اللاعبون النشطون', (string) $activePlayers)
                ->description('من إجمالي '.$totalPlayers.' لاعب')
                ->descriptionIcon('heroicon-m-users')
                ->color('success'),
            Stat::make('اشتراكات '.Months::options()[$month], (string) $subscriptionCount)
                ->description('متوقع '.$this->money($required))
                ->descriptionIcon('heroicon-m-credit-card')
                ->color('info'),
            Stat::make('متأخرات الشهر', $this->money($arrears))
                ->description('محصّل '.$this->money($collected).' من '.$this->money($required))
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($arrears > 0 ? 'danger' : 'success'),
            Stat::make('الموظفون النشطون', (string) $activeStaff)
                ->description('من إجمالي '.$totalStaff.' موظف')
                ->descriptionIcon('heroicon-m-briefcase')
                ->color('gray'),
        ];
    }

    private function money(float|int|string|null $value): string
    {
        return number_format((float) ($value ?? 0), 2).' ج.م';
    }
}
