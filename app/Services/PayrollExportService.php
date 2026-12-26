<?php

namespace App\Services;

use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Models\Staff;
use App\Support\Months;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PayrollExportService
{
    public function payrollPdf(Payroll $payroll): string
    {
        return $this->pdf($this->payrollPdfHtml($payroll), 'A4-L');
    }

    public function payrollPdfHtml(Payroll $payroll): string
    {
        $payroll->loadMissing('items.staff');

        return view('payroll.exports.pdf', [
            'payroll' => $payroll,
            'items' => $payroll->items,
            'summary' => app(PayrollService::class)->monthSummary($payroll->year, $payroll->month),
            'monthLabel' => Months::options()[$payroll->month],
        ])->render();
    }

    public function payrollExcel(Payroll $payroll): string
    {
        $payroll->loadMissing('items.staff');
        $summary = app(PayrollService::class)->monthSummary($payroll->year, $payroll->month);
        $monthLabel = Months::options()[$payroll->month];

        $spreadsheet = $this->spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr('مرتبات '.$monthLabel.' '.$payroll->year, 0, 31));

        $headers = [
            'الموظف',
            'الراتب الأساسي',
            'المكافآت',
            'إضافات أخرى',
            'إجمالي المستحقات',
            'السلف المخصومة',
            'سلف مرحّلة من السابق',
            'سلف مرحّلة للشهر التالي',
            'مسحوبات الكافتيريا',
            'خصم الغياب',
            'خصومات أخرى',
            'إجمالي الخصومات',
            'صافي الراتب',
            'ملاحظات',
        ];

        $lastColumn = $this->columnLetter(count($headers));
        $this->title($sheet, 'كشف مرتبات '.$monthLabel.' '.$payroll->year, 'A1:'.$lastColumn.'1');
        $sheet->mergeCells('A2:'.$lastColumn.'2');
        $sheet->setCellValue(
            'A2',
            'الحالة: '.$summary['status']
            .' | عدد الموظفين: '.$summary['items_count']
            .' | إجمالي المستحقات: '.number_format($summary['gross_total'], 2)
            .' | السلف المخصومة: '.number_format($summary['advances_total'], 2)
            .' | صافي الرواتب: '.number_format($summary['net_total'], 2),
        );
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('A2')->getFont()->setSize(10);
        $this->headerRow($sheet, 3, $headers);

        $row = 4;

        foreach ($payroll->items->sortBy(fn (PayrollItem $item): string => $item->staff?->name ?? '')->values() as $item) {
            $gross = round((float) $item->base_salary + (float) $item->bonus + (float) $item->other_additions, 2);
            $deductions = round(
                (float) $item->advances
                + (float) $item->cafeteria_deduction
                + (float) $item->absence_deduction
                + (float) $item->other_deductions,
                2,
            );

            $this->dataRow($sheet, $row, [
                $item->staff?->name ?? '—',
                (float) $item->base_salary,
                (float) $item->bonus,
                (float) $item->other_additions,
                $gross,
                (float) $item->advances,
                (float) $item->advance_carry_in,
                (float) $item->advance_carry_out,
                (float) $item->cafeteria_deduction,
                (float) $item->absence_deduction,
                (float) $item->other_deductions,
                $deductions,
                (float) $item->net_salary,
                $item->notes,
            ]);

            $row++;
        }

        if ($row === 4) {
            $sheet->mergeCells('A4:'.$lastColumn.'4');
            $sheet->setCellValue('A4', 'لا توجد بنود مرتبات في هذا الكشف.');
            $row++;
        }

        $items = $payroll->items;
        $totals = [
            'الإجمالي',
            (float) $items->sum('base_salary'),
            (float) $items->sum('bonus'),
            (float) $items->sum('other_additions'),
            (float) $items->sum('base_salary') + (float) $items->sum('bonus') + (float) $items->sum('other_additions'),
            (float) $items->sum('advances'),
            (float) $items->sum('advance_carry_in'),
            (float) $items->sum('advance_carry_out'),
            (float) $items->sum('cafeteria_deduction'),
            (float) $items->sum('absence_deduction'),
            (float) $items->sum('other_deductions'),
            (float) $items->sum('advances')
                + (float) $items->sum('cafeteria_deduction')
                + (float) $items->sum('absence_deduction')
                + (float) $items->sum('other_deductions'),
            (float) $items->sum('net_salary'),
            null,
        ];

        $this->dataRow($sheet, $row, $totals);
        $this->totalsStyle($sheet, $row, $lastColumn);
        $this->formatMoneyColumns($sheet, 4, $row, 'B', $this->columnLetter(count($headers) - 1));
        $this->styleTable($sheet, 3, $row, $lastColumn);
        $sheet->freezePane('A4');
        $this->autoSize($sheet, $lastColumn);

        return $this->xlsx($spreadsheet);
    }

    public function staffStatementPdf(Staff $staff, int $fromYear, int $fromMonth, int $toYear, int $toMonth): string
    {
        return $this->pdf(
            $this->staffStatementPdfHtml($staff, $fromYear, $fromMonth, $toYear, $toMonth),
            'A4-L',
        );
    }

    public function staffStatementPdfHtml(Staff $staff, int $fromYear, int $fromMonth, int $toYear, int $toMonth): string
    {
        return view('payroll.exports.statement-pdf', [
            'statement' => app(PayrollService::class)->staffStatement(
                $staff,
                $fromYear,
                $fromMonth,
                $toYear,
                $toMonth,
            ),
        ])->render();
    }

    public function staffStatementExcel(Staff $staff, int $fromYear, int $fromMonth, int $toYear, int $toMonth): string
    {
        $statement = app(PayrollService::class)->staffStatement(
            $staff,
            $fromYear,
            $fromMonth,
            $toYear,
            $toMonth,
        );

        $spreadsheet = $this->spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('كشف مرتبات الموظف');

        $headers = [
            'الفترة',
            'حالة الكشف',
            'الراتب الأساسي',
            'المكافآت',
            'إضافات أخرى',
            'إجمالي المستحقات',
            'السلف المخصومة',
            'سلف مرحّلة من السابق',
            'سلف مرحّلة للشهر التالي',
            'مسحوبات الكافتيريا',
            'خصم الغياب',
            'خصومات أخرى',
            'إجمالي الخصومات',
            'صافي الراتب',
            'تاريخ الاعتماد',
        ];

        $lastColumn = $this->columnLetter(count($headers));
        $this->title($sheet, 'كشف مرتبات الموظف: '.$staff->name, 'A1:'.$lastColumn.'1');
        $sheet->mergeCells('A2:'.$lastColumn.'2');
        $sheet->setCellValue(
            'A2',
            'الفترة من '.$statement['from_label'].' إلى '.$statement['to_label']
            .' | عدد الكشوف: '.$statement['totals']['items_count']
            .' | إجمالي المستحقات: '.number_format($statement['totals']['gross_total'], 2)
            .' | السلف المخصومة: '.number_format($statement['totals']['advances_total'], 2)
            .' | صافي الرواتب: '.number_format($statement['totals']['net_total'], 2),
        );
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('A2')->getFont()->setSize(10);
        $this->headerRow($sheet, 3, $headers);

        $row = 4;

        foreach ($statement['rows'] as $item) {
            $this->dataRow($sheet, $row, [
                $item['period_label'],
                $item['status_label'],
                $item['base_salary'],
                $item['bonus'],
                $item['other_additions'],
                $item['gross_salary'],
                $item['advances'],
                $item['advance_carry_in'],
                $item['advance_carry_out'],
                $item['cafeteria_deduction'],
                $item['absence_deduction'],
                $item['other_deductions'],
                $item['deductions_total'],
                $item['net_salary'],
                $item['approved_at']?->format('Y-m-d H:i') ?? '—',
            ]);

            $row++;
        }

        if ($row === 4) {
            $sheet->mergeCells('A4:'.$lastColumn.'4');
            $sheet->setCellValue('A4', 'لا توجد كشوف مرتبات لهذا الموظف في الفترة المحددة.');
            $row++;
        }

        $rows = collect($statement['rows']);
        $this->dataRow($sheet, $row, [
            'الإجمالي',
            '',
            $statement['totals']['base_total'],
            $statement['totals']['bonus_total'],
            $statement['totals']['additions_total'],
            $statement['totals']['gross_total'],
            $statement['totals']['advances_total'],
            (float) $rows->sum('advance_carry_in'),
            (float) $rows->sum('advance_carry_out'),
            (float) $rows->sum('cafeteria_deduction'),
            (float) $rows->sum('absence_deduction'),
            (float) $rows->sum('other_deductions'),
            $statement['totals']['deductions_total'],
            $statement['totals']['net_total'],
            '',
        ]);
        $this->totalsStyle($sheet, $row, $lastColumn);
        $this->formatMoneyColumns($sheet, 4, $row, 'C', $this->columnLetter(count($headers) - 1));
        $this->styleTable($sheet, 3, $row, $lastColumn);
        $sheet->freezePane('A4');
        $this->autoSize($sheet, $lastColumn);

        return $this->xlsx($spreadsheet);
    }

    private function spreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(11);
        $spreadsheet->getActiveSheet()->setRightToLeft(true);
        $spreadsheet->getActiveSheet()->setShowGridlines(false);

        return $spreadsheet;
    }

    private function xlsx(Spreadsheet $spreadsheet): string
    {
        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');

        return (string) ob_get_clean();
    }

    private function pdf(string $html, string $format): string
    {
        $tempDir = storage_path('app/mpdf');

        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => $format,
            'directionality' => 'rtl',
            'default_font' => 'xbriyaz',
            'tempDir' => $tempDir,
        ]);

        $mpdf->WriteHTML($html);

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    private function title(Worksheet $sheet, string $title, string $range): void
    {
        $sheet->mergeCells($range);
        $sheet->setCellValue('A1', $title);
        $sheet->getStyle($range)->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension(1)->setRowHeight(24);
    }

    private function headerRow(Worksheet $sheet, int $row, array $headers): void
    {
        $this->dataRow($sheet, $row, $headers);
        $lastColumn = $this->columnLetter(count($headers));
        $range = 'A'.$row.':'.$lastColumn.$row;
        $sheet->getStyle($range)->getFont()->setBold(true);
        $sheet->getStyle($range)
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('FFF1F5F9');
    }

    private function dataRow(Worksheet $sheet, int $row, array $values): void
    {
        foreach (array_values($values) as $index => $value) {
            $sheet->setCellValue($this->columnLetter($index + 1).$row, $value);
        }
    }

    private function totalsStyle(Worksheet $sheet, int $row, string $lastColumn): void
    {
        $range = 'A'.$row.':'.$lastColumn.$row;
        $sheet->getStyle($range)->getFont()->setBold(true);
        $sheet->getStyle($range)
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('FFE2E8F0');
    }

    private function formatMoneyColumns(
        Worksheet $sheet,
        int $startRow,
        int $endRow,
        string $firstColumn,
        string $lastColumn,
    ): void {
        foreach (range(Coordinate::columnIndexFromString($firstColumn), Coordinate::columnIndexFromString($lastColumn)) as $index) {
            $column = $this->columnLetter($index);
            $sheet->getStyle($column.$startRow.':'.$column.$endRow)
                ->getNumberFormat()
                ->setFormatCode('#,##0.00;[Red]-#,##0.00');
        }
    }

    private function styleTable(Worksheet $sheet, int $headerRow, int $lastDataRow, string $lastColumn): void
    {
        $range = 'A'.$headerRow.':'.$lastColumn.$lastDataRow;
        $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle($range)->getAlignment()->setWrapText(true);
    }

    private function autoSize(Worksheet $sheet, string $lastColumn): void
    {
        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
    }

    private function columnLetter(int $index): string
    {
        return Coordinate::stringFromColumnIndex($index);
    }
}
