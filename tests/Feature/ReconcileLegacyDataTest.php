<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Services\LegacyReconciliationService;
use Tests\Support\LegacyImportTestCase;

class ReconcileLegacyDataTest extends LegacyImportTestCase
{
    public function test_reconciliation_passes_after_commit(): void
    {
        $this->writeFixtures();

        $this->artisan('import:legacy', [
            '--directory' => $this->directory,
            '--commit' => true,
        ])->assertExitCode(0);

        $this->artisan('reconcile:legacy', [
            '--directory' => $this->directory,
        ])->assertExitCode(0);
    }

    public function test_known_gaps_are_reported_without_failing(): void
    {
        $this->writeFixtures();

        $this->artisan('import:legacy', [
            '--directory' => $this->directory,
            '--commit' => true,
        ])->assertExitCode(0);

        $report = app(LegacyReconciliationService::class)->reconcile($this->directory);

        $this->assertSame(0, $report['summary']['mismatch']);
        $this->assertSame(1, $report['summary']['known']);
        $this->assertSame(9, $report['summary']['not_imported']);

        $this->assertSame('known', $this->check($report, 'Net cash including private')['status']);
        $this->assertSame('not_imported', $this->check($report, 'Subscription cash')['status']);
        $this->assertSame('not_imported', $this->check($report, 'Daily subscription cash')['status']);
        $this->assertSame('not_imported', $this->check($report, 'Opening balance')['status']);
        $this->assertSame('not_imported', $this->check($report, 'Arrears')['status']);
        $this->assertSame('not_imported', $this->check($report, 'Inventory group net paid')['status']);
        $this->assertSame('not_imported', $this->check($report, 'Inventory player count')['status']);
        $this->assertSame('not_imported', $this->check($report, 'Owner drawings')['status']);
        $this->assertSame('not_imported', $this->check($report, 'InstaPay / Vodafone')['status']);
        $this->assertSame('not_imported', $this->check($report, 'Settings-only teams')['status']);
    }

    public function test_unexpected_mismatch_fails_reconciliation(): void
    {
        $this->writeFixtures();

        $this->artisan('import:legacy', [
            '--directory' => $this->directory,
            '--commit' => true,
        ])->assertExitCode(0);

        Expense::query()
            ->where('description', 'Legacy inventory import: cafeteria expenses')
            ->update(['amount' => 999]);

        $this->artisan('reconcile:legacy', [
            '--directory' => $this->directory,
        ])->assertExitCode(1);
    }

    public function test_empty_database_fails_reconciliation(): void
    {
        $this->writeFixtures();

        $this->artisan('reconcile:legacy', [
            '--directory' => $this->directory,
        ])->assertExitCode(1);
    }

    public function test_missing_source_file_fails_reconciliation(): void
    {
        $this->writeFixtures();
        unlink($this->directory.'/inventory_summary_2026_07.csv');

        $this->artisan('reconcile:legacy', [
            '--directory' => $this->directory,
        ])->assertExitCode(1);
    }

    private function check(array $report, string $label): array
    {
        return collect($report['checks'])->firstWhere('label', $label);
    }
}
