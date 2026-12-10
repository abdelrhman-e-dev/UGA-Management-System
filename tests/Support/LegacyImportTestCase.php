<?php

namespace Tests\Support;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

abstract class LegacyImportTestCase extends TestCase
{
    use RefreshDatabase;

    protected string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/uga-legacy-import-'.uniqid();
        File::ensureDirectoryExists($this->directory);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    protected function writeFixtures(string $payrollStaffKey = 'staff_001', float $openingBalanceRentWater = 0.0): void
    {
        $this->writeCsv('teams_2026.csv', ['team_name', 'source', 'notes'], [
            ['إداري', 'payroll', 'Payroll department'],
            ['فني بنات', 'settings + payroll', 'Used by both'],
            ['فني تحت 6', 'settings', 'Settings only'],
        ]);

        $this->writeCsv('job_grades_2026.csv', ['title', 'default_base_salary', 'source_row'], [
            ['مدرب', 1200, 3],
        ]);

        $this->writeCsv('staff_roster_2026.csv', [
            'staff_key',
            'canonical_name',
            'team',
            'staff_type',
            'latest_base_salary',
            'first_month',
            'last_month',
            'months_present',
            'is_active',
            'aliases',
            'notes',
        ], [
            ['staff_001', 'أحمد', 'إداري', 'employee', 1000, 1, 12, '1,2', 1, 'أحمد', ''],
            ['staff_002', 'د. محمود', '', 'owner', 0, 1, 12, '1,2', 1, 'د. محمود', 'owner/non-payroll'],
        ]);

        $this->writeCsv('inventory_groups_2026_07.csv', [
            'group_name',
            'fee',
            'schedule',
            'suggested_team',
            'player_count',
            'paid_count',
            'remaining_count',
            'required_total',
            'paid_total',
            'remaining_total',
            'discount_total',
            'incomplete_month_total',
            'net_paid_total',
            'issues',
        ], [
            ['فني بنات تحت 6', 750, '(8 : 6)', 'فني بنات', 15, 15, 0, 11250, 11250, 0, 100, 0, 11150, ''],
        ]);

        $this->writeCsv('inventory_daily_2026_07.csv', [
            'entry_type',
            'date',
            'day_name',
            'daily_subscriptions',
            'private',
            'cafeteria_revenue',
            'cafeteria_expenses',
            'academy_expenses',
            'private_captains',
            'staff_advances',
            'electricity',
            'rent_water',
            'receipt_reversal',
            'total_expenses',
            'daily_net',
            'instapay_vodafone',
            'notes',
        ], [
            ['opening_balance', '', '', 500, 0, 0, 0, 0, 0, 0, 0, $openingBalanceRentWater, 0, $openingBalanceRentWater, 500, 0, 'opening'],
            ['daily', '2026-07-01', 'الأربعاء', 1000, 150, 100, 50, 20, 5, 15, 10, 30, 8, 138, 1012, 200, ''],
            ['arrears', '', '', 100, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 100, 0, 'arrears'],
        ]);

        $this->writeCsv('inventory_summary_2026_07.csv', [
            'metric',
            'top_summary_value',
            'bottom_total_value',
            'cleaned_value',
            'top_minus_cleaned',
            'bottom_minus_cleaned',
            'notes',
        ], [
            ['player_count', '', 15, 15, '', 0, 'Group inventory row count.'],
            ['group_required_total', '', 11250, 11250, '', 0, 'Group inventory required total.'],
            ['group_paid_total', '', 11250, 11250, '', 0, 'Group inventory gross paid total.'],
            ['group_discount_total', '', 100, 100, '', 0, 'Group inventory discounts.'],
            ['group_incomplete_month_total', '', 0, 0, '', 0, 'Group inventory incomplete-month adjustments.'],
            ['group_net_paid_total', '', 11150, 11150, '', 0, 'Group inventory net paid total.'],
            ['subscription_income', 11150, 1600, 1600, -9550, 0, 'Top summary uses group net paid; daily ledger includes opening balance and arrears.'],
            ['private_income', 150, 150, 150, 0, 0, 'Private income.'],
            ['cafeteria_revenue', 100, 100, 100, 0, 0, 'Cafeteria revenue.'],
            ['cafeteria_expenses', 50, 50, 50, 0, 0, 'Cafeteria expenses.'],
            ['advances_plus_private', 20, 20, 20, 0, 0, 'Private captains plus staff advances.'],
            ['academy_expenses', 60, 60, 60, 0, 0, 'Academy operations, electricity, and rent/water.'],
            ['receipt_reversal', '', 8, 8, '', 0, 'Receipt reversal/refund.'],
            ['total_expenses', 138, 138, 138, 0, 0, 'All cash expenses including receipt reversal.'],
            ['daily_net_excluding_private', '', 1562, 1562, '', 0, 'Source daily net; excludes private income.'],
            ['net_including_private', 1712, '', 1712, 0, '', 'Corrected cash net including private income.'],
            ['instapay_vodafone', '', 200, 200, '', 0, 'Digital payment channel total.'],
        ]);

        $this->writeCsv('payroll_items_2026.csv', [
            'year',
            'month',
            'source_row',
            'source_no',
            'source_name',
            'staff_key',
            'staff_name',
            'team',
            'staff_type',
            'base_salary',
            'bonus',
            'other_additions',
            'total_additions',
            'advances',
            'cafeteria_deduction',
            'late_deduction',
            'absence_deduction',
            'other_deductions',
            'total_deductions',
            'source_net_salary',
            'cleaned_net_salary',
            'sessions_count',
            'month_days',
            'attended_days',
            'absence_days',
            'notes',
            'issues',
        ], [
            [2026, 1, 4, 1, 'أحمد', $payrollStaffKey, 'أحمد', 'إداري', 'employee', 1000, 100, 50, 150, 20, 30, 0, 40, 10, 100, 1050, 1050, 0, 30, 29, 1, '', ''],
        ]);

        $this->writeCsv('payroll_totals_2026.csv', [
            'year',
            'month',
            'source_base_total',
            'source_additions_total',
            'source_deductions_total',
            'source_net_total',
            'cleaned_base_total',
            'cleaned_additions_total',
            'cleaned_deductions_total',
            'cleaned_net_total',
            'base_difference',
            'additions_difference',
            'deductions_difference',
            'net_difference',
            'source_issues',
        ], [
            [2026, 1, 1000, 150, 100, 1050, 1000, 150, 100, 1050, 0, 0, 0, 0, ''],
        ]);

        $this->writeCsv('owner_drawings_2026.csv', [
            'year',
            'month',
            'staff_key',
            'staff_name',
            'source_name',
            'source_row',
            'advances',
            'cafeteria_deduction',
            'late_deduction',
            'absence_deduction',
            'other_deductions',
            'total',
            'notes',
        ], [
            [2026, 1, 'staff_002', 'د. محمود', 'د. محمود', 21, 0, 100, 0, 0, 0, 100, 'Owner/non-payroll'],
        ]);
    }

    protected function writeCsv(string $filename, array $headers, array $rows): void
    {
        $handle = fopen($this->directory.'/'.$filename, 'wb');

        fputcsv($handle, $headers, ',', '"', '');

        foreach ($rows as $row) {
            fputcsv($handle, $row, ',', '"', '');
        }

        fclose($handle);
    }
}
