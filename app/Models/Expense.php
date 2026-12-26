<?php

namespace App\Models;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Services\PayrollService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

#[Fillable(['category', 'amount', 'payment_method', 'expense_date', 'target_year', 'target_month', 'description', 'payroll_id', 'staff_id'])]
class Expense extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'category' => ExpenseCategory::class,
            'amount' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
            'expense_date' => 'date',
            'target_year' => 'integer',
            'target_month' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Expense $expense): void {
            $service = app(PayrollService::class);

            foreach (self::advancePeriods($expense) as [$year, $month]) {
                if ($service->isMonthApproved($year, $month)) {
                    throw ValidationException::withMessages([
                        'target_month' => 'لا يمكن إضافة أو تعديل مصروف سلف لشهر تم اعتماد كشف مرتباته.',
                    ]);
                }
            }
        });

        static::deleting(function (Expense $expense): void {
            $service = app(PayrollService::class);

            foreach (self::advancePeriods($expense) as [$year, $month]) {
                if ($service->isMonthApproved($year, $month)) {
                    throw ValidationException::withMessages([
                        'target_month' => 'لا يمكن حذف مصروف سلف من شهر تم اعتماد كشف مرتباته.',
                    ]);
                }
            }
        });

        static::saved(function (Expense $expense): void {
            $periods = self::advancePeriods($expense);

            if ($periods !== []) {
                app(PayrollService::class)->syncAutomaticAdvancesForPeriods($periods);
            }
        });

        static::deleted(function (Expense $expense): void {
            $periods = self::advancePeriods($expense);

            if ($periods !== []) {
                app(PayrollService::class)->syncAutomaticAdvancesForPeriods($periods);
            }
        });
    }

    private static function advancePeriods(Expense $expense): array
    {
        $periods = [];
        $originalCategory = ExpenseCategory::tryFrom((string) $expense->getRawOriginal('category'));

        if ($expense->category === ExpenseCategory::Advances && $expense->staff_id) {
            $periods[] = [$expense->resolvedTargetYear(), $expense->resolvedTargetMonth()];
        }

        $originalStaffId = $expense->getRawOriginal('staff_id');

        if ($originalCategory === ExpenseCategory::Advances && $originalStaffId) {
            $originalYear = $expense->getRawOriginal('target_year');
            $originalMonth = $expense->getRawOriginal('target_month');

            if ($originalYear && $originalMonth) {
                $periods[] = [(int) $originalYear, (int) $originalMonth];
            } elseif ($originalDate = $expense->getRawOriginal('expense_date')) {
                $date = Carbon::parse($originalDate);
                $periods[] = [$date->year, $date->month];
            }
        }

        return $periods;
    }

    public function scopeForTargetMonth(Builder $query, int $year, int $month): Builder
    {
        return $query->where(function (Builder $query) use ($year, $month): void {
            $query->where(function (Builder $query) use ($year, $month): void {
                $query->where('target_year', $year)
                    ->where('target_month', $month);
            })->orWhere(function (Builder $query) use ($year, $month): void {
                $query->whereNull('target_year')
                    ->whereNull('target_month')
                    ->whereYear('expense_date', $year)
                    ->whereMonth('expense_date', $month);
            });
        });
    }

    public function scopeForTargetYear(Builder $query, int $year): Builder
    {
        return $query->where(function (Builder $query) use ($year): void {
            $query->where('target_year', $year)
                ->orWhere(function (Builder $query) use ($year): void {
                    $query->whereNull('target_year')
                        ->whereNull('target_month')
                        ->whereYear('expense_date', $year);
                });
        });
    }

    public function resolvedTargetYear(): int
    {
        return $this->target_year ?? $this->expense_date->year;
    }

    public function resolvedTargetMonth(): int
    {
        return $this->target_month ?? $this->expense_date->month;
    }

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }
}
