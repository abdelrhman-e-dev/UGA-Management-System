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

            if ($payroll->status === PayrollStatus::Approved) {
                return $payroll;
            }

            $monthDays = Carbon::create($year, $month, 1)->daysInMonth;

            Staff::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->each(function (Staff $staff) use ($payroll, $monthDays): void {
                    $payroll->items()->firstOrCreate(
                        ['staff_id' => $staff->id],
                        [
                            'base_salary' => $staff->base_salary,
                            'month_days' => $monthDays,
                            'attended_days' => $monthDays,
                            'absence_days' => 0,
                            'net_salary' => $staff->base_salary,
                        ],
                    );
                });

            return $payroll->load('items');
        });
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
