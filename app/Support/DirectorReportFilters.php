<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DirectorReportFilters
{
    public function __construct(
        public readonly int $year,
        public readonly int $month,
        public readonly int $compareYear,
        public readonly int $compareMonth,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $year = self::clampYear(self::queryInt($request, 'year', now()->year));
        $month = self::clampMonth(self::queryInt($request, 'month', now()->month));
        $previous = self::previousMonth($year, $month);

        return new self(
            $year,
            $month,
            self::clampYear(self::queryInt($request, 'compare_year', $previous['year'])),
            self::clampMonth(self::queryInt($request, 'compare_month', $previous['month'])),
        );
    }

    public static function yearOptions(): array
    {
        return range(2000, now()->year + 1);
    }

    private static function queryInt(Request $request, string $key, int $default): int
    {
        $value = $request->input($key, $default);

        return is_numeric($value) ? (int) $value : $default;
    }

    private static function clampYear(int $year): int
    {
        return max(2000, min(now()->year + 1, $year));
    }

    private static function clampMonth(int $month): int
    {
        return max(1, min(12, $month));
    }

    private static function previousMonth(int $year, int $month): array
    {
        $date = Carbon::create($year, $month, 1)->subMonthNoOverflow();

        return [
            'year' => $date->year,
            'month' => $date->month,
        ];
    }
}
