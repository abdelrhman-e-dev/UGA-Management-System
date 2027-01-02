<?php

namespace App\Console\Commands;

use App\Enums\PlayerStatus;
use App\Models\Player;
use App\Services\SubscriptionService;
use Illuminate\Console\Command;

class BackfillCurrentMonthSubscriptions extends Command
{
    protected $signature = 'subscriptions:backfill-current-month
        {--dry-run : Report without writing}';

    protected $description = 'Create missing current-month subscriptions for active players assigned to training groups';

    public function handle(SubscriptionService $subscriptions): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $now = now();

        $created = $subscriptions->ensureCurrentMonthSubscriptions(dryRun: $dryRun);
        $skipped = Player::query()
            ->where('status', PlayerStatus::Active->value)
            ->whereNotNull('training_group_id')
            ->whereHas('subscriptions', fn ($query) => $query
                ->where('year', $now->year)
                ->where('month', $now->month))
            ->count();
        $withoutGroup = Player::query()
            ->where('status', PlayerStatus::Active->value)
            ->whereNull('training_group_id')
            ->count();

        $this->line(($dryRun ? 'Would create' : 'Created').": {$created}");
        $this->line("Skipped existing: {$skipped}");
        $this->line("Players without group: {$withoutGroup}");

        return self::SUCCESS;
    }
}
