<?php

namespace App\Services;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Enums\PayrollStatus;
use App\Enums\RevenueType;
use App\Models\Expense;
use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Models\Revenue;
use App\Models\Staff;
use App\Support\Months;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    public function absenceDays(int $monthDays, int $attendedDays): int
    {
        return max(0, $monthDays - $attendedDays);
    }

    public function absenceDeduction(float $baseSalary, int $monthDays, int $absenceDays): float
    {
        if ($monthDays <= 0 || $absenceDays <= 0) {
            return 0.0;
        }

        return round($baseSalary / $monthDays * $absenceDays, 2);
    }

    public function netSalary(array $components): float
    {
        return round(
            (float) ($components['base_salary'] ?? 0)
            + (float) ($components['bonus'] ?? 0)
            + (float) ($components['other_additions'] ?? 0)
            - (float) ($components['advances'] ?? 0)
            - (float) ($components['cafeteria_deduction'] ?? 0)
            - (float) ($components['absence_deduction'] ?? 0)
            - (float) ($components['other_deductions'] ?? 0),
            2,
        );
    }

    public function isMonthApproved(int $year, int $month): bool
    {
        return Payroll::query()
            ->where('year', $year)
            ->where('month', $month)
            ->where('status', PayrollStatus::Approved)
            ->exists();
    }

    public function monthSummary(int $year, int $month): array
    {
        $payroll = Payroll::query()
            ->where('year', $year)
            ->where('month', $month)
            ->first();

        if (! $payroll) {
            return [
                'exists' => false,
                'status' => 'لا يوجد كشف',
                'status_value' => null,
                'items_count' => 0,
                'gross_total' => 0.0,
                'base_total' => 0.0,
                'bonus_total' => 0.0,
                'additions_total' => 0.0,
                'advances_total' => 0.0,
                'deductions_total' => 0.0,
                'net_total' => 0.0,
            ];
        }

        $items = $payroll->items()->get([
            'base_salary',
            'bonus',
            'other_additions',
            'advances',
            'cafeteria_deduction',
            'absence_deduction',
            'other_deductions',
            'net_salary',
        ]);

        $baseTotal = (float) $items->sum('base_salary');
        $bonusTotal = (float) $items->sum('bonus');
        $additionsTotal = (float) $items->sum('other_additions');
        $advancesTotal = (float) $items->sum('advances');

        return [
            'exists' => true,
            'status' => $payroll->status->getLabel(),
            'status_value' => $payroll->status->value,
            'items_count' => $items->count(),
            'gross_total' => round($baseTotal + $bonusTotal + $additionsTotal, 2),
            'base_total' => round($baseTotal, 2),
            'bonus_total' => round($bonusTotal, 2),
            'additions_total' => round($additionsTotal, 2),
            'advances_total' => round($advancesTotal, 2),
            'deductions_total' => round(
                $advancesTotal
                + (float) $items->sum('cafeteria_deduction')
                + (float) $items->sum('absence_deduction')
                + (float) $items->sum('other_deductions'),
                2,
            ),
            'net_total' => round((float) $items->sum('net_salary'), 2),
        ];
    }

    public function staffStatement(Staff $staff, int $fromYear, int $fromMonth, int $toYear, int $toMonth): array
    {
        $rows = PayrollItem::query()
            ->where('staff_id', $staff->id)
            ->whereHas('payroll', function ($query) use ($fromYear, $fromMonth, $toYear, $toMonth): void {
                $query->where(function ($query) use ($fromYear, $fromMonth): void {
                    $query->where('year', '>', $fromYear)
                        ->orWhere(function ($query) use ($fromYear, $fromMonth): void {
                            $query->where('year', $fromYear)->where('month', '>=', $fromMonth);
                        });
                })->where(function ($query) use ($toYear, $toMonth): void {
                    $query->where('year', '<', $toYear)
                        ->orWhere(function ($query) use ($toYear, $toMonth): void {
                            $query->where('year', $toYear)->where('month', '<=', $toMonth);
                        });
                });
            })
            ->with('payroll')
            ->get()
            ->sortBy(fn (PayrollItem $item): int => ($item->payroll->year * 100) + $item->payroll->month)
            ->values()
            ->map(function (PayrollItem $item): array {
                $gross = round(
                    (float) $item->base_salary + (float) $item->bonus + (float) $item->other_additions,
                    2,
                );
                $deductions = round(
                    (float) $item->advances
                    + (float) $item->cafeteria_deduction
                    + (float) $item->absence_deduction
                    + (float) $item->other_deductions,
                    2,
                );

                return [
                    'year' => $item->payroll->year,
                    'month' => $item->payroll->month,
                    'period' => sprintf('%04d-%02d', $item->payroll->year, $item->payroll->month),
                    'period_label' => Months::options()[$item->payroll->month].' '.$item->payroll->year,
                    'status' => $item->payroll->status->value,
                    'status_label' => $item->payroll->status->getLabel(),
                    'approved_at' => $item->payroll->approved_at,
                    'base_salary' => round((float) $item->base_salary, 2),
                    'bonus' => round((float) $item->bonus, 2),
                    'other_additions' => round((float) $item->other_additions, 2),
                    'gross_salary' => $gross,
                    'advances' => round((float) $item->advances, 2),
                    'advance_carry_in' => round((float) $item->advance_carry_in, 2),
                    'advance_carry_out' => round((float) $item->advance_carry_out, 2),
                    'cafeteria_deduction' => round((float) $item->cafeteria_deduction, 2),
                    'absence_deduction' => round((float) $item->absence_deduction, 2),
                    'other_deductions' => round((float) $item->other_deductions, 2),
                    'deductions_total' => $deductions,
                    'net_salary' => round((float) $item->net_salary, 2),
                ];
            });

        return [
            'staff' => $staff,
            'from_year' => $fromYear,
            'from_month' => $fromMonth,
            'to_year' => $toYear,
            'to_month' => $toMonth,
            'from_label' => Months::options()[$fromMonth].' '.$fromYear,
            'to_label' => Months::options()[$toMonth].' '.$toYear,
            'rows' => $rows->all(),
            'totals' => [
                'items_count' => $rows->count(),
                'base_total' => round((float) $rows->sum('base_salary'), 2),
                'bonus_total' => round((float) $rows->sum('bonus'), 2),
                'additions_total' => round((float) $rows->sum('other_additions'), 2),
                'gross_total' => round((float) $rows->sum('gross_salary'), 2),
                'advances_total' => round((float) $rows->sum('advances'), 2),
                'deductions_total' => round((float) $rows->sum('deductions_total'), 2),
                'net_total' => round((float) $rows->sum('net_salary'), 2),
            ],
        ];
    }

    public function syncAutomaticAdvancesForMonth(int $year, int $month): void
    {
        $payroll = Payroll::query()
            ->where('year', $year)
            ->where('month', $month)
            ->first();

        if (! $payroll || $payroll->status !== PayrollStatus::Draft) {
            return;
        }

        $this->syncAutomaticAdvancesForDraft($payroll);
    }

    public function syncAutomaticAdvancesForPeriods(array $periods): void
    {
        $periods = collect($periods)
            ->filter(fn (array $period): bool => isset($period[0], $period[1]))
            ->unique(fn (array $period): string => $period[0].'-'.$period[1])
            ->sortBy(fn (array $period): int => ((int) $period[0] * 100) + (int) $period[1]);

        foreach ($periods as $period) {
            $payroll = Payroll::query()
                ->where('year', (int) $period[0])
                ->where('month', (int) $period[1])
                ->where('status', PayrollStatus::Draft)
                ->first();

            if ($payroll) {
                $this->syncAutomaticAdvancesForDraft($payroll);

                return;
            }
        }
    }

    public function syncAutomaticAdvancesForDraft(Payroll $payroll): void
    {
        DB::transaction(function () use ($payroll): void {
            $locked = Payroll::query()
                ->whereKey($payroll->getKey())
                ->lockForUpdate()
                ->first();

            if (! $locked || $locked->status !== PayrollStatus::Draft) {
                return;
            }

            $this->syncOpenAdvanceChain($locked);
        });
    }

    public function recalculateItem(PayrollItem $item): PayrollItem
    {
        $item->absence_deduction = $this->absenceDeduction(
            (float) $item->base_salary,
            $item->month_days,
            $item->absence_days,
        );

        $item->net_salary = $this->netSalary([
            'base_salary' => $item->base_salary,
            'bonus' => $item->bonus,
            'other_additions' => $item->other_additions,
            'advances' => $item->advances,
            'cafeteria_deduction' => $item->cafeteria_deduction,
            'absence_deduction' => $item->absence_deduction,
            'other_deductions' => $item->other_deductions,
        ]);

        $item->save();

        return $item;
    }

    public function generate(int $year, int $month): Payroll
    {
        return DB::transaction(function () use ($year, $month) {
            $payroll = Payroll::firstOrCreate(
                ['year' => $year, 'month' => $month],
                ['status' => PayrollStatus::Draft],
            );

            $this->syncEligibleStaff($payroll);

            return $payroll->load('items');
        });
    }

    public function syncEligibleStaff(Payroll $payroll): int
    {
        return DB::transaction(function () use ($payroll): int {
            $locked = Payroll::query()
                ->whereKey($payroll->getKey())
                ->lockForUpdate()
                ->first();

            if (! $locked) {
                return 0;
            }

            $monthDays = Carbon::create($locked->year, $locked->month, 1)->daysInMonth;
            $added = 0;

            Staff::query()
                ->payrollEligible()
                ->orderBy('name')
                ->each(function (Staff $staff) use ($locked, $monthDays, &$added): void {
                    $item = $locked->items()->firstOrCreate(
                        ['staff_id' => $staff->id],
                        [
                            'base_salary' => $staff->base_salary,
                            'month_days' => $monthDays,
                            'attended_days' => $monthDays,
                            'absence_days' => 0,
                            'net_salary' => $staff->base_salary,
                        ],
                    );

                    if ($item->wasRecentlyCreated) {
                        $added++;
                    }
                });

            if ($locked->status === PayrollStatus::Approved) {
                if ($added > 0) {
                    $this->syncPostings($locked);
                }
            } else {
                $this->syncOpenAdvanceChain($locked);
            }

            return $added;
        });
    }

    public function syncCurrentMonthForStaff(Staff $staff): int
    {
        if (
            ! $staff->is_active
            || $staff->exclude_from_payroll
            || (float) $staff->base_salary <= 0
        ) {
            return 0;
        }

        $payroll = Payroll::query()
            ->where('year', now()->year)
            ->where('month', now()->month)
            ->first();

        if (! $payroll) {
            return 0;
        }

        return $this->syncEligibleStaff($payroll);
    }

    public function approve(Payroll $payroll): Payroll
    {
        return DB::transaction(function () use ($payroll) {
            $payroll = Payroll::query()
                ->whereKey($payroll->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($payroll->status === PayrollStatus::Approved) {
                return $payroll;
            }

            $this->syncOpenAdvanceChain($payroll);

            $payroll->update([
                'status' => PayrollStatus::Approved,
                'approved_at' => now(),
            ]);

            $this->syncPostings($payroll);

            return $payroll->refresh();
        });
    }

    public function syncApprovedPostings(Payroll $payroll): void
    {
        DB::transaction(function () use ($payroll): void {
            $payroll = Payroll::query()
                ->whereKey($payroll->getKey())
                ->lockForUpdate()
                ->first();

            if (! $payroll || $payroll->status !== PayrollStatus::Approved) {
                return;
            }

            $this->syncPostings($payroll);
        });
    }

    private function syncPostings(Payroll $payroll): void
    {
        $items = $payroll->items()->get(['net_salary', 'cafeteria_deduction']);
        $netTotal = $this->sumMoney($items->pluck('net_salary'));
        $cafeteriaTotal = $this->sumMoney($items->pluck('cafeteria_deduction'));

        $postingDate = Carbon::create($payroll->year, $payroll->month, 1)
            ->endOfMonth()
            ->toDateString();

        Expense::updateOrCreate(
            ['payroll_id' => $payroll->id],
            [
                'category' => ExpenseCategory::Salaries,
                'amount' => $netTotal,
                'payment_method' => PaymentMethod::Cash,
                'expense_date' => $postingDate,
                'target_year' => $payroll->year,
                'target_month' => $payroll->month,
                'description' => $this->postingDescription($payroll, 'رواتب'),
            ],
        );

        $this->syncCafeteriaRevenue($payroll, $cafeteriaTotal, $postingDate);
    }

    private function syncCafeteriaRevenue(Payroll $payroll, string $cafeteriaTotal, string $postingDate): void
    {
        $description = $this->postingDescription($payroll, 'مسحوبات الكافيتريا من المرتبات');

        $revenue = Revenue::query()
            ->where('payroll_id', $payroll->id)
            ->first();

        if (! $revenue) {
            $revenue = Revenue::query()
                ->whereNull('payroll_id')
                ->where('type', RevenueType::Cafeteria)
                ->where('notes', $description)
                ->first();
        }

        if (bccomp($cafeteriaTotal, '0.00', 2) !== 1) {
            $revenue?->delete();

            return;
        }

        $attributes = [
            'type' => RevenueType::Cafeteria,
            'payroll_id' => $payroll->id,
            'amount' => $cafeteriaTotal,
            'payment_method' => PaymentMethod::Cash,
            'revenue_date' => $postingDate,
            'notes' => $description,
        ];

        if ($revenue) {
            $revenue->update($attributes);
        } else {
            Revenue::create($attributes);
        }
    }

    private function syncOpenAdvanceChain(Payroll $payroll): void
    {
        $current = $payroll;

        while ($current && $current->status === PayrollStatus::Draft) {
            $this->applyAutomaticAdvances($current);

            $year = $current->year;
            $month = $current->month;

            $current = Payroll::query()
                ->where(function ($query) use ($year, $month): void {
                    $query->where('year', '>', $year)
                        ->orWhere(function ($query) use ($year, $month): void {
                            $query->where('year', $year)->where('month', '>', $month);
                        });
                })
                ->orderBy('year')
                ->orderBy('month')
                ->first();
        }
    }

    private function applyAutomaticAdvances(Payroll $payroll): void
    {
        if ($payroll->status !== PayrollStatus::Draft) {
            return;
        }

        $expenses = Expense::query()
            ->forTargetMonth($payroll->year, $payroll->month)
            ->where('category', ExpenseCategory::Advances)
            ->whereNotNull('staff_id')
            ->selectRaw('staff_id, SUM(amount) as total')
            ->groupBy('staff_id')
            ->pluck('total', 'staff_id')
            ->map(fn ($total): float => round((float) $total, 2));

        foreach ($payroll->items()->get() as $item) {
            $carryIn = $this->previousAdvanceCarry($item, $payroll);
            $newAdvances = $expenses[(int) $item->staff_id] ?? 0.0;
            $due = round($carryIn + (float) $newAdvances, 2);

            if ($due <= 0) {
                if (! $item->advances_auto) {
                    continue;
                }

                $item->forceFill([
                    'advances' => 0,
                    'advances_auto' => false,
                    'advance_carry_in' => 0,
                    'advance_carry_out' => 0,
                    'net_salary' => $this->netSalary([
                        'base_salary' => $item->base_salary,
                        'bonus' => $item->bonus,
                        'other_additions' => $item->other_additions,
                        'advances' => 0,
                        'cafeteria_deduction' => $item->cafeteria_deduction,
                        'absence_deduction' => $item->absence_deduction,
                        'other_deductions' => $item->other_deductions,
                    ]),
                ])->save();

                continue;
            }

            $available = max(0.0, round(
                (float) $item->base_salary
                + (float) $item->bonus
                + (float) $item->other_additions
                - (float) $item->cafeteria_deduction
                - (float) $item->absence_deduction
                - (float) $item->other_deductions,
                2,
            ));

            $deducted = round(min($due, $available), 2);
            $carryOut = round($due - $deducted, 2);

            $item->forceFill([
                'advances' => $deducted,
                'advances_auto' => true,
                'advance_carry_in' => $carryIn,
                'advance_carry_out' => $carryOut,
                'net_salary' => round($available - $deducted, 2),
            ])->save();
        }
    }

    private function previousAdvanceCarry(PayrollItem $item, Payroll $payroll): float
    {
        $carry = PayrollItem::query()
            ->join('payrolls', 'payrolls.id', '=', 'payroll_items.payroll_id')
            ->where('payroll_items.staff_id', $item->staff_id)
            ->where(function ($query) use ($payroll): void {
                $query->where('payrolls.year', '<', $payroll->year)
                    ->orWhere(function ($query) use ($payroll): void {
                        $query->where('payrolls.year', $payroll->year)
                            ->where('payrolls.month', '<', $payroll->month);
                    });
            })
            ->orderByDesc('payrolls.year')
            ->orderByDesc('payrolls.month')
            ->value('payroll_items.advance_carry_out');

        return round((float) $carry, 2);
    }

    private function sumMoney(Collection $values): string
    {
        return $values->reduce(
            fn (string $carry, mixed $value): string => bcadd($carry, (string) $value, 2),
            '0.00',
        );
    }

    private function postingDescription(Payroll $payroll, string $prefix): string
    {
        return $prefix.' '.Months::options()[$payroll->month].' '.$payroll->year;
    }
}
