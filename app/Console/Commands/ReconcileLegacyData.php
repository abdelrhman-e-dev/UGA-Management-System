<?php

namespace App\Console\Commands;

use App\Services\LegacyReconciliationService;
use Illuminate\Console\Command;
use Throwable;

class ReconcileLegacyData extends Command
{
    protected $signature = 'reconcile:legacy
        {--directory= : Directory containing cleaned CSV files (default: database/imports/cleaned)}';

    protected $description = 'Reconcile imported legacy data with the cleaned source totals';

    public function handle(LegacyReconciliationService $reconciler): int
    {
        $directory = $this->option('directory') ?: database_path('imports/cleaned');

        try {
            $report = $reconciler->reconcile($directory);
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->line('Legacy reconciliation');
        $this->line('Directory: '.$report['directory']);
        $this->newLine();

        foreach (collect($report['checks'])->groupBy('section') as $section => $checks) {
            $this->line($section);
            $this->table(
                ['Check', 'Source', 'Imported', 'Difference', 'Status'],
                $checks->map(fn (array $check) => [
                    $check['label'],
                    $this->format($check['source']),
                    $this->format($check['actual']),
                    $this->format($check['difference']),
                    strtoupper(str_replace('_', ' ', $check['status'])),
                ])->values()->all(),
            );
        }

        $notes = collect($report['checks'])
            ->filter(fn (array $check) => $check['status'] !== 'ok' && $check['note'] !== '');

        if ($notes->isNotEmpty()) {
            $this->line('Notes:');

            foreach ($notes as $check) {
                $this->line('  - '.$check['label'].': '.$check['note']);
            }

            $this->newLine();
        }

        $summary = $report['summary'];

        $this->line(
            'OK: '.$summary['ok']
            .' | Known: '.$summary['known']
            .' | Not imported: '.$summary['not_imported']
            .' | Mismatch: '.$summary['mismatch']
        );

        if ($report['has_mismatches']) {
            $this->error('Reconciliation found unexpected mismatches.');

            return self::FAILURE;
        }

        $this->info('Reconciliation passed. Known gaps match the documented import boundaries.');

        return self::SUCCESS;
    }

    private function format(?float $value): string
    {
        return $value === null ? '-' : number_format($value, 2);
    }
}
