<?php

namespace App\Console\Commands;

use App\Services\LegacyImportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ImportLegacyData extends Command
{
    protected $signature = 'import:legacy
        {--directory= : Directory containing cleaned CSV files (default: database/imports/cleaned)}
        {--dry-run : Validate and report without writing (default behaviour)}
        {--commit : Persist the imported data}';

    protected $description = 'Import the cleaned legacy inventory and payroll spreadsheets';

    public function handle(LegacyImportService $importer): int
    {
        if ($this->option('dry-run') && $this->option('commit')) {
            $this->error('Use either --dry-run or --commit, not both.');

            return self::FAILURE;
        }

        $directory = $this->option('directory') ?: database_path('imports/cleaned');
        $dryRun = ! $this->option('commit');

        DB::beginTransaction();

        try {
            $report = $importer->import($directory);

            if ($dryRun || $report['errors'] !== []) {
                DB::rollBack();
            } else {
                DB::commit();
            }
        } catch (Throwable $exception) {
            DB::rollBack();
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->line($dryRun ? 'Legacy import dry run' : 'Legacy import committed');
        $this->newLine();

        $this->table(
            ['Entity', 'Created', 'Updated', 'Skipped'],
            collect($report['counts'])
                ->map(fn (array $counts, string $entity) => [
                    $entity,
                    $counts['created'],
                    $counts['updated'],
                    $counts['skipped'],
                ])
                ->values()
                ->all(),
        );

        $this->line('Skipped source data:');
        $this->line('  Owner drawings: '.$report['skipped']['owner_drawings_rows'].' rows / '.number_format($report['skipped']['owner_drawings_total'], 2));
        $this->line('  Inventory group aggregates: '.$report['skipped']['inventory_group_rows'].' rows / '.$report['skipped']['inventory_player_count'].' players');
        $this->line('  Inventory subscription cash: '.$report['skipped']['inventory_subscription_rows'].' days / '.number_format($report['skipped']['inventory_subscription_total'], 2));
        $this->line('  Opening balance rows (expenses/revenue imported, cash skipped): '.$report['skipped']['inventory_opening_balance_rows']);
        $this->line('  Arrears rows: '.$report['skipped']['inventory_arrears_rows']);
        $this->line('  Settings-only teams: '.$report['skipped']['settings_only_teams']);

        if ($report['warnings'] !== []) {
            $this->newLine();
            $this->warn('Warnings:');

            foreach (array_unique($report['warnings']) as $warning) {
                $this->line('  - '.$warning);
            }
        }

        if ($report['errors'] !== []) {
            $this->newLine();
            $this->error('Errors:');

            foreach (array_unique($report['errors']) as $error) {
                $this->line('  - '.$error);
            }
        }

        if ($dryRun) {
            $this->newLine();
            $this->info('Dry run complete. No database changes were written.');
        } elseif ($report['errors'] !== []) {
            $this->newLine();
            $this->info('No database changes were committed because the import has errors.');
        }

        return $report['errors'] === [] ? self::SUCCESS : self::FAILURE;
    }
}
