<?php

require __DIR__.'/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

$sourceDir = __DIR__.'/source';
$outputDir = __DIR__.'/cleaned';

if (! is_dir($outputDir) && ! mkdir($outputDir, 0777, true) && ! is_dir($outputDir)) {
    fwrite(STDERR, "Unable to create output directory: {$outputDir}\n");
    exit(1);
}

$inventoryPath = $argv[1] ?? $sourceDir.'/july_inventory.xlsx';
$payrollPath = $argv[2] ?? $sourceDir.'/payroll_2026.xlsx';

foreach ([$inventoryPath, $payrollPath] as $path) {
    if (! is_file($path)) {
        fwrite(STDERR, "Source file not found: {$path}\n");
        exit(1);
    }
}

$issues = [];

$inventory = cleanInventory($inventoryPath, $issues);
$payroll = cleanPayroll($payrollPath, $issues);

$inventoryGroupHeaders = [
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
];

$inventoryDailyHeaders = [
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
];

$inventorySummaryHeaders = [
    'metric',
    'top_summary_value',
    'bottom_total_value',
    'cleaned_value',
    'top_minus_cleaned',
    'bottom_minus_cleaned',
    'notes',
];

$payrollItemHeaders = [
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
];

$payrollTotalHeaders = [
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
];

$staffHeaders = [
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
];

$ownerHeaders = [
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
];

$jobGradeHeaders = ['title', 'default_base_salary', 'source_row'];
$teamHeaders = ['team_name', 'source', 'notes'];

$counts = [
    'inventory_groups' => writeCsv($outputDir.'/inventory_groups_2026_07.csv', $inventoryGroupHeaders, $inventory['groups']),
    'inventory_daily' => writeCsv($outputDir.'/inventory_daily_2026_07.csv', $inventoryDailyHeaders, $inventory['daily']),
    'inventory_summary' => writeCsv($outputDir.'/inventory_summary_2026_07.csv', $inventorySummaryHeaders, $inventory['summary']),
    'payroll_items' => writeCsv($outputDir.'/payroll_items_2026.csv', $payrollItemHeaders, $payroll['items']),
    'payroll_totals' => writeCsv($outputDir.'/payroll_totals_2026.csv', $payrollTotalHeaders, $payroll['totals']),
    'staff' => writeCsv($outputDir.'/staff_roster_2026.csv', $staffHeaders, $payroll['staff']),
    'owner_drawings' => writeCsv($outputDir.'/owner_drawings_2026.csv', $ownerHeaders, $payroll['owner_drawings']),
    'job_grades' => writeCsv($outputDir.'/job_grades_2026.csv', $jobGradeHeaders, $payroll['job_grades']),
    'teams' => writeCsv($outputDir.'/teams_2026.csv', $teamHeaders, $payroll['teams']),
];

$summary = [
    'source_files' => [
        'inventory' => $inventoryPath,
        'payroll' => $payrollPath,
    ],
    'counts' => $counts,
    'inventory' => $inventory['meta'],
    'payroll' => $payroll['meta'],
    'issues' => $issues,
];

file_put_contents(
    $outputDir.'/cleaning-summary.json',
    json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
);

file_put_contents(
    $outputDir.'/CLEANING_REPORT.md',
    buildReport($summary, $inventory, $payroll),
);

echo "Cleaned files written to {$outputDir}\n";
echo "Inventory groups: {$counts['inventory_groups']}\n";
echo "Inventory daily rows: {$counts['inventory_daily']}\n";
echo "Payroll items: {$counts['payroll_items']}\n";
echo "Payroll months: {$counts['payroll_totals']}\n";
echo "Staff: {$counts['staff']}\n";
echo "Owner drawings: {$counts['owner_drawings']}\n";
echo 'Issues: '.count($issues)."\n";

function cleanInventory(string $path, array &$issues): array
{
    $reader = IOFactory::createReaderForFile($path);
    $reader->setReadDataOnly(true);
    $spreadsheet = $reader->load($path);
    $sheet = $spreadsheet->getSheet(0);
    $sheetTitle = $sheet->getTitle();
    $highestRow = $sheet->getHighestDataRow();
    $rows = $sheet->rangeToArray('A1:V'.$highestRow, null, true, false, false);

    $groups = [];
    $groupIssues = [];

    for ($row = 5; $row <= $highestRow; $row++) {
        $name = trim((string) cell($rows, $row, 'A'));

        if ($name === 'المجموع') {
            break;
        }

        if ($name === '') {
            continue;
        }

        $fee = numberOrZero(cell($rows, $row, 'B'));
        $playerCount = numberOrZero(cell($rows, $row, 'E'));
        $paidCount = numberOrZero(cell($rows, $row, 'F'));
        $remainingCount = numberOrZero(cell($rows, $row, 'G'));
        $required = numberOrZero(cell($rows, $row, 'H'));
        $paid = numberOrZero(cell($rows, $row, 'I'));
        $remaining = numberOrZero(cell($rows, $row, 'J'));
        $discount = numberOrZero(cell($rows, $row, 'K'));
        $incomplete = numberOrZero(cell($rows, $row, 'L'));
        $netPaid = numberOrZero(cell($rows, $row, 'M'));

        $rowIssues = [];
        $expectedRequired = round($playerCount * $fee, 2);

        if (abs($expectedRequired - $required) > 0.01) {
            $rowIssues[] = "required_total expected {$expectedRequired} from player_count x fee";
        }

        $expectedNetPaid = round($paid - $discount - $incomplete, 2);

        if (abs($expectedNetPaid - $netPaid) > 0.01) {
            $rowIssues[] = "net_paid expected {$expectedNetPaid} from paid - discount - incomplete";
        }

        if (abs($remaining - ($required - $paid)) > 0.01) {
            $rowIssues[] = 'remaining_total does not equal required_total - paid_total';
        }

        if ($rowIssues !== []) {
            $groupIssues[] = "Inventory group row {$row} ({$name}): ".implode('; ', $rowIssues);
        }

        $groups[] = [
            'group_name' => $name,
            'fee' => money($fee),
            'schedule' => text(cell($rows, $row, 'D')),
            'suggested_team' => suggestedTeam($name),
            'player_count' => (int) $playerCount,
            'paid_count' => (int) $paidCount,
            'remaining_count' => (int) $remainingCount,
            'required_total' => money($required),
            'paid_total' => money($paid),
            'remaining_total' => money($remaining),
            'discount_total' => money($discount),
            'incomplete_month_total' => money($incomplete),
            'net_paid_total' => money($netPaid),
            'issues' => implode('; ', $rowIssues),
        ];
    }

    $groupTotals = [
        'player_count' => array_sum(array_column($groups, 'player_count')),
        'paid_count' => array_sum(array_column($groups, 'paid_count')),
        'remaining_count' => array_sum(array_column($groups, 'remaining_count')),
        'required_total' => round(array_sum(array_column($groups, 'required_total')), 2),
        'paid_total' => round(array_sum(array_column($groups, 'paid_total')), 2),
        'remaining_total' => round(array_sum(array_column($groups, 'remaining_total')), 2),
        'discount_total' => round(array_sum(array_column($groups, 'discount_total')), 2),
        'incomplete_month_total' => round(array_sum(array_column($groups, 'incomplete_month_total')), 2),
        'net_paid_total' => round(array_sum(array_column($groups, 'net_paid_total')), 2),
    ];

    $sourceGroupTotals = [
        'player_count' => numberOrZero(cell($rows, 29, 'E')),
        'paid_count' => numberOrZero(cell($rows, 29, 'F')),
        'remaining_count' => numberOrZero(cell($rows, 29, 'G')),
        'required_total' => numberOrZero(cell($rows, 29, 'H')),
        'paid_total' => numberOrZero(cell($rows, 29, 'I')),
        'remaining_total' => numberOrZero(cell($rows, 29, 'J')),
        'discount_total' => numberOrZero(cell($rows, 29, 'K')),
        'incomplete_month_total' => numberOrZero(cell($rows, 29, 'L')),
        'net_paid_total' => numberOrZero(cell($rows, 29, 'M')),
    ];

    foreach ($sourceGroupTotals as $key => $value) {
        if (abs($value - $groupTotals[$key]) > 0.01) {
            $issues[] = "Inventory group total mismatch for {$key}: source {$value}, cleaned {$groupTotals[$key]}";
        }
    }

    $daily = [];
    $dailyIssues = [];
    $dayMap = [
        'Wednesday' => 'الأربعاء',
        'Thursday' => 'الخميس',
        'Friday' => 'الجمعة',
        'Saturday' => 'السبت',
        'Sunday' => 'الأحد',
        'Monday' => 'الاثنين',
        'Tuesday' => 'الثلاثاء',
    ];

    for ($row = 31; $row <= $highestRow; $row++) {
        $label = trim((string) cell($rows, $row, 'A'));

        if ($label === 'المجموع') {
            break;
        }

        $entryType = null;

        if ($label === 'قبل بداية الشهر') {
            $entryType = 'opening_balance';
        } elseif ($label === 'مؤخرات') {
            $entryType = 'arrears';
        } elseif (is_numeric($label)) {
            $entryType = 'daily';
        }

        if ($entryType === null) {
            continue;
        }

        $date = $entryType === 'daily' ? excelDate(cell($rows, $row, 'A')) : '';
        $sourceDay = text(cell($rows, $row, 'B'));
        $dayName = $entryType === 'daily' ? ($dayMap[$sourceDay] ?? $sourceDay) : '';

        $dailySubscriptions = numberOrZero(cell($rows, $row, 'C'));
        $private = numberOrZero(cell($rows, $row, 'D'));
        $cafeteriaRevenue = numberOrZero(cell($rows, $row, 'E'));
        $cafeteriaExpenses = numberOrZero(cell($rows, $row, 'F'));
        $academyExpenses = numberOrZero(cell($rows, $row, 'G'));
        $privateCaptains = numberOrZero(cell($rows, $row, 'H'));
        $staffAdvances = numberOrZero(cell($rows, $row, 'I'));
        $electricity = numberOrZero(cell($rows, $row, 'J'));
        $rentWater = numberOrZero(cell($rows, $row, 'K'));
        $receiptReversal = numberOrZero(cell($rows, $row, 'L'));
        $totalExpenses = numberOrZero(cell($rows, $row, 'M'));
        $dailyNet = numberOrZero(cell($rows, $row, 'N'));
        $instapay = numberOrZero(cell($rows, $row, 'O'));

        $expectedExpenses = round(
            $cafeteriaExpenses + $academyExpenses + $privateCaptains + $staffAdvances + $electricity + $rentWater + $receiptReversal,
            2,
        );
        $expectedDailyNet = round($dailySubscriptions + $cafeteriaRevenue - $expectedExpenses, 2);

        if (abs($expectedExpenses - $totalExpenses) > 0.01) {
            $dailyIssues[] = "Inventory daily row {$row}: total_expenses expected {$expectedExpenses}, source {$totalExpenses}";
        }

        if (abs($expectedDailyNet - $dailyNet) > 0.01) {
            $dailyIssues[] = "Inventory daily row {$row}: daily_net expected {$expectedDailyNet}, source {$dailyNet}";
        }

        $daily[] = [
            'entry_type' => $entryType,
            'date' => $date,
            'day_name' => $dayName,
            'daily_subscriptions' => money($dailySubscriptions),
            'private' => money($private),
            'cafeteria_revenue' => money($cafeteriaRevenue),
            'cafeteria_expenses' => money($cafeteriaExpenses),
            'academy_expenses' => money($academyExpenses),
            'private_captains' => money($privateCaptains),
            'staff_advances' => money($staffAdvances),
            'electricity' => money($electricity),
            'rent_water' => money($rentWater),
            'receipt_reversal' => money($receiptReversal),
            'total_expenses' => money($totalExpenses),
            'daily_net' => money($dailyNet),
            'instapay_vodafone' => money($instapay),
            'notes' => $entryType === 'opening_balance'
                ? 'Included in source monthly totals; verify whether opening balance should be imported.'
                : ($entryType === 'arrears' ? 'July arrears collection; included in daily subscription total.' : ''),
        ];
    }

    $dailyTotals = [
        'daily_subscriptions' => round(array_sum(array_column($daily, 'daily_subscriptions')), 2),
        'private' => round(array_sum(array_column($daily, 'private')), 2),
        'cafeteria_revenue' => round(array_sum(array_column($daily, 'cafeteria_revenue')), 2),
        'cafeteria_expenses' => round(array_sum(array_column($daily, 'cafeteria_expenses')), 2),
        'academy_expenses' => round(array_sum(array_column($daily, 'academy_expenses')), 2),
        'private_captains' => round(array_sum(array_column($daily, 'private_captains')), 2),
        'staff_advances' => round(array_sum(array_column($daily, 'staff_advances')), 2),
        'electricity' => round(array_sum(array_column($daily, 'electricity')), 2),
        'rent_water' => round(array_sum(array_column($daily, 'rent_water')), 2),
        'receipt_reversal' => round(array_sum(array_column($daily, 'receipt_reversal')), 2),
        'total_expenses' => round(array_sum(array_column($daily, 'total_expenses')), 2),
        'daily_net' => round(array_sum(array_column($daily, 'daily_net')), 2),
        'instapay_vodafone' => round(array_sum(array_column($daily, 'instapay_vodafone')), 2),
    ];

    $sourceDailyTotals = [
        'daily_subscriptions' => numberOrZero(cell($rows, 64, 'C')),
        'private' => numberOrZero(cell($rows, 64, 'D')),
        'cafeteria_revenue' => numberOrZero(cell($rows, 64, 'E')),
        'cafeteria_expenses' => numberOrZero(cell($rows, 64, 'F')),
        'academy_expenses' => numberOrZero(cell($rows, 64, 'G')),
        'private_captains' => numberOrZero(cell($rows, 64, 'H')),
        'staff_advances' => numberOrZero(cell($rows, 64, 'I')),
        'electricity' => numberOrZero(cell($rows, 64, 'J')),
        'rent_water' => numberOrZero(cell($rows, 64, 'K')),
        'receipt_reversal' => numberOrZero(cell($rows, 64, 'L')),
        'total_expenses' => numberOrZero(cell($rows, 64, 'M')),
        'daily_net' => numberOrZero(cell($rows, 64, 'N')),
        'instapay_vodafone' => numberOrZero(cell($rows, 64, 'O')),
    ];

    foreach ($sourceDailyTotals as $key => $value) {
        if (abs($value - $dailyTotals[$key]) > 0.01) {
            $issues[] = "Inventory daily total mismatch for {$key}: source {$value}, cleaned {$dailyTotals[$key]}";
        }
    }

    $top = [
        'subscriptions' => numberOrZero(cell($rows, 2, 'A')),
        'private' => numberOrZero(cell($rows, 2, 'B')),
        'cafeteria_revenue' => numberOrZero(cell($rows, 2, 'C')),
        'cafeteria_expenses' => numberOrZero(cell($rows, 2, 'D')),
        'advances_private' => numberOrZero(cell($rows, 2, 'E')),
        'academy_expenses' => numberOrZero(cell($rows, 2, 'F')),
        'net_income' => numberOrZero(cell($rows, 2, 'G')),
        'private_share' => numberOrZero(cell($rows, 2, 'I')),
        'reconciliation_total' => numberOrZero(cell($rows, 2, 'K')),
        'reconciliation_daily' => numberOrZero(cell($rows, 2, 'L')),
        'reconciliation_difference' => numberOrZero(cell($rows, 2, 'M')),
    ];

    $topNetRecomputed = round(
        $top['subscriptions']
        + $top['private']
        + $top['cafeteria_revenue']
        - $top['cafeteria_expenses']
        - $top['advances_private']
        - $top['academy_expenses']
        - $dailyTotals['receipt_reversal'],
        2,
    );
    $netIncludingPrivate = round($dailyTotals['daily_net'] + $dailyTotals['private'], 2);

    $summary = [
        summaryRow('player_count', null, $sourceGroupTotals['player_count'], $groupTotals['player_count'], 'Group inventory row count.'),
        summaryRow('paid_count', null, $sourceGroupTotals['paid_count'], $groupTotals['paid_count'], 'Group inventory paid count.'),
        summaryRow('remaining_count', null, $sourceGroupTotals['remaining_count'], $groupTotals['remaining_count'], 'Group inventory remaining count.'),
        summaryRow('group_required_total', null, $sourceGroupTotals['required_total'], $groupTotals['required_total'], 'Group inventory required total.'),
        summaryRow('group_paid_total', null, $sourceGroupTotals['paid_total'], $groupTotals['paid_total'], 'Group inventory gross paid total.'),
        summaryRow('group_discount_total', null, $sourceGroupTotals['discount_total'], $groupTotals['discount_total'], 'Group inventory discounts.'),
        summaryRow('group_incomplete_month_total', null, $sourceGroupTotals['incomplete_month_total'], $groupTotals['incomplete_month_total'], 'Group inventory incomplete-month adjustments.'),
        summaryRow('group_net_paid_total', null, $sourceGroupTotals['net_paid_total'], $groupTotals['net_paid_total'], 'Group inventory net paid total (M29).'),
        summaryRow('subscription_income', $top['subscriptions'], $sourceDailyTotals['daily_subscriptions'], $dailyTotals['daily_subscriptions'], 'Top summary uses group net paid; daily ledger includes opening balance and arrears.'),
        summaryRow('private_income', $top['private'], $sourceDailyTotals['private'], $dailyTotals['private'], 'Private income.'),
        summaryRow('cafeteria_revenue', $top['cafeteria_revenue'], $sourceDailyTotals['cafeteria_revenue'], $dailyTotals['cafeteria_revenue'], 'Cafeteria revenue.'),
        summaryRow('cafeteria_expenses', $top['cafeteria_expenses'], $sourceDailyTotals['cafeteria_expenses'], $dailyTotals['cafeteria_expenses'], 'Cafeteria expenses.'),
        summaryRow('advances_plus_private', $top['advances_private'], $sourceDailyTotals['private_captains'] + $sourceDailyTotals['staff_advances'], $dailyTotals['private_captains'] + $dailyTotals['staff_advances'], 'Private captains plus staff advances.'),
        summaryRow('academy_expenses', $top['academy_expenses'], $sourceDailyTotals['academy_expenses'] + $sourceDailyTotals['electricity'] + $sourceDailyTotals['rent_water'], $dailyTotals['academy_expenses'] + $dailyTotals['electricity'] + $dailyTotals['rent_water'], 'Academy operations, electricity, and rent/water.'),
        summaryRow('receipt_reversal', null, $sourceDailyTotals['receipt_reversal'], $dailyTotals['receipt_reversal'], 'Receipt reversal/refund.'),
        summaryRow('total_expenses', $top['cafeteria_expenses'] + $top['advances_private'] + $top['academy_expenses'] + $sourceDailyTotals['receipt_reversal'], $sourceDailyTotals['total_expenses'], $dailyTotals['total_expenses'], 'All cash expenses including receipt reversal.'),
        summaryRow('daily_net_excluding_private', null, $sourceDailyTotals['daily_net'], $dailyTotals['daily_net'], 'Source daily net; excludes private income.'),
        summaryRow('net_including_private', $top['net_income'], null, $netIncludingPrivate, 'Corrected cash net including private income.'),
        summaryRow('top_net_recomputed', $top['net_income'], null, $topNetRecomputed, 'Recomputed with top-summary components including advances/private; difference equals omitted E2.'),
        summaryRow('instapay_vodafone', null, $sourceDailyTotals['instapay_vodafone'], $dailyTotals['instapay_vodafone'], 'Digital payment channel total.'),
        summaryRow('top_reconciliation_total', $top['reconciliation_total'], null, $top['reconciliation_total'], 'Top reconciliation total K2.'),
        summaryRow('top_reconciliation_daily', $top['reconciliation_daily'], null, $top['reconciliation_daily'], 'Top reconciliation daily L2.'),
        summaryRow('top_reconciliation_difference', $top['reconciliation_difference'], null, $top['reconciliation_difference'], 'Top reconciliation difference M2.'),
    ];

    if ($sheetTitle !== 'يوليو') {
        $issues[] = "Inventory sheet is named '{$sheetTitle}' but contains July 2026 data (dates 2026-07-01 to 2026-07-31).";
    }

    $issues[] = 'Inventory top summary G2 uses A2 (group net paid) and omits E2 (advances + private captains); corrected cash net including private is '.money($netIncludingPrivate).'.';
    $issues[] = 'Inventory bottom daily net N64 excludes private income (D64); add private income for a full cash net.';
    $issues[] = 'Inventory opening balance row 31 and arrears row 63 are included in monthly daily totals; confirm whether they belong in the July import.';
    $issues[] = 'Inventory source has group-level aggregates only, not individual player names, so it cannot directly populate per-player subscriptions.';
    $issues[] = 'Inventory top summary headers A1:I1 do not align with data A2:M2; H2 is blank but is used in formulas, and K2:M2 reconciliation columns have no headers.';
    $issues[] = 'Inventory staff advances are treated as an expense in the bottom ledger but omitted from the top net-income formula; advances should be reviewed against payroll deductions.';
    $issues = array_merge($issues, $groupIssues, $dailyIssues);

    $meta = [
        'sheet_title' => $sheetTitle,
        'period' => '2026-07',
        'group_rows' => count($groups),
        'daily_rows' => count($daily),
        'group_totals' => $groupTotals,
        'source_group_totals' => $sourceGroupTotals,
        'daily_totals' => $dailyTotals,
        'source_daily_totals' => $sourceDailyTotals,
        'top_summary' => $top,
        'top_net_recomputed' => $topNetRecomputed,
        'net_including_private' => $netIncludingPrivate,
    ];

    $spreadsheet->disconnectWorksheets();

    return [
        'groups' => $groups,
        'daily' => $daily,
        'summary' => $summary,
        'meta' => $meta,
    ];
}

function cleanPayroll(string $path, array &$issues): array
{
    $reader = IOFactory::createReaderForFile($path);
    $reader->setReadDataOnly(true);
    $spreadsheet = $reader->load($path);

    $employeeRows = [];
    $ownerRows = [];
    $sourceTotals = [];
    $monthIssues = [];
    $jobGrades = [];
    $settingsTeams = [];

    foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
        $title = $sheet->getTitle();
        $month = monthFromTitle($title);

        if ($title === '⚙️ الإعدادات') {
            $rows = $sheet->rangeToArray('A1:E'.$sheet->getHighestDataRow(), null, true, false, false);

            for ($row = 3; $row <= $sheet->getHighestDataRow(); $row++) {
                $grade = trim((string) cell($rows, $row, 'D'));
                $salary = numberOrNull(cell($rows, $row, 'E'));

                if ($grade !== '' && $salary !== null) {
                    $jobGrades[] = [
                        'title' => $grade,
                        'default_base_salary' => money($salary),
                        'source_row' => $row,
                    ];
                }

                $team = trim((string) cell($rows, $row, 'A'));

                if ($team !== '' && ! str_contains($team, 'ملاحظة') && ! str_starts_with($team, '💡')) {
                    $settingsTeams[] = $team;
                }
            }

            continue;
        }

        if ($month === null) {
            $issues[] = "Payroll sheet '{$title}' was skipped because it is not a month sheet.";

            continue;
        }

        $highestRow = $sheet->getHighestDataRow();
        $rows = $sheet->rangeToArray('A1:T'.$highestRow, null, true, false, false);
        $layout = layoutForMonth($rows);

        if ($layout === null) {
            $issues[] = "Payroll sheet '{$title}' has an unrecognized header layout.";

            continue;
        }

        $totalsRow = null;
        $indicatorRow = null;

        for ($row = 4; $row <= $highestRow; $row++) {
            $label = trim((string) cell($rows, $row, 'A'));

            if (str_contains($label, 'الإجماليات')) {
                $totalsRow = $row;
                break;
            }
        }

        if ($totalsRow === null) {
            $issues[] = "Payroll sheet '{$title}' has no monthly totals row.";

            continue;
        }

        for ($row = $totalsRow + 1; $row <= $highestRow; $row++) {
            $rowText = '';

            foreach (['A', 'B', 'C', 'D'] as $column) {
                $rowText .= ' '.trim((string) cell($rows, $row, $column));
            }

            if (str_contains($rowText, 'مؤشرات')) {
                $indicatorRow = $row;
                break;
            }
        }

        $monthIssueList = [];

        if ($indicatorRow !== null) {
            $indicatorLabel = '';

            foreach (['A', 'B', 'C', 'D'] as $column) {
                $value = trim((string) cell($rows, $indicatorRow, $column));

                if (str_contains($value, 'مؤشرات')) {
                    $indicatorLabel = $value;
                    break;
                }
            }

            if ($indicatorLabel !== '') {
                $expectedMonthLabel = monthLabel($month);

                if (! str_contains(normalizeArabicText($indicatorLabel), normalizeArabicText($expectedMonthLabel))) {
                    $monthIssueList[] = "Indicator label says '{$indicatorLabel}' but sheet is month {$month} ({$expectedMonthLabel}).";
                }
            }
        }

        for ($row = 4; $row < $totalsRow; $row++) {
            $sourceName = trim((string) cell($rows, $row, 'B'));

            if ($sourceName === '') {
                continue;
            }

            $sourceNo = cell($rows, $row, 'A');
            $team = normalizeTeam(cell($rows, $row, 'C'));
            $base = numberOrNull(cell($rows, $row, 'D'));
            $bonus = numberOrZero(cell($rows, $row, 'E'));
            $other = numberOrZero(cell($rows, $row, 'F'));
            $sourceAdditions = numberOrZero(cell($rows, $row, 'G'));

            if ($layout === 'legacy') {
                $advances = numberOrZero(cell($rows, $row, 'H'));
                $cafeteria = numberOrZero(cell($rows, $row, 'I'));
                $late = 0.0;
                $absence = numberOrZero(cell($rows, $row, 'J'));
                $otherDeductions = numberOrZero(cell($rows, $row, 'K'));
                $sourceDeductions = numberOrZero(cell($rows, $row, 'L'));
                $sourceNet = numberOrNull(cell($rows, $row, 'M'));
                $sessions = numberOrZero(cell($rows, $row, 'N'));
                $notes = text(cell($rows, $row, 'O'));
                $monthDays = numberOrZero(cell($rows, $row, 'Q'));
                $attendedDays = numberOrZero(cell($rows, $row, 'R'));
                $absenceDays = numberOrZero(cell($rows, $row, 'S'));
            } else {
                $advances = numberOrZero(cell($rows, $row, 'H'));
                $cafeteria = numberOrZero(cell($rows, $row, 'I'));
                $late = numberOrZero(cell($rows, $row, 'J'));
                $absence = numberOrZero(cell($rows, $row, 'K'));
                $otherDeductions = numberOrZero(cell($rows, $row, 'L'));
                $sourceDeductions = numberOrZero(cell($rows, $row, 'M'));
                $sourceNet = numberOrNull(cell($rows, $row, 'N'));
                $sessions = numberOrZero(cell($rows, $row, 'O'));
                $notes = text(cell($rows, $row, 'P'));
                $monthDays = numberOrZero(cell($rows, $row, 'R'));
                $attendedDays = numberOrZero(cell($rows, $row, 'S'));
                $absenceDays = numberOrZero(cell($rows, $row, 'T'));
            }

            $canonical = canonicalStaff($sourceName, $team, $month, (int) $sourceNo, $row);
            $isOwner = $canonical['type'] === 'owner';

            if ($isOwner) {
                $ownerTotal = round($advances + $cafeteria + $late + $absence + $otherDeductions, 2);

                $ownerRows[] = [
                    'year' => 2026,
                    'month' => $month,
                    'staff_key' => $canonical['key'],
                    'staff_name' => $canonical['name'],
                    'source_name' => $sourceName,
                    'source_row' => $row,
                    'advances' => money($advances),
                    'cafeteria_deduction' => money($cafeteria),
                    'late_deduction' => money($late),
                    'absence_deduction' => money($absence),
                    'other_deductions' => money($otherDeductions),
                    'total' => money($ownerTotal),
                    'notes' => 'Owner/non-payroll row; excluded from employee payroll items and net totals.',
                ];

                continue;
            }

            $rowIssues = [];
            $otherClean = $other;
            $totalAdditions = round($bonus + $otherClean, 2);

            if (abs($sourceAdditions - $totalAdditions) > 0.01) {
                if ($sourceAdditions > $totalAdditions) {
                    $otherClean = round($sourceAdditions - $bonus, 2);
                    $totalAdditions = round($bonus + $otherClean, 2);
                    $rowIssues[] = 'addition_components_missing; other_additions filled from total_additions';
                } else {
                    $rowIssues[] = "addition_total_mismatch source {$sourceAdditions}, components {$totalAdditions}";
                }
            }

            $totalDeductions = round($advances + $cafeteria + $late + $absence + $otherDeductions, 2);
            $cleanedNet = round((float) $base + $totalAdditions - $totalDeductions, 2);

            if ($sourceNet === null) {
                $rowIssues[] = 'missing_net_salary; cleaned_net_salary computed from components';
            } elseif (abs($cleanedNet - $sourceNet) > 0.01) {
                $rowIssues[] = "net_mismatch source {$sourceNet}, cleaned {$cleanedNet}";
            }

            if (abs($sourceDeductions - $totalDeductions) > 0.01) {
                $rowIssues[] = "deduction_total_mismatch source {$sourceDeductions}, components {$totalDeductions}";
            }

            if ($canonical['notes'] !== []) {
                $rowIssues = array_merge($rowIssues, $canonical['notes']);
            }

            $employeeRows[] = [
                'year' => 2026,
                'month' => $month,
                'source_row' => $row,
                'source_no' => is_numeric($sourceNo) ? (int) $sourceNo : $sourceNo,
                'source_name' => $sourceName,
                'staff_key' => $canonical['key'],
                'staff_name' => $canonical['name'],
                'team' => $team,
                'staff_type' => 'employee',
                'base_salary' => money((float) $base),
                'bonus' => money($bonus),
                'other_additions' => money($otherClean),
                'total_additions' => money($totalAdditions),
                'advances' => money($advances),
                'cafeteria_deduction' => money($cafeteria),
                'late_deduction' => money($late),
                'absence_deduction' => money($absence),
                'other_deductions' => money($otherDeductions),
                'total_deductions' => money($totalDeductions),
                'source_net_salary' => $sourceNet === null ? '' : money($sourceNet),
                'cleaned_net_salary' => money($cleanedNet),
                'sessions_count' => (int) $sessions,
                'month_days' => (int) $monthDays,
                'attended_days' => (int) $attendedDays,
                'absence_days' => (int) $absenceDays,
                'notes' => $notes,
                'issues' => implode('; ', array_unique($rowIssues)),
            ];
        }

        $sourceTotals[$month] = sourceTotalsForMonth($rows, $totalsRow, $layout);
        $monthIssues[$month] = $monthIssueList;

        $extraRows = [];

        for ($row = $totalsRow + 1; $row < ($indicatorRow ?? $highestRow + 1); $row++) {
            $values = [];

            foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P'] as $column) {
                $value = cell($rows, $row, $column);

                if ($value !== null && $value !== '') {
                    $values[$column] = $value;
                }
            }

            if ($values !== []) {
                $extraRows[] = ['row' => $row, 'values' => $values];
            }
        }

        if ($extraRows !== []) {
            $monthIssues[$month][] = 'Extra manual rows after totals: '.json_encode($extraRows, JSON_UNESCAPED_UNICODE);
        }
    }

    $staffGroups = [];

    foreach ($employeeRows as &$row) {
        $key = $row['staff_key'];
        $staffGroups[$key] ??= [
            'canonical_name' => $row['staff_name'],
            'staff_type' => $row['staff_type'],
            'rows' => [],
            'owner_rows' => [],
        ];
        $staffGroups[$key]['rows'][] = $row;
    }
    unset($row);

    foreach ($ownerRows as $row) {
        $key = $row['staff_key'];
        $staffGroups[$key] ??= [
            'canonical_name' => $row['staff_name'],
            'staff_type' => 'owner',
            'rows' => [],
            'owner_rows' => [],
        ];
        $staffGroups[$key]['owner_rows'][] = $row;
    }

    ksort($staffGroups, SORT_STRING);

    $staff = [];
    $staffIds = [];
    $counter = 1;

    foreach ($staffGroups as $key => $group) {
        $staffKey = 'staff_'.str_pad((string) $counter, 3, '0', STR_PAD_LEFT);
        $staffIds[$key] = $staffKey;
        $counter++;

        $rows = $group['rows'];
        $ownerRowsForStaff = $group['owner_rows'];
        $allRows = array_merge($rows, $ownerRowsForStaff);

        usort($allRows, fn (array $a, array $b) => [$a['month'], $a['source_row']] <=> [$b['month'], $b['source_row']]);

        $months = array_values(array_unique(array_column($allRows, 'month')));
        sort($months);

        $employeeMonths = array_values(array_unique(array_column($rows, 'month')));
        sort($employeeMonths);

        $latestTeam = '';
        $latestBase = 0.0;
        $aliases = [];
        $teamChanges = [];
        $baseChanges = [];

        foreach ($allRows as $row) {
            if (isset($row['source_name']) && $row['source_name'] !== '') {
                $aliases[] = $row['source_name'];
            }
        }

        foreach ($rows as $row) {
            if ($row['team'] !== '') {
                $teamChanges[$row['team']] = true;
            }
        }

        foreach ($rows as $row) {
            $baseChanges[$row['base_salary']] = true;
        }

        usort($rows, fn (array $a, array $b) => [$a['month'], $a['source_row']] <=> [$b['month'], $b['source_row']]);

        foreach ($rows as $row) {
            if ($row['team'] !== '') {
                $latestTeam = $row['team'];
            }

            if ($row['base_salary'] !== '') {
                $latestBase = (float) $row['base_salary'];
            }
        }

        $notes = [];

        if ($group['staff_type'] === 'owner') {
            $notes[] = 'owner/non-payroll';
        }

        if (count($teamChanges) > 1) {
            $notes[] = 'team changed: '.implode(', ', array_keys($teamChanges));
        }

        if (count($baseChanges) > 1) {
            $notes[] = 'base salary changed: '.implode(', ', array_keys($baseChanges));
        }

        if (count(array_unique($aliases)) > 1) {
            $notes[] = 'aliases: '.implode(', ', array_unique($aliases));
        }

        if ($key === 'عبد الرحمن (إداري 2)') {
            $notes[] = 'possible duplicate admin row in June 2026';
        }

        $firstMonth = $months === [] ? '' : min($months);
        $lastMonth = $months === [] ? '' : max($months);
        $isActive = $group['staff_type'] === 'owner' || $lastMonth === 12;

        $staff[] = [
            'staff_key' => $staffKey,
            'canonical_name' => $group['canonical_name'],
            'team' => $latestTeam,
            'staff_type' => $group['staff_type'],
            'latest_base_salary' => money($latestBase),
            'first_month' => $firstMonth,
            'last_month' => $lastMonth,
            'months_present' => implode(',', $months),
            'is_active' => $isActive ? 1 : 0,
            'aliases' => implode('; ', array_unique($aliases)),
            'notes' => implode('; ', $notes),
        ];
    }

    foreach ($employeeRows as &$row) {
        $row['staff_key'] = $staffIds[$row['staff_key']];
    }
    unset($row);

    foreach ($ownerRows as &$row) {
        $row['staff_key'] = $staffIds[$row['staff_key']];
    }
    unset($row);

    $totals = [];
    $metaMonths = [];

    for ($month = 1; $month <= 12; $month++) {
        $monthRows = array_values(array_filter($employeeRows, fn (array $row) => $row['month'] === $month));

        if ($monthRows === [] && ! isset($sourceTotals[$month])) {
            continue;
        }

        $cleanedBase = round(array_sum(array_column($monthRows, 'base_salary')), 2);
        $cleanedAdditions = round(array_sum(array_column($monthRows, 'total_additions')), 2);
        $cleanedDeductions = round(array_sum(array_column($monthRows, 'total_deductions')), 2);
        $cleanedNet = round(array_sum(array_column($monthRows, 'cleaned_net_salary')), 2);

        $source = $sourceTotals[$month] ?? [
            'base' => 0.0,
            'additions' => 0.0,
            'deductions' => 0.0,
            'net' => 0.0,
        ];

        $monthIssuesForTotals = $monthIssues[$month] ?? [];

        if (abs($source['base'] - $cleanedBase) > 0.01) {
            $baseIssue = "source base total {$source['base']} differs from cleaned {$cleanedBase}";

            if (abs($source['net'] - $cleanedNet) <= 0.01) {
                $baseIssue .= ' (net totals match; review omitted or included base rows)';
            }

            $monthIssuesForTotals[] = $baseIssue;
        }

        if (abs($source['additions'] - $cleanedAdditions) > 0.01) {
            $monthIssuesForTotals[] = "source additions total {$source['additions']} differs from cleaned {$cleanedAdditions}";
        }

        if (abs($source['deductions'] - $cleanedDeductions) > 0.01) {
            $monthIssuesForTotals[] = "source deductions total {$source['deductions']} differs from cleaned {$cleanedDeductions}";
        }

        if (abs($source['net'] - $cleanedNet) > 0.01) {
            $monthIssuesForTotals[] = "source net total {$source['net']} differs from cleaned {$cleanedNet}";
        }

        $totals[] = [
            'year' => 2026,
            'month' => $month,
            'source_base_total' => money($source['base']),
            'source_additions_total' => money($source['additions']),
            'source_deductions_total' => money($source['deductions']),
            'source_net_total' => money($source['net']),
            'cleaned_base_total' => money($cleanedBase),
            'cleaned_additions_total' => money($cleanedAdditions),
            'cleaned_deductions_total' => money($cleanedDeductions),
            'cleaned_net_total' => money($cleanedNet),
            'base_difference' => money($source['base'] - $cleanedBase),
            'additions_difference' => money($source['additions'] - $cleanedAdditions),
            'deductions_difference' => money($source['deductions'] - $cleanedDeductions),
            'net_difference' => money($source['net'] - $cleanedNet),
            'source_issues' => implode('; ', array_unique($monthIssuesForTotals)),
        ];

        $metaMonths[$month] = [
            'source' => $source,
            'cleaned' => [
                'base' => $cleanedBase,
                'additions' => $cleanedAdditions,
                'deductions' => $cleanedDeductions,
                'net' => $cleanedNet,
            ],
            'issues' => array_values(array_unique($monthIssuesForTotals)),
        ];
    }

    foreach ($totals as $total) {
        if ($total['source_issues'] !== '') {
            $issues[] = "Payroll month {$total['month']}: {$total['source_issues']}";
        }
    }

    $teams = buildTeams($employeeRows, $settingsTeams, $issues);

    $issues[] = 'Payroll settings sheet uses age-group-like team names while monthly sheets use department/role teams; map training groups separately from payroll teams.';
    $issues[] = 'Payroll scratch sheet ورقة1 was skipped; it contains manual calculations, not source data.';

    $meta = [
        'months' => $metaMonths,
        'employee_rows' => count($employeeRows),
        'owner_rows' => count($ownerRows),
        'staff_count' => count($staff),
        'job_grades' => count($jobGrades),
        'teams' => count($teams),
    ];

    $spreadsheet->disconnectWorksheets();

    return [
        'items' => $employeeRows,
        'totals' => $totals,
        'staff' => $staff,
        'owner_drawings' => $ownerRows,
        'job_grades' => $jobGrades,
        'teams' => $teams,
        'meta' => $meta,
    ];
}

function canonicalStaff(string $sourceName, string $team, int $month, int $sourceNo, int $row): array
{
    $name = normalizeName($sourceName);
    $team = normalizeTeam($team);
    $notes = [];

    if ($name === 'د. محمود') {
        return ['key' => 'د. محمود', 'name' => 'د. محمود', 'type' => 'owner', 'notes' => ['owner/non-payroll']];
    }

    if ($name === 'عبد الرحمن' && $team === 'إداري' && $month === 6 && $sourceNo === 3) {
        return [
            'key' => 'عبد الرحمن (إداري 2)',
            'name' => 'عبد الرحمن (إداري 2)',
            'type' => 'employee',
            'notes' => ['possible duplicate admin row in June 2026'],
        ];
    }

    if ($name === 'عبد الرحمن' && $team === 'إيروبيك بنات') {
        $name = 'عبد الرحمن (إيروبيك)';
        $notes[] = 'team/name indicates aerobics coach';
    }

    if ($name === 'عبد الرحمن (إيروبيك)') {
        return ['key' => 'عبد الرحمن (إيروبيك)', 'name' => 'عبد الرحمن (إيروبيك)', 'type' => 'employee', 'notes' => $notes];
    }

    if ($name === 'مريم' && $team === 'مساعد') {
        return [
            'key' => 'مريم ناصر',
            'name' => 'مريم ناصر',
            'type' => 'employee',
            'notes' => ['name expanded from مريم to مريم ناصر'],
        ];
    }

    return ['key' => $name, 'name' => $name, 'type' => 'employee', 'notes' => $notes];
}

function normalizeName(string $name): string
{
    $name = trim(preg_replace('/\s+/u', ' ', $name));

    return [
        'الآء اشرف' => 'الاء اشرف',
        'الاء اشرف' => 'الاء اشرف',
        'ندي' => 'ندى',
        'امل' => 'أمل',
        'مصطفي' => 'مصطفى',
        'عبدالرحمن' => 'عبد الرحمن',
        'عبد الرحمن ايروبيك' => 'عبد الرحمن (إيروبيك)',
    ][$name] ?? $name;
}

function normalizeArabicText(string $text): string
{
    return str_replace(['أ', 'إ', 'آ', 'ى'], ['ا', 'ا', 'ا', 'ي'], $text);
}

function normalizeTeam($team): string
{
    $team = trim(preg_replace('/\s+/u', ' ', (string) $team));

    return [
        'اداري' => 'إداري',
        'إدارى' => 'إداري',
        'ايروبيك بنات' => 'إيروبيك بنات',
        'فني  انسات' => 'فني انسات',
        'كيك بوكس' => 'كيك بوكس',
    ][$team] ?? $team;
}

function layoutForMonth(array $rows): ?string
{
    $j3 = trim((string) cell($rows, 3, 'J'));

    if (str_contains($j3, 'تاخير')) {
        return 'new';
    }

    if (str_contains($j3, 'غياب')) {
        return 'legacy';
    }

    return null;
}

function sourceTotalsForMonth(array $rows, int $row, string $layout): array
{
    $base = numberOrZero(cell($rows, $row, 'D'));
    $additions = numberOrZero(cell($rows, $row, 'G'));

    if ($layout === 'legacy') {
        $deductions = numberOrZero(cell($rows, $row, 'L'));
        $net = numberOrZero(cell($rows, $row, 'M'));
    } else {
        $deductions = numberOrZero(cell($rows, $row, 'M'));
        $net = numberOrZero(cell($rows, $row, 'N'));
    }

    return [
        'base' => $base,
        'additions' => $additions,
        'deductions' => $deductions,
        'net' => $net,
    ];
}

function monthFromTitle(string $title): ?int
{
    $title = preg_replace('/[^\p{Arabic}]+/u', '', $title);

    foreach ([
        1 => ['يناير'],
        2 => ['فبراير'],
        3 => ['مارس'],
        4 => ['أبريل', 'ابريل'],
        5 => ['مايو'],
        6 => ['يونيو'],
        7 => ['يوليو'],
        8 => ['أغسطس', 'اغسطس'],
        9 => ['سبتمبر'],
        10 => ['أكتوبر', 'اكتوبر'],
        11 => ['نوفمبر'],
        12 => ['ديسمبر'],
    ] as $month => $names) {
        foreach ($names as $name) {
            if (str_contains($title, $name)) {
                return $month;
            }
        }
    }

    return null;
}

function monthLabel(int $month): string
{
    return [
        1 => 'يناير',
        2 => 'فبراير',
        3 => 'مارس',
        4 => 'أبريل',
        5 => 'مايو',
        6 => 'يونيو',
        7 => 'يوليو',
        8 => 'أغسطس',
        9 => 'سبتمبر',
        10 => 'أكتوبر',
        11 => 'نوفمبر',
        12 => 'ديسمبر',
    ][$month];
}

function buildTeams(array $employeeRows, array $settingsTeams, array &$issues): array
{
    $teams = [];

    foreach ($settingsTeams as $team) {
        $teams[$team]['source'] = 'settings';
        $teams[$team]['notes'] = 'Settings sheet name; looks like a training-group/age category rather than a payroll department.';
    }

    foreach ($employeeRows as $row) {
        $team = $row['team'];

        if ($team === '') {
            continue;
        }

        if (isset($teams[$team])) {
            $teams[$team]['source'] = 'settings + payroll';
            $teams[$team]['notes'] = 'Used by both the settings sheet and the monthly payroll sheets.';
        } else {
            $teams[$team]['source'] = 'payroll';
            $teams[$team]['notes'] = 'Payroll department/role.';
        }
    }

    ksort($teams, SORT_STRING);

    $rows = [];

    foreach ($teams as $team => $data) {
        $rows[] = [
            'team_name' => $team,
            'source' => $data['source'],
            'notes' => $data['notes'],
        ];
    }

    return $rows;
}

function suggestedTeam(string $groupName): string
{
    if (str_contains($groupName, 'ايروبيك') || str_contains($groupName, 'إيروبيك')) {
        return 'إيروبيك بنات';
    }

    if (str_contains($groupName, 'ولاد')) {
        return 'فني ولاد';
    }

    if (str_contains($groupName, 'بنات')) {
        return 'فني بنات';
    }

    if (str_contains($groupName, 'فتنس')) {
        return 'فتنس';
    }

    if (str_contains($groupName, 'صباحية')) {
        return 'صباحية';
    }

    if (str_contains($groupName, 'منازلات')) {
        return 'منازلات';
    }

    return '';
}

function summaryRow(string $metric, $top, $bottom, $cleaned, string $notes): array
{
    return [
        'metric' => $metric,
        'top_summary_value' => $top === null ? '' : money($top),
        'bottom_total_value' => $bottom === null ? '' : money($bottom),
        'cleaned_value' => money($cleaned),
        'top_minus_cleaned' => $top === null ? '' : money($top - $cleaned),
        'bottom_minus_cleaned' => $bottom === null ? '' : money($bottom - $cleaned),
        'notes' => $notes,
    ];
}

function writeCsv(string $path, array $headers, array $rows): int
{
    $handle = fopen($path, 'wb');

    if ($handle === false) {
        throw new RuntimeException("Unable to write CSV: {$path}");
    }

    fputcsv($handle, $headers, ',', '"', '');

    foreach ($rows as $row) {
        $line = [];

        foreach ($headers as $header) {
            $line[] = $row[$header] ?? '';
        }

        fputcsv($handle, $line, ',', '"', '');
    }

    fclose($handle);

    return count($rows);
}

function buildReport(array $summary, array $inventory, array $payroll): string
{
    $lines = [];
    $lines[] = '# Source Spreadsheet Cleaning Report';
    $lines[] = '';
    $lines[] = 'Generated from the two source workbooks. This report is intentionally kept with the cleaned outputs so Phase 5.2 importers can make explicit decisions.';
    $lines[] = '';
    $lines[] = '## Output files';
    $lines[] = '';

    foreach ($summary['counts'] as $name => $count) {
        $lines[] = "- `{$name}`: {$count} rows";
    }

    $lines[] = '';
    $lines[] = '## Inventory workbook';
    $lines[] = '';
    $lines[] = '- Sheet title: `'.$inventory['meta']['sheet_title'].'`';
    $lines[] = '- Period: `'.$inventory['meta']['period'].'`';
    $lines[] = '- Group rows: '.$inventory['meta']['group_rows'];
    $lines[] = '- Daily rows: '.$inventory['meta']['daily_rows'];
    $lines[] = '- Group net paid total: '.money($inventory['meta']['group_totals']['net_paid_total']);
    $lines[] = '- Daily subscription total: '.money($inventory['meta']['daily_totals']['daily_subscriptions']);
    $lines[] = '- Corrected cash net including private: '.money($inventory['meta']['net_including_private']);
    $lines[] = '- Source top net income: '.money($inventory['meta']['top_summary']['net_income']);
    $lines[] = '- Top net recomputed with top components: '.money($inventory['meta']['top_net_recomputed']);
    $lines[] = '';
    $lines[] = '### Inventory issues';
    $lines[] = '';

    foreach ($summary['issues'] as $issue) {
        if (str_contains($issue, 'Inventory')) {
            $lines[] = '- '.$issue;
        }
    }

    $lines[] = '';
    $lines[] = '## Payroll workbook';
    $lines[] = '';
    $lines[] = '- Employee payroll rows: '.$payroll['meta']['employee_rows'];
    $lines[] = '- Owner/non-payroll rows: '.$payroll['meta']['owner_rows'];
    $lines[] = '- Unique staff: '.$payroll['meta']['staff_count'];
    $lines[] = '- Job grades: '.$payroll['meta']['job_grades'];
    $lines[] = '- Teams: '.$payroll['meta']['teams'];
    $lines[] = '';
    $lines[] = '### Monthly totals';
    $lines[] = '';
    $lines[] = '| Month | Source base | Cleaned base | Source additions | Cleaned additions | Source deductions | Cleaned deductions | Source net | Cleaned net | Net diff |';
    $lines[] = '|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|';

    foreach ($payroll['totals'] as $total) {
        $lines[] = '| '.$total['month'].' | '.$total['source_base_total'].' | '.$total['cleaned_base_total'].' | '.$total['source_additions_total'].' | '.$total['cleaned_additions_total'].' | '.$total['source_deductions_total'].' | '.$total['cleaned_deductions_total'].' | '.$total['source_net_total'].' | '.$total['cleaned_net_total'].' | '.$total['net_difference'].' |';
    }

    $lines[] = '';
    $lines[] = '### Payroll issues';
    $lines[] = '';

    foreach ($summary['issues'] as $issue) {
        if (! str_contains($issue, 'Inventory')) {
            $lines[] = '- '.$issue;
        }
    }

    $lines[] = '';
    $lines[] = '## Import guidance for Phase 5.2';
    $lines[] = '';
    $lines[] = '- Do not create per-player subscriptions from the inventory workbook: it only contains group-level counts and totals.';
    $lines[] = '- Import `inventory_groups_2026_07.csv` into training groups or a staging/reconciliation table, not directly into `subscriptions`.';
    $lines[] = '- Treat the opening balance and arrears rows as separate cash entries; they are not ordinary daily subscriptions.';
    $lines[] = '- Use `payroll_items_2026.csv` for employee payroll items. Use `owner_drawings_2026.csv` separately for Dr. Mahmoud/owner cafeteria and advances.';
    $lines[] = '- Use `staff_roster_2026.csv` to create staff records, then map payroll items by `staff_key`.';
    $lines[] = '- Review the June duplicate admin row (`عبد الرحمن (إداري 2)`) before importing; it is preserved to avoid silently changing totals.';
    $lines[] = '- Review September and October base totals: the source base totals exclude rows (650 and 1,365) while the source net totals include them. The cleaned base totals include those rows.';
    $lines[] = '- Review July addition row with 2,000 total additions but no component split; `other_additions` was filled from the total.';
    $lines[] = '- Review payroll indicator labels that say “مؤشرات شهر مايو” on non-May sheets; they are captured in the monthly issues above.';
    $lines[] = '- Map payroll departments (إداري، إيروبيك بنات، فني بنات، فني ولاد، مساعد، كاراتيه، كيك بوكس، فني انسات) separately from training groups/age categories.';
    $lines[] = '';

    return implode(PHP_EOL, $lines);
}

function cell(array $rows, int $row, string $column)
{
    $index = Coordinate::columnIndexFromString($column) - 1;

    return $rows[$row - 1][$index] ?? null;
}

function excelDate($value): string
{
    if ($value === null || $value === '') {
        return '';
    }

    if (! is_numeric($value)) {
        return '';
    }

    try {
        return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
    } catch (Throwable) {
        return '';
    }
}

function numberOrNull($value): ?float
{
    if ($value === null || $value === '') {
        return null;
    }

    if (is_numeric($value)) {
        return (float) $value;
    }

    $value = str_replace([',', ' '], '', (string) $value);

    return is_numeric($value) ? (float) $value : null;
}

function numberOrZero($value): float
{
    return numberOrNull($value) ?? 0.0;
}

function money($value): string
{
    return number_format((float) $value, 2, '.', '');
}

function text($value): string
{
    return trim(preg_replace('/\s+/u', ' ', (string) $value));
}
