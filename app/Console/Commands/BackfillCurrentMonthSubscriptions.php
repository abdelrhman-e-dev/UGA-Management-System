<?php

namespace App\Console\Commands;

use App\Enums\PlayerStatus;
use App\Models\Player;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use Illuminate\Console\Command;

class BackfillCurrentMonthSubscriptions extends Command
{
    protected $signature = 'subscriptions:backfill-current-month
        {--dry-run : Report without writing}';

    protected $description = 'Create missing current-month subscriptions for players assigned to training groups';

    public function handle(SubscriptionService $subscriptions): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $created = 0;
        $skipped = 0;
        $now = now();
        $withoutGroup = Player::query()->whereNull('training_group_id')->count();

        Player::query()
            ->whereNotNull('training_group_id')
            ->where('status', '!=', PlayerStatus::Expired->value)
            ->chunkById(200, function ($players) use ($subscriptions, $dryRun, $now, &$created, &$skipped): void {
                foreach ($players as $player) {
                    $exists = Subscription::query()
                        ->where('player_id', $player->id)
                        ->where('year', $now->year)
                        ->where('month', $now->month)
                        ->exists();

                    if ($exists) {
                        $skipped++;

                        continue;
                    }

                    if ($dryRun) {
                        $created++;

                        continue;
                    }

                    $subscription = $subscriptions->ensureCurrentMonthSubscription($player);

                    if ($subscription?->wasRecentlyCreated) {
                        $created++;
                    } else {
                        $skipped++;
                    }
                }
            });

        $this->line(($dryRun ? 'Would create' : 'Created').": {$created}");
        $this->line("Skipped existing: {$skipped}");
        $this->line("Players without group: {$withoutGroup}");

        return self::SUCCESS;
    }
}
