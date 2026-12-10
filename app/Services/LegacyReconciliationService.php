<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\JobGrade;
use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Models\Revenue;
use App\Models\Staff;
use App\Models\Team;
use App\Models\TrainingGroup;
use RuntimeException;

class LegacyReconciliationService
{
    private const TOLERANCE = 0.01;

    public function reconcile(string $directory): array
    {
        $directory = rtrim($directory, '/\\');

        if (! is_dir($directory)) {
            throw new RuntimeException("Reconciliation directory not found: {$directory}");
        }

        $inventorySummary = $this->readCsv($this->requiredPath($directory, 'inventory_summary_2026_07.csv'));
        $inventoryDaily = $this->readCsv($this->requiredPath($directory, 'inventory_daily_2026_07.csv'));
        $inventoryGroups = $this->readCsv($this->requiredPath($directory, 'inventory_groups_2026_07.csv'));
        $teams = $this->readCsv($this->requiredPath($directory, 'teams_2026.csv'));
        $staff = $this->readCsv($this->requiredPath($directory, 'staff_roster_2026.csv'));
        $jobGrades = $this->readCsv($this->requiredPath($directory, 'job_grades_2026.csv'));
        $payrollTotals = $this->readCsv($this->requiredPath($directory, 'payroll_totals_2026.csv'));
        $payrollItems = $this->readCsv($this->requiredPath($directory, 'payroll_items_2026.csv'));
        $ownerDrawings = $this->readCsvIfExists($directory.'/owner_drawings_2026.csv');

        $metrics = collect($inventorySummary)->keyBy(fn (array $row) => $this->text($row['metric'] ?? null));
        $daily = $this->inventoryDailyTotals($inventoryDaily);
        $checks = [];

        $this->inventoryChecks($checks, $metrics, $daily);
        $this->payrollChecks($checks, $payrollTotals, $payrollItems);
        $this->referenceChecks($checks, $teams, $staff, $jobGrades, $inventoryGroups);
        $this->skippedChecks($checks, $metrics, $daily, $teams, $ownerDrawings);

        $summary = [
            'ok' => 0,
            'known' => 0,
            'not_imported' => 0,
            'mismatch' => 0,
        ];

        foreach ($checks as $check) {
            $summary[$check['status']]++;
        }

        return [
            'directory' => $directory,
            'checks' => $checks,
            'summary' => $summary,
            'has_mismatches' => $summary['mismatch'] > 0,
        ];
    }

    private function inventoryChecks(array &$checks, $metrics, array $daily): void
    {
        $actualExpenses = $this->importedExpenseTotal();
        $actualRevenue = $this->importedRevenueTotal();
        $actualPrivate = $this->importedRevenueTotal('private');
        $actualCafeteriaRevenue = $this->importedRevenueTotal('cafeteria');
        $actualCafeteriaExpenses = $this->importedExpenseTotal('Legacy inventory import: cafeteria expenses')
            + $this->importedExpenseTotal('Legacy inventory import: opening balance cafeteria expenses');
        $actualAcademyExpenses = $this->importedExpenseTotal('Legacy inventory import: academy operations')
            + $this->importedExpenseTotal('Legacy inventory import: electricity')
            + $this->importedExpenseTotal('Legacy inventory import: rent and water')
            + $this->importedExpenseTotal('Legacy inventory import: opening balance academy operations')
            + $this->importedExpenseTotal('Legacy inventory import: opening balance electricity')
            + $this->importedExpenseTotal('Legacy inventory import: opening balance rent and water');
        $actualPrivateCaptains = $this->importedExpenseTotal('Legacy inventory import: private captains')
            + $this->importedExpenseTotal('Legacy inventory import: opening balance private captains');
        $actualStaffAdvances = $this->importedExpenseTotal('Legacy inventory import: staff advances')
            + $this->importedExpenseTotal('Legacy inventory import: opening balance staff advances');
        $actualReceiptReversal = $this->importedExpenseTotal('Legacy inventory import: receipt reversal')
            + $this->importedExpenseTotal('Legacy inventory import: opening balance receipt reversal');
        $actualNet = round($actualRevenue - $actualExpenses, 2);

        $privateIncome = $this->metric($metrics, 'private_income');
        $cafeteriaRevenue = $this->metric($metrics, 'cafeteria_revenue');
        $cafeteriaExpenses = $this->metric($metrics, 'cafeteria_expenses');
        $academyExpenses = $this->metric($metrics, 'academy_expenses');
        $receiptReversal = $this->metric($metrics, 'receipt_reversal');
        $totalExpenses = $this->metric($metrics, 'total_expenses');
        $netIncludingPrivate = $this->metric($metrics, 'net_including_private');

        $this->addCheck($checks, 'Inventory', 'Private income', $privateIncome, $actualPrivate);
        $this->addCheck($checks, 'Inventory', 'Cafeteria revenue', $cafeteriaRevenue, $actualCafeteriaRevenue);
        $this->addCheck(
            $checks,
            'Inventory',
            'Non-subscription revenue',
            $this->sum($privateIncome, $cafeteriaRevenue),
            $actualRevenue,
            'Private income plus cafeteria revenue.',
        );
        $this->addCheck($checks, 'Inventory', 'Cafeteria expenses', $cafeteriaExpenses, $actualCafeteriaExpenses);
        $this->addCheck(
            $checks,
            'Inventory',
            'Academy expenses',
            $academyExpenses,
            $actualAcademyExpenses,
            'Academy operations + electricity + rent/water.',
        );
        $this->addCheck($checks, 'Inventory', 'Private captains', $daily['private_captains'], $actualPrivateCaptains);
        $this->addCheck(
            $checks,
            'Inventory',
            'Staff advances',
            $daily['staff_advances'],
            $actualStaffAdvances,
            'Imported as an advances expense; review before approving payroll to avoid double counting.',
        );
        $this->addCheck($checks, 'Inventory', 'Receipt reversal', $receiptReversal, $actualReceiptReversal);
        $this->addCheck($checks, 'Inventory', 'Total expenses', $totalExpenses, $actualExpenses);

        $subscriptionCash = $this->metric($metrics, 'subscription_income');
        $difference = $this->difference($netIncludingPrivate, $actualNet);
        $status = $subscriptionCash !== null && $difference !== null && $this->matches($difference, $subscriptionCash)
            ? 'known'
            : $this->status($netIncludingPrivate, $actualNet, $difference);

        $this->addCheck(
            $checks,
            'Inventory',
            'Net cash including private',
            $netIncludingPrivate,
            $actualNet,
            $status === 'known'
                ? 'The difference equals subscription cash that was not imported.'
                : 'Unexpected difference in net cash.',
            $status,
        );
    }

    private function payrollChecks(array &$checks, array $payrollTotals, array $payrollItems): void
    {
        $sourceMonths = collect($payrollTotals)->filter(
            fn (array $row) => (int) $this->number($row['year'] ?? null) > 0
                && (int) $this->number($row['month'] ?? null) >= 1
                && (int) $this->number($row['month'] ?? null) <= 12,
        );

        $sourceMonthKeys = $sourceMonths
            ->map(fn (array $row) => $this->monthKey(
                (int) $this->number($row['year'] ?? null),
                (int) $this->number($row['month'] ?? null),
            ))
            ->all();

        $actualPayrolls = Payroll::query()
            ->get(['year', 'month'])
            ->filter(fn (Payroll $payroll) => in_array($this->monthKey($payroll->year, $payroll->month), $sourceMonthKeys, true))
            ->count();

        $actualItems = 0;
        $checkedKeys = [];

        foreach ($sourceMonths as $row) {
            $year = (int) $this->number($row['year'] ?? null);
            $month = (int) $this->number($row['month'] ?? null);
            $key = $this->monthKey($year, $month);
            $checkedKeys[$key] = true;

            $actual = $this->payrollTotals($year, $month);
            $actualItems += $actual['items_count'];

            $sourceBase = $this->number($row['source_base_total'] ?? null);
            $sourceAdditions = $this->number($row['source_additions_total'] ?? null);
            $sourceDeductions = $this->number($row['source_deductions_total'] ?? null);
            $sourceNet = $this->number($row['source_net_total'] ?? null);
            $cleanedBase = $this->number($row['cleaned_base_total'] ?? $sourceBase);
            $knownBaseDifference = round($sourceBase - $cleanedBase, 2);

            $baseStatus = $this->status($sourceBase, $actual['base'], $this->difference($sourceBase, $actual['base']));

            if ($baseStatus === 'mismatch'
                && $this->matches($this->difference($sourceBase, $actual['base']) ?? 0.0, $knownBaseDifference)
                && $this->matches($actual['base'], $cleanedBase)) {
                $baseStatus = 'known';
            }

            $baseNote = $baseStatus === 'known'
                ? 'Source base total differs from the cleaned total; imported base matches cleaned.'
                : '';

            $this->addCheck($checks, 'Payroll', "{$key} base", $sourceBase, $actual['base'], $baseNote, $baseStatus);
            $this->addCheck($checks, 'Payroll', "{$key} additions", $sourceAdditions, $actual['additions']);
            $this->addCheck($checks, 'Payroll', "{$key} deductions", $sourceDeductions, $actual['deductions']);
            $this->addCheck($checks, 'Payroll', "{$key} net", $sourceNet, $actual['net']);
        }

        $sourceItemCount = collect($payrollItems)->filter(
            fn (array $row) => isset($checkedKeys[$this->monthKey(
                (int) $this->number($row['year'] ?? null),
                (int) $this->number($row['month'] ?? null),
            )]),
        )->count();

        $this->addCheck($checks, 'Payroll', 'Payroll months', (float) $sourceMonths->count(), (float) $actualPayrolls);
        $this->addCheck($checks, 'Payroll', 'Payroll items', (float) $sourceItemCount, (float) $actualItems);
    }

    private function referenceChecks(array &$checks, array $teams, array $staff, array $jobGrades, array $inventoryGroups): void
    {
        $teamNames = [];

        foreach ($teams as $row) {
            if ($this->text($row['source'] ?? null) === 'settings') {
                continue;
            }

            $teamNames[] = $this->text($row['team_name'] ?? null);
        }

        foreach ($staff as $row) {
            $teamNames[] = $this->text($row['team'] ?? null);
        }

        foreach ($inventoryGroups as $row) {
            $teamNames[] = $this->text($row['suggested_team'] ?? null);
        }

        $teamNames = array_values(array_unique(array_filter($teamNames)));
        $staffNames = array_values(array_unique(array_filter(array_map(
            fn (array $row) => $this->text($row['canonical_name'] ?? null),
            $staff,
        ))));
        $gradeTitles = array_values(array_unique(array_filter(array_map(
            fn (array $row) => $this->text($row['title'] ?? null),
            $jobGrades,
        ))));

        $validGroups = collect($inventoryGroups)->filter(
            fn (array $row) => $this->text($row['group_name'] ?? null) !== '',
        );

        $actualTeams = Team::query()->whereIn('name', $teamNames)->count();
        $actualStaff = Staff::query()->whereIn('name', $staffNames)->count();
        $actualGrades = JobGrade::query()->whereIn('title', $gradeTitles)->count();
        $actualGroups = $this->existingTrainingGroupCount($validGroups->all());

        $this->addCheck($checks, 'Reference data', 'Teams', (float) count($teamNames), (float) $actualTeams);
        $this->addCheck($checks, 'Reference data', 'Staff', (float) count($staffNames), (float) $actualStaff);
        $this->addCheck($checks, 'Reference data', 'Job grades', (float) count($gradeTitles), (float) $actualGrades);
        $this->addCheck(
            $checks,
            'Reference data',
            'Training groups',
            (float) $validGroups->count(),
            (float) $actualGroups,
            'Schedule days and start/end times were not imported.',
        );
    }

    private function skippedChecks(array &$checks, $metrics, array $daily, array $teams, array $ownerDrawings): void
    {
        $subscriptionCash = $this->metric($metrics, 'subscription_income');
        $groupNetPaid = $this->metric($metrics, 'group_net_paid_total');
        $playerCount = $this->metric($metrics, 'player_count');
        $settingsOnlyTeams = collect($teams)->filter(
            fn (array $row) => $this->text($row['source'] ?? null) === 'settings',
        )->count();
        $ownerRows = collect($ownerDrawings)->filter(
            fn (array $row) => $this->number($row['total'] ?? null) > 0,
        );
        $ownerTotal = round((float) $ownerRows->sum(fn (array $row) => $this->number($row['total'] ?? null)), 2);

        $this->addCheck(
            $checks,
            'Skipped source data',
            'Subscription cash',
            $subscriptionCash,
            0.0,
            'Player-level subscriptions were not imported; daily subscription cash, opening balance and arrears are reported separately.',
            'not_imported',
        );
        $this->addCheck(
            $checks,
            'Skipped source data',
            'Daily subscription cash',
            $daily['subscription_cash'],
            0.0,
            'Included in subscription cash; no player-level rows exist to import.',
            'not_imported',
        );
        $this->addCheck(
            $checks,
            'Skipped source data',
            'Opening balance',
            $daily['opening_balance'],
            0.0,
            'Opening-balance subscription cash was not imported; expenses and revenue from the opening-balance row were imported.',
            'not_imported',
        );
        $this->addCheck(
            $checks,
            'Skipped source data',
            'Arrears',
            $daily['arrears'],
            0.0,
            'July arrears collection remains part of the unimported subscription total.',
            'not_imported',
        );
        $this->addCheck(
            $checks,
            'Skipped source data',
            'Inventory group net paid',
            $groupNetPaid,
            null,
            'Group-level total only; player-level subscription rows were not imported.',
            'not_imported',
        );
        $this->addCheck(
            $checks,
            'Skipped source data',
            'Inventory player count',
            $playerCount,
            null,
            'Group-level total only; player records were not imported.',
            'not_imported',
        );
        $this->addCheck(
            $checks,
            'Skipped source data',
            'Owner drawings',
            $ownerTotal,
            0.0,
            $ownerRows->count().' rows intentionally not imported.',
            'not_imported',
        );
        $this->addCheck(
            $checks,
            'Skipped source data',
            'InstaPay / Vodafone',
            $daily['instapay_vodafone'],
            0.0,
            'Payment channel memo only; not income.',
            'not_imported',
        );
        $this->addCheck(
            $checks,
            'Skipped source data',
            'Settings-only teams',
            (float) $settingsOnlyTeams,
            0.0,
            'Skipped to keep settings-only teams out of operations.',
            'not_imported',
        );
    }

    private function addCheck(
        array &$checks,
        string $section,
        string $label,
        ?float $source,
        ?float $actual,
        string $note = '',
        ?string $status = null,
    ): void {
        $difference = $this->difference($source, $actual);

        $checks[] = [
            'section' => $section,
            'label' => $label,
            'source' => $source,
            'actual' => $actual,
            'difference' => $difference,
            'status' => $status ?? $this->status($source, $actual, $difference),
            'note' => $note,
        ];
    }

    private function status(?float $source, ?float $actual, ?float $difference): string
    {
        if ($source === null || $actual === null) {
            return 'mismatch';
        }

        return $this->matches($difference ?? 0.0, 0.0) ? 'ok' : 'mismatch';
    }

    private function difference(?float $source, ?float $actual): ?float
    {
        if ($source === null || $actual === null) {
            return null;
        }

        return round($source - $actual, 2);
    }

    private function matches(float $left, float $right): bool
    {
        return abs($left - $right) <= self::TOLERANCE;
    }

    private function metric($metrics, string $metric): ?float
    {
        $row = $metrics->get($metric);

        if ($row === null) {
            return null;
        }

        foreach (['bottom_total_value', 'cleaned_value', 'top_summary_value'] as $column) {
            $value = $this->text($row[$column] ?? null);

            if ($value !== '') {
                return $this->number($value);
            }
        }

        return null;
    }

    private function inventoryDailyTotals(array $rows): array
    {
        $totals = [
            'subscription_cash' => 0.0,
            'opening_balance' => 0.0,
            'arrears' => 0.0,
            'private_captains' => 0.0,
            'staff_advances' => 0.0,
            'instapay_vodafone' => 0.0,
        ];

        foreach ($rows as $row) {
            $type = $this->text($row['entry_type'] ?? null);
            $subscriptions = $this->number($row['daily_subscriptions'] ?? null);

            if ($type === 'opening_balance') {
                $totals['opening_balance'] += $subscriptions;
            } elseif ($type === 'arrears') {
                $totals['arrears'] += $subscriptions;
            } elseif ($type === 'daily') {
                $totals['subscription_cash'] += $subscriptions;
            } else {
                continue;
            }

            $totals['private_captains'] += $this->number($row['private_captains'] ?? null);
            $totals['staff_advances'] += $this->number($row['staff_advances'] ?? null);
            $totals['instapay_vodafone'] += $this->number($row['instapay_vodafone'] ?? null);
        }

        return array_map(fn (float $value) => round($value, 2), $totals);
    }

    private function payrollTotals(int $year, int $month): array
    {
        $row = PayrollItem::query()
            ->join('payrolls', 'payrolls.id', '=', 'payroll_items.payroll_id')
            ->where('payrolls.year', $year)
            ->where('payrolls.month', $month)
            ->selectRaw('COUNT(*) as items_count')
            ->selectRaw('COALESCE(SUM(payroll_items.base_salary), 0) as base')
            ->selectRaw('COALESCE(SUM(payroll_items.bonus + payroll_items.other_additions), 0) as additions')
            ->selectRaw('COALESCE(SUM(payroll_items.advances + payroll_items.cafeteria_deduction + payroll_items.absence_deduction + payroll_items.other_deductions), 0) as deductions')
            ->selectRaw('COALESCE(SUM(payroll_items.net_salary), 0) as net')
            ->first();

        return [
            'items_count' => (int) ($row->items_count ?? 0),
            'base' => round((float) ($row->base ?? 0), 2),
            'additions' => round((float) ($row->additions ?? 0), 2),
            'deductions' => round((float) ($row->deductions ?? 0), 2),
            'net' => round((float) ($row->net ?? 0), 2),
        ];
    }

    private function importedRevenueTotal(?string $type = null): float
    {
        $query = Revenue::query()->where('notes', 'like', 'Legacy inventory import:%');

        if ($type !== null) {
            $query->where('type', $type);
        }

        return round((float) $query->sum('amount'), 2);
    }

    private function importedExpenseTotal(?string $description = null): float
    {
        $query = Expense::query()->where('description', 'like', 'Legacy inventory import:%');

        if ($description !== null) {
            $query->where('description', $description);
        }

        return round((float) $query->sum('amount'), 2);
    }

    private function existingTrainingGroupCount(array $rows): int
    {
        $teamIds = Team::query()->pluck('id', 'name');
        $teamIdByName = [];

        foreach ($teamIds as $name => $id) {
            $teamIdByName[$name] = (int) $id;
        }

        $existing = TrainingGroup::query()
            ->get(['team_id', 'name'])
            ->keyBy(fn (TrainingGroup $group) => $group->team_id.'|'.$group->name);

        $count = 0;

        foreach ($rows as $row) {
            $name = $this->text($row['group_name'] ?? null);
            $teamId = $teamIdByName[$this->text($row['suggested_team'] ?? null)] ?? null;

            if ($name !== '' && $teamId !== null && $existing->has($teamId.'|'.$name)) {
                $count++;
            }
        }

        return $count;
    }

    private function sum(?float ...$values): ?float
    {
        if (in_array(null, $values, true)) {
            return null;
        }

        return round(array_sum($values), 2);
    }

    private function monthKey(int $year, int $month): string
    {
        return $year.'-'.str_pad((string) $month, 2, '0', STR_PAD_LEFT);
    }

    private function requiredPath(string $directory, string $file): string
    {
        $path = $directory.'/'.$file;

        if (! is_file($path)) {
            throw new RuntimeException("Required reconciliation file not found: {$path}");
        }

        return $path;
    }

    private function readCsvIfExists(string $path): array
    {
        return is_file($path) ? $this->readCsv($path) : [];
    }

    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException("Unable to open reconciliation file: {$path}");
        }

        $headers = fgetcsv($handle, null, ',', '"', '');

        if ($headers === false) {
            fclose($handle);

            return [];
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
        $headers = array_map(fn ($header) => trim((string) $header), $headers);
        $rows = [];

        while (($values = fgetcsv($handle, null, ',', '"', '')) !== false) {
            if ($values === [null] || $values === []) {
                continue;
            }

            if (count($values) < count($headers)) {
                $values = array_pad($values, count($headers), null);
            }

            $row = [];

            foreach ($headers as $index => $header) {
                $row[$header] = $values[$index] ?? null;
            }

            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    private function text(mixed $value): string
    {
        return trim((string) ($value ?? ''));
    }

    private function number(mixed $value): float
    {
        $value = str_replace([',', ' '], '', $this->text($value));

        return is_numeric($value) ? (float) $value : 0.0;
    }
}
