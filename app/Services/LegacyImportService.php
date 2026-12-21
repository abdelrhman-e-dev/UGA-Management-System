<?php

namespace App\Services;

use App\Enums\CoachRole;
use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Enums\PayrollStatus;
use App\Enums\RevenueType;
use App\Models\Expense;
use App\Models\JobGrade;
use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Models\Revenue;
use App\Models\Staff;
use App\Models\Team;
use App\Models\TrainingGroup;
use Illuminate\Support\Carbon;
use RuntimeException;

class LegacyImportService
{
    private array $teamCache = [];

    private array $staffCache = [];

    private array $payrollCache = [];

    public function __construct(private PayrollService $payrollService) {}

    public function import(string $directory): array
    {
        $directory = rtrim($directory, '/\\');

        if (! is_dir($directory)) {
            throw new RuntimeException("Import directory not found: {$directory}");
        }

        $this->teamCache = [];
        $this->staffCache = [];
        $this->payrollCache = [];

        $report = [
            'counts' => [
                'teams' => $this->emptyCounts(),
                'job_grades' => $this->emptyCounts(),
                'staff' => $this->emptyCounts(),
                'training_groups' => $this->emptyCounts(),
                'payrolls' => $this->emptyCounts(),
                'payroll_items' => $this->emptyCounts(),
                'revenues' => $this->emptyCounts(),
                'expenses' => $this->emptyCounts(),
            ],
            'skipped' => [
                'settings_only_teams' => 0,
                'owner_drawings_rows' => 0,
                'owner_drawings_total' => 0.0,
                'inventory_group_rows' => 0,
                'inventory_player_count' => 0,
                'inventory_subscription_rows' => 0,
                'inventory_subscription_total' => 0.0,
                'inventory_opening_balance_rows' => 0,
                'inventory_arrears_rows' => 0,
                'inventory_instapay_vodafone_total' => 0.0,
            ],
            'warnings' => [],
            'errors' => [],
        ];

        $paths = $this->requiredPaths($directory);

        $this->importTeams($this->readCsv($paths['teams']), $report);
        $this->importJobGrades($this->readCsv($paths['job_grades']), $report);
        $this->importStaff($this->readCsv($paths['staff']), $report);
        $this->importTrainingGroups($this->readCsv($paths['inventory_groups']), $report);
        $this->importPayrollItems($this->readCsv($paths['payroll_items']), $report);
        $this->importInventoryDaily($this->readCsv($paths['inventory_daily']), $report);
        $this->reportOwnerDrawings($directory, $report);

        $report['warnings'][] = 'Inventory subscription cash, opening-balance subscription cash and arrears were not imported because the source only contains group-level totals, not player-level subscriptions; opening-balance expenses and revenue were imported.';
        $report['warnings'][] = 'Inventory schedule text was imported as group names and fees only; structured days/start/end times remain empty.';
        $report['warnings'][] = 'Inventory staff advances were imported as advances expenses; review them before approving payroll to avoid double counting.';
        $report['warnings'][] = 'Owner drawings were not imported; they are reported separately for Phase 5.3 reconciliation.';
        $report['warnings'][] = 'Payrolls are imported as drafts. Approve them in the admin panel when the opening balances are confirmed.';
        $report['warnings'][] = 'Staff phone numbers, coach roles, team assignments, and group assignments were not present in the legacy source; complete them in the admin panel.';

        return $report;
    }

    private function importTeams(array $rows, array &$report): void
    {
        foreach ($rows as $row) {
            $name = $this->text($row['team_name'] ?? null);

            if ($name === '') {
                continue;
            }

            $source = $this->text($row['source'] ?? null);

            if ($source === 'settings') {
                $report['skipped']['settings_only_teams']++;

                continue;
            }

            $this->ensureTeam($name, $report);
        }
    }

    private function importJobGrades(array $rows, array &$report): void
    {
        foreach ($rows as $row) {
            $title = $this->text($row['title'] ?? null);

            if ($title === '') {
                continue;
            }

            $grade = JobGrade::query()->firstOrNew(['title' => $title]);
            $created = ! $grade->exists;

            $attributes = [
                'default_base_salary' => $this->number($row['default_base_salary'] ?? null),
            ];

            if ($created) {
                $attributes['coach_role'] = CoachRole::fromJobGradeTitle($title);
            }

            $grade->fill($attributes)->save();

            $report['counts']['job_grades'][$created ? 'created' : 'updated']++;
        }
    }

    private function importStaff(array $rows, array &$report): void
    {
        foreach ($rows as $row) {
            $name = $this->text($row['canonical_name'] ?? null);
            $key = $this->text($row['staff_key'] ?? null);

            if ($name === '' || $key === '') {
                $report['errors'][] = 'Staff row is missing staff_key or canonical_name.';

                continue;
            }

            $type = $this->text($row['staff_type'] ?? 'employee');
            $team = $this->ensureTeam($this->text($row['team'] ?? null), $report);
            $isActive = $type === 'owner' ? false : $this->boolean($row['is_active'] ?? null);

            $staff = Staff::query()->firstOrNew(['name' => $name]);
            $created = ! $staff->exists;

            $staff->fill([
                'team_id' => $team?->id,
                'base_salary' => $this->number($row['latest_base_salary'] ?? null),
                'is_active' => $isActive,
            ])->save();

            $this->staffCache[$key] = $staff->id;
            $report['counts']['staff'][$created ? 'created' : 'updated']++;
        }
    }

    private function importTrainingGroups(array $rows, array &$report): void
    {
        foreach ($rows as $row) {
            $name = $this->text($row['group_name'] ?? null);

            if ($name === '') {
                continue;
            }

            $teamName = $this->text($row['suggested_team'] ?? null);

            if ($teamName === '') {
                $report['errors'][] = "Inventory group '{$name}' has no suggested team.";

                continue;
            }

            $team = $this->ensureTeam($teamName, $report);
            $group = TrainingGroup::query()->firstOrNew([
                'team_id' => $team->id,
                'name' => $name,
            ]);
            $created = ! $group->exists;

            $group->fill([
                'default_fee' => $this->number($row['fee'] ?? null),
                'days' => null,
                'start_time' => null,
                'end_time' => null,
            ])->save();

            $report['counts']['training_groups'][$created ? 'created' : 'updated']++;
            $report['skipped']['inventory_group_rows']++;
            $report['skipped']['inventory_player_count'] += (int) $this->number($row['player_count'] ?? null);
        }
    }

    private function importPayrollItems(array $rows, array &$report): void
    {
        foreach ($rows as $row) {
            $year = (int) $this->number($row['year'] ?? null);
            $month = (int) $this->number($row['month'] ?? null);
            $staffKey = $this->text($row['staff_key'] ?? null);

            if ($year <= 0 || $month < 1 || $month > 12) {
                $report['errors'][] = 'Payroll row has an invalid year or month.';

                continue;
            }

            $staffId = $this->staffCache[$staffKey] ?? null;

            if ($staffId === null) {
                $report['errors'][] = "Payroll row points to unknown staff key '{$staffKey}'.";

                continue;
            }

            $payroll = $this->ensurePayroll($year, $month, $report);

            if ($payroll->status === PayrollStatus::Approved) {
                $report['counts']['payroll_items']['skipped']++;
                $report['warnings'][] = "Payroll {$year}-{$month} is approved; its items were not changed.";

                continue;
            }

            $lateDeduction = $this->number($row['late_deduction'] ?? null);
            $otherDeductions = round($lateDeduction + $this->number($row['other_deductions'] ?? null), 2);

            $components = [
                'base_salary' => $this->number($row['base_salary'] ?? null),
                'bonus' => $this->number($row['bonus'] ?? null),
                'other_additions' => $this->number($row['other_additions'] ?? null),
                'advances' => $this->number($row['advances'] ?? null),
                'cafeteria_deduction' => $this->number($row['cafeteria_deduction'] ?? null),
                'absence_deduction' => $this->number($row['absence_deduction'] ?? null),
                'other_deductions' => $otherDeductions,
            ];

            $net = $this->payrollService->netSalary($components);
            $sourceNet = $row['cleaned_net_salary'] ?? null;

            if ($sourceNet === null || $sourceNet === '') {
                $sourceNet = $row['source_net_salary'] ?? null;
            }

            if ($sourceNet !== null && $sourceNet !== '' && abs($net - $this->number($sourceNet)) > 0.01) {
                $report['warnings'][] = "Payroll row {$year}-{$month} staff {$staffKey}: computed net {$net} differs from cleaned net ".$this->number($sourceNet).'.';
            }

            if ($lateDeduction > 0) {
                $report['warnings'][] = "Payroll row {$year}-{$month} staff {$staffKey}: late deduction {$lateDeduction} was folded into other_deductions.";
            }

            $notes = array_filter([
                $this->text($row['notes'] ?? null),
                $this->text($row['issues'] ?? null),
                'Imported from legacy payroll',
            ]);

            $item = PayrollItem::query()->firstOrNew([
                'payroll_id' => $payroll->id,
                'staff_id' => $staffId,
            ]);
            $created = ! $item->exists;

            $item->fill([
                'sessions_count' => (int) $this->number($row['sessions_count'] ?? null),
                'base_salary' => $components['base_salary'],
                'bonus' => $components['bonus'],
                'other_additions' => $components['other_additions'],
                'advances' => $components['advances'],
                'cafeteria_deduction' => $components['cafeteria_deduction'],
                'month_days' => (int) $this->number($row['month_days'] ?? null),
                'attended_days' => (int) $this->number($row['attended_days'] ?? null),
                'absence_days' => (int) $this->number($row['absence_days'] ?? null),
                'absence_deduction' => $components['absence_deduction'],
                'other_deductions' => $otherDeductions,
                'carried_from_previous' => 0,
                'carried_to_next' => 0,
                'net_salary' => $net,
                'notes' => implode(' | ', $notes),
            ])->save();

            $report['counts']['payroll_items'][$created ? 'created' : 'updated']++;
        }
    }

    private function importInventoryDaily(array $rows, array &$report): void
    {
        $openingDate = $this->firstDailyDate($rows);

        foreach ($rows as $row) {
            $entryType = $this->text($row['entry_type'] ?? null);

            if ($entryType === 'opening_balance') {
                $report['skipped']['inventory_opening_balance_rows']++;
                $this->importOpeningBalanceFinancials($row, $openingDate, $report);

                continue;
            }

            if ($entryType === 'arrears') {
                $report['skipped']['inventory_arrears_rows']++;

                continue;
            }

            if ($entryType !== 'daily') {
                continue;
            }

            $date = $this->text($row['date'] ?? null);

            if ($date === '') {
                $report['errors'][] = 'Inventory daily row has no date.';

                continue;
            }

            $report['skipped']['inventory_subscription_rows'] += $this->number($row['daily_subscriptions'] ?? null) > 0 ? 1 : 0;
            $report['skipped']['inventory_subscription_total'] += $this->number($row['daily_subscriptions'] ?? null);
            $report['skipped']['inventory_instapay_vodafone_total'] += $this->number($row['instapay_vodafone'] ?? null);

            $this->upsertRevenue(
                $date,
                RevenueType::Private,
                $this->number($row['private'] ?? null),
                'Legacy inventory import: private income',
                $report,
            );

            $this->upsertRevenue(
                $date,
                RevenueType::Cafeteria,
                $this->number($row['cafeteria_revenue'] ?? null),
                'Legacy inventory import: cafeteria revenue',
                $report,
            );

            $this->upsertExpense(
                $date,
                ExpenseCategory::Cafeteria,
                $this->number($row['cafeteria_expenses'] ?? null),
                'Legacy inventory import: cafeteria expenses',
                $report,
            );

            $this->upsertExpense(
                $date,
                ExpenseCategory::AcademyOps,
                $this->number($row['academy_expenses'] ?? null),
                'Legacy inventory import: academy operations',
                $report,
            );

            $this->upsertExpense(
                $date,
                ExpenseCategory::Private,
                $this->number($row['private_captains'] ?? null),
                'Legacy inventory import: private captains',
                $report,
            );

            $this->upsertExpense(
                $date,
                ExpenseCategory::Advances,
                $this->number($row['staff_advances'] ?? null),
                'Legacy inventory import: staff advances',
                $report,
            );

            $this->upsertExpense(
                $date,
                ExpenseCategory::Utilities,
                $this->number($row['electricity'] ?? null),
                'Legacy inventory import: electricity',
                $report,
            );

            $this->upsertExpense(
                $date,
                ExpenseCategory::Utilities,
                $this->number($row['rent_water'] ?? null),
                'Legacy inventory import: rent and water',
                $report,
            );

            $this->upsertExpense(
                $date,
                ExpenseCategory::Other,
                $this->number($row['receipt_reversal'] ?? null),
                'Legacy inventory import: receipt reversal',
                $report,
            );
        }
    }

    private function importOpeningBalanceFinancials(array $row, string $date, array &$report): void
    {
        $this->upsertRevenue(
            $date,
            RevenueType::Private,
            $this->number($row['private'] ?? null),
            'Legacy inventory import: opening balance private income',
            $report,
        );

        $this->upsertRevenue(
            $date,
            RevenueType::Cafeteria,
            $this->number($row['cafeteria_revenue'] ?? null),
            'Legacy inventory import: opening balance cafeteria revenue',
            $report,
        );

        $this->upsertExpense(
            $date,
            ExpenseCategory::Cafeteria,
            $this->number($row['cafeteria_expenses'] ?? null),
            'Legacy inventory import: opening balance cafeteria expenses',
            $report,
        );

        $this->upsertExpense(
            $date,
            ExpenseCategory::AcademyOps,
            $this->number($row['academy_expenses'] ?? null),
            'Legacy inventory import: opening balance academy operations',
            $report,
        );

        $this->upsertExpense(
            $date,
            ExpenseCategory::Private,
            $this->number($row['private_captains'] ?? null),
            'Legacy inventory import: opening balance private captains',
            $report,
        );

        $this->upsertExpense(
            $date,
            ExpenseCategory::Advances,
            $this->number($row['staff_advances'] ?? null),
            'Legacy inventory import: opening balance staff advances',
            $report,
        );

        $this->upsertExpense(
            $date,
            ExpenseCategory::Utilities,
            $this->number($row['electricity'] ?? null),
            'Legacy inventory import: opening balance electricity',
            $report,
        );

        $this->upsertExpense(
            $date,
            ExpenseCategory::Utilities,
            $this->number($row['rent_water'] ?? null),
            'Legacy inventory import: opening balance rent and water',
            $report,
        );

        $this->upsertExpense(
            $date,
            ExpenseCategory::Other,
            $this->number($row['receipt_reversal'] ?? null),
            'Legacy inventory import: opening balance receipt reversal',
            $report,
        );
    }

    private function firstDailyDate(array $rows): string
    {
        foreach ($rows as $row) {
            if ($this->text($row['entry_type'] ?? null) === 'daily') {
                $date = $this->text($row['date'] ?? null);

                if ($date !== '') {
                    return $date;
                }
            }
        }

        return date('Y-m-d');
    }

    private function reportOwnerDrawings(string $directory, array &$report): void
    {
        $path = $directory.'/owner_drawings_2026.csv';

        if (! is_file($path)) {
            return;
        }

        foreach ($this->readCsv($path) as $row) {
            $total = $this->number($row['total'] ?? null);

            if ($total <= 0) {
                continue;
            }

            $report['skipped']['owner_drawings_rows']++;
            $report['skipped']['owner_drawings_total'] += $total;
        }
    }

    private function ensureTeam(?string $name, array &$report): ?Team
    {
        $name = $this->text($name);

        if ($name === '') {
            return null;
        }

        if (isset($this->teamCache[$name])) {
            return $this->teamCache[$name];
        }

        $team = Team::query()->firstOrNew(['name' => $name]);
        $created = ! $team->exists;
        $team->fill(['is_active' => true])->save();

        $report['counts']['teams'][$created ? 'created' : 'updated']++;

        return $this->teamCache[$name] = $team;
    }

    private function ensurePayroll(int $year, int $month, array &$report): Payroll
    {
        $key = "{$year}-{$month}";

        if (isset($this->payrollCache[$key])) {
            return $this->payrollCache[$key];
        }

        $payroll = Payroll::query()->firstOrNew([
            'year' => $year,
            'month' => $month,
        ]);
        $created = ! $payroll->exists;

        if ($created) {
            $payroll->fill([
                'status' => PayrollStatus::Draft,
                'approved_at' => null,
            ])->save();
        }

        $report['counts']['payrolls'][$created ? 'created' : 'updated']++;

        return $this->payrollCache[$key] = $payroll;
    }

    private function upsertRevenue(string $date, RevenueType $type, float $amount, string $notes, array &$report): void
    {
        if ($amount <= 0) {
            return;
        }

        $revenue = Revenue::query()
            ->where('type', $type->value)
            ->whereNull('player_id')
            ->whereDate('revenue_date', $date)
            ->where('notes', $notes)
            ->first();

        if ($revenue === null) {
            $revenue = new Revenue([
                'type' => $type,
                'player_id' => null,
                'payment_method' => PaymentMethod::Cash,
                'revenue_date' => $date,
                'notes' => $notes,
            ]);
        }

        $created = ! $revenue->exists;
        $revenue->fill(['amount' => $amount])->save();

        $report['counts']['revenues'][$created ? 'created' : 'updated']++;
    }

    private function upsertExpense(string $date, ExpenseCategory $category, float $amount, string $description, array &$report): void
    {
        if ($amount <= 0) {
            return;
        }

        $target = Carbon::parse($date);

        $expense = Expense::query()
            ->where('category', $category->value)
            ->whereDate('expense_date', $date)
            ->where('description', $description)
            ->whereNull('payroll_id')
            ->whereNull('staff_id')
            ->first();

        if ($expense === null) {
            $expense = new Expense([
                'category' => $category,
                'payment_method' => PaymentMethod::Cash,
                'expense_date' => $date,
                'target_year' => $target->year,
                'target_month' => $target->month,
                'description' => $description,
                'payroll_id' => null,
                'staff_id' => null,
            ]);
        }

        $created = ! $expense->exists;
        $expense->fill([
            'amount' => $amount,
            'target_year' => $target->year,
            'target_month' => $target->month,
        ])->save();

        $report['counts']['expenses'][$created ? 'created' : 'updated']++;
    }

    private function requiredPaths(string $directory): array
    {
        $files = [
            'teams' => 'teams_2026.csv',
            'job_grades' => 'job_grades_2026.csv',
            'staff' => 'staff_roster_2026.csv',
            'inventory_groups' => 'inventory_groups_2026_07.csv',
            'inventory_daily' => 'inventory_daily_2026_07.csv',
            'payroll_items' => 'payroll_items_2026.csv',
        ];

        $paths = [];

        foreach ($files as $key => $file) {
            $path = $directory.'/'.$file;

            if (! is_file($path)) {
                throw new RuntimeException("Required import file not found: {$path}");
            }

            $paths[$key] = $path;
        }

        return $paths;
    }

    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException("Unable to open import file: {$path}");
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

    private function emptyCounts(): array
    {
        return ['created' => 0, 'updated' => 0, 'skipped' => 0];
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

    private function boolean(mixed $value): bool
    {
        return in_array($this->text($value), ['1', 'true', 'yes'], true);
    }
}
