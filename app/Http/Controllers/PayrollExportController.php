<?php

namespace App\Http\Controllers;

use App\Models\Payroll;
use App\Models\Staff;
use App\Services\PayrollExportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PayrollExportController extends Controller
{
    public function payrollPdf(Payroll $payroll, PayrollExportService $exportService): Response
    {
        return $this->download(
            $exportService->payrollPdf($payroll),
            sprintf('payroll-%d-%02d.pdf', $payroll->year, $payroll->month),
            'application/pdf',
        );
    }

    public function payrollExcel(Payroll $payroll, PayrollExportService $exportService): Response
    {
        return $this->download(
            $exportService->payrollExcel($payroll),
            sprintf('payroll-%d-%02d.xlsx', $payroll->year, $payroll->month),
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        );
    }

    public function statementPdf(
        Request $request,
        Staff $staff,
        PayrollExportService $exportService,
    ): Response {
        [$fromYear, $fromMonth, $toYear, $toMonth] = $this->statementPeriod($request);

        return $this->download(
            $exportService->staffStatementPdf($staff, $fromYear, $fromMonth, $toYear, $toMonth),
            sprintf(
                'staff-statement-%d-%d-%02d-to-%d-%02d.pdf',
                $staff->id,
                $fromYear,
                $fromMonth,
                $toYear,
                $toMonth,
            ),
            'application/pdf',
        );
    }

    public function statementExcel(
        Request $request,
        Staff $staff,
        PayrollExportService $exportService,
    ): Response {
        [$fromYear, $fromMonth, $toYear, $toMonth] = $this->statementPeriod($request);

        return $this->download(
            $exportService->staffStatementExcel($staff, $fromYear, $fromMonth, $toYear, $toMonth),
            sprintf(
                'staff-statement-%d-%d-%02d-to-%d-%02d.xlsx',
                $staff->id,
                $fromYear,
                $fromMonth,
                $toYear,
                $toMonth,
            ),
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        );
    }

    private function download(string $content, string $filename, string $contentType): Response
    {
        return response($content, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function statementPeriod(Request $request): array
    {
        $validated = $request->validate([
            'from_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'from_month' => ['nullable', 'integer', 'between:1,12'],
            'to_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'to_month' => ['nullable', 'integer', 'between:1,12'],
            'start_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'start_month' => ['nullable', 'integer', 'between:1,12'],
            'end_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'end_month' => ['nullable', 'integer', 'between:1,12'],
        ]);

        $fromYear = (int) ($validated['from_year'] ?? $validated['start_year'] ?? now()->year);
        $fromMonth = (int) ($validated['from_month'] ?? $validated['start_month'] ?? 1);
        $toYear = (int) ($validated['to_year'] ?? $validated['end_year'] ?? now()->year);
        $toMonth = (int) ($validated['to_month'] ?? $validated['end_month'] ?? now()->month);

        if (($fromYear * 100 + $fromMonth) > ($toYear * 100 + $toMonth)) {
            [$fromYear, $fromMonth, $toYear, $toMonth] = [$toYear, $toMonth, $fromYear, $fromMonth];
        }

        return [$fromYear, $fromMonth, $toYear, $toMonth];
    }
}
