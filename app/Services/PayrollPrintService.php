<?php

namespace App\Services;

use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Support\Months;

class PayrollPrintService
{
    public const EMPLOYEE_FIELD = 'staff_name';

    public function fields(): array
    {
        return [
            self::EMPLOYEE_FIELD => [
                'label' => 'الموظف',
                'group' => 'employee',
                'type' => 'text',
                'default' => true,
                'locked' => true,
            ],
            'base_salary' => [
                'label' => 'الراتب الأساسي',
                'group' => 'earnings',
                'type' => 'money',
                'default' => true,
                'locked' => false,
            ],
            'bonus' => [
                'label' => 'المكافآت',
                'group' => 'earnings',
                'type' => 'money',
                'default' => true,
                'locked' => false,
            ],
            'other_additions' => [
                'label' => 'إضافات أخرى',
                'group' => 'earnings',
                'type' => 'money',
                'default' => true,
                'locked' => false,
            ],
            'gross_salary' => [
                'label' => 'إجمالي المستحقات',
                'group' => 'earnings',
                'type' => 'money',
                'default' => true,
                'locked' => false,
            ],
            'advances' => [
                'label' => 'السلف المخصومة',
                'group' => 'advances',
                'type' => 'money',
                'default' => true,
                'locked' => false,
            ],
            'advance_carry_in' => [
                'label' => 'مرحّل من السابق',
                'group' => 'advances',
                'type' => 'money',
                'default' => false,
                'locked' => false,
            ],
            'advance_carry_out' => [
                'label' => 'مرحّل للشهر التالي',
                'group' => 'advances',
                'type' => 'money',
                'default' => false,
                'locked' => false,
            ],
            'cafeteria_deduction' => [
                'label' => 'الكافتيريا',
                'group' => 'deductions',
                'type' => 'money',
                'default' => false,
                'locked' => false,
            ],
            'absence_days' => [
                'label' => 'أيام الغياب',
                'group' => 'deductions',
                'type' => 'integer',
                'default' => false,
                'locked' => false,
            ],
            'absence_deduction' => [
                'label' => 'خصم الغياب',
                'group' => 'deductions',
                'type' => 'money',
                'default' => false,
                'locked' => false,
            ],
            'other_deductions' => [
                'label' => 'خصومات أخرى',
                'group' => 'deductions',
                'type' => 'money',
                'default' => false,
                'locked' => false,
            ],
            'deductions_total' => [
                'label' => 'إجمالي الخصومات',
                'group' => 'deductions',
                'type' => 'money',
                'default' => true,
                'locked' => false,
            ],
            'net_salary' => [
                'label' => 'صافي الراتب',
                'group' => 'net',
                'type' => 'money',
                'default' => true,
                'locked' => false,
            ],
            'notes' => [
                'label' => 'ملاحظات',
                'group' => 'net',
                'type' => 'text',
                'default' => false,
                'locked' => false,
            ],
        ];
    }

    public function fieldGroups(): array
    {
        return [
            'employee' => 'بيانات الموظف',
            'earnings' => 'المستحقات',
            'advances' => 'السلف',
            'deductions' => 'الخصومات',
            'net' => 'الصافي والملاحظات',
        ];
    }

    public function defaultFields(): array
    {
        return array_keys(array_filter(
            $this->fields(),
            fn (array $field): bool => $field['default'],
        ));
    }

    public function resolveFields(mixed $requested, bool $submitted): array
    {
        $validFields = array_keys($this->fields());

        if (is_string($requested)) {
            $requested = explode(',', $requested);
        }

        if (! is_array($requested)) {
            $requested = [];
        }

        $requested = array_values(array_filter(
            $requested,
            fn (mixed $field): bool => is_string($field),
        ));

        $selected = $submitted
            ? array_values(array_intersect($validFields, $requested))
            : $this->defaultFields();

        if (! in_array(self::EMPLOYEE_FIELD, $selected, true)) {
            $selected[] = self::EMPLOYEE_FIELD;
        }

        return array_values(array_filter(
            $validFields,
            fn (string $field): bool => in_array($field, $selected, true),
        ));
    }

    public function build(Payroll $payroll, array $selectedFields): array
    {
        $payroll->loadMissing('items.staff');

        $definitions = $this->fields();
        $selectedFields = $this->resolveFields($selectedFields, true);
        $columns = array_intersect_key($definitions, array_flip($selectedFields));
        $items = $payroll->items
            ->sortBy(fn (PayrollItem $item): string => $item->staff?->name ?? '')
            ->values();

        $rows = [];
        $sums = [
            'base_salary' => 0.0,
            'bonus' => 0.0,
            'other_additions' => 0.0,
            'gross_salary' => 0.0,
            'advances' => 0.0,
            'advance_carry_in' => 0.0,
            'advance_carry_out' => 0.0,
            'cafeteria_deduction' => 0.0,
            'absence_days' => 0,
            'absence_deduction' => 0.0,
            'other_deductions' => 0.0,
            'deductions_total' => 0.0,
            'net_salary' => 0.0,
        ];

        foreach ($items as $item) {
            $grossSalary = round(
                (float) $item->base_salary
                + (float) $item->bonus
                + (float) $item->other_additions,
                2,
            );
            $deductionsTotal = round(
                (float) $item->advances
                + (float) $item->cafeteria_deduction
                + (float) $item->absence_deduction
                + (float) $item->other_deductions,
                2,
            );

            $row = [
                self::EMPLOYEE_FIELD => $item->staff?->name ?? '—',
                'base_salary' => round((float) $item->base_salary, 2),
                'bonus' => round((float) $item->bonus, 2),
                'other_additions' => round((float) $item->other_additions, 2),
                'gross_salary' => $grossSalary,
                'advances' => round((float) $item->advances, 2),
                'advance_carry_in' => round((float) $item->advance_carry_in, 2),
                'advance_carry_out' => round((float) $item->advance_carry_out, 2),
                'cafeteria_deduction' => round((float) $item->cafeteria_deduction, 2),
                'absence_days' => (int) $item->absence_days,
                'absence_deduction' => round((float) $item->absence_deduction, 2),
                'other_deductions' => round((float) $item->other_deductions, 2),
                'deductions_total' => $deductionsTotal,
                'net_salary' => round((float) $item->net_salary, 2),
                'notes' => filled($item->notes) ? $item->notes : '—',
            ];

            $rows[] = $row;

            foreach ($sums as $key => $sum) {
                $sums[$key] = round($sum + (float) $row[$key], 2);
            }
        }

        $totals = [];

        foreach ($columns as $key => $field) {
            $totals[$key] = match ($field['type']) {
                'money' => $sums[$key] ?? 0.0,
                'integer' => (int) ($sums[$key] ?? 0),
                default => null,
            };
        }

        $monthLabel = Months::options()[$payroll->month] ?? (string) $payroll->month;

        return [
            'payroll' => $payroll,
            'title' => 'كشف مرتبات '.$monthLabel.' '.$payroll->year,
            'monthLabel' => $monthLabel,
            'fieldDefinitions' => $definitions,
            'fieldGroups' => $this->fieldGroups(),
            'selectedFields' => array_keys($columns),
            'columns' => $columns,
            'rows' => $rows,
            'totals' => $totals,
            'summary' => app(PayrollService::class)->monthSummary($payroll->year, $payroll->month),
            'defaultFields' => $this->defaultFields(),
        ];
    }
}
