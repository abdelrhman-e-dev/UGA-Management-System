<?php

namespace App\Services;

use App\Enums\DirectorWidget;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class DirectorExportService
{
    public function pdfHtml(array $report, array $visibleWidgets): string
    {
        return view('director.exports.pdf', [
            'report' => $report,
            'visibleWidgets' => $visibleWidgets,
        ])->render();
    }

    public function pdf(array $report, array $visibleWidgets): string
    {
        $tempDir = storage_path('app/mpdf');

        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'directionality' => 'rtl',
            'default_font' => 'xbriyaz',
            'tempDir' => $tempDir,
        ]);

        $mpdf->WriteHTML($this->pdfHtml($report, $visibleWidgets));

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    public function excel(array $report, array $visibleWidgets): string
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);
        $spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(11);

        foreach ($visibleWidgets as $widget) {
            $sheet = $spreadsheet->createSheet();
            $sheet->setRightToLeft(true);
            $sheet->setTitle($this->sheetTitle($widget));
            $sheet->setShowGridlines(false);

            match ($widget) {
                DirectorWidget::CurrentMonth->value => $this->writeCurrentMonth($sheet, $report),
                DirectorWidget::MonthComparison->value => $this->writeMonthComparison($sheet, $report),
                DirectorWidget::IncomeExpenseChart->value => $this->writeIncomeExpenseChart($sheet, $report),
                DirectorWidget::IncomeSources->value => $this->writeIncomeSources($sheet, $report),
                DirectorWidget::ExpenseStructure->value => $this->writeExpenseStructure($sheet, $report),
                DirectorWidget::ArrearsCollection->value => $this->writeArrears($sheet, $report),
                DirectorWidget::PayrollSummary->value => $this->writePayroll($sheet, $report),
                DirectorWidget::YearlyTable->value => $this->writeYearlyTable($sheet, $report),
                default => null,
            };
        }

        if ($spreadsheet->getSheetCount() === 0) {
            $sheet = $spreadsheet->createSheet();
            $sheet->setRightToLeft(true);
            $sheet->setTitle('لا توجد بيانات');
            $sheet->setCellValue('A1', 'لا توجد عناصر مرئية للتصدير.');
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');

        return (string) ob_get_clean();
    }

    private function writeCurrentMonth(Worksheet $sheet, array $report): void
    {
        $summary = $report['currentMonth'];

        $this->title($sheet, 'ملخص '.$report['monthLabel'].' '.$report['year'], 'A1:B1');
        $this->headers($sheet, 3, ['البند', 'القيمة']);

        $this->writeKeyValueRows($sheet, 4, [
            ['الإيرادات', $summary['income'], '#,##0.00'],
            ['اشتراكات', $summary['subscriptionIncome'], '#,##0.00'],
            ['اشتراكات كاش', $summary['subscriptionCash'], '#,##0.00'],
            ['اشتراكات إنستاباي', $summary['subscriptionInstapay'], '#,##0.00'],
            ['إيرادات أخرى', $summary['otherIncome'], '#,##0.00'],
            ['المصروفات', $summary['expenses'], '#,##0.00'],
            ['رواتب', $summary['salaryExpenses'], '#,##0.00'],
            ['مصروفات تشغيلية', $summary['operatingExpenses'], '#,##0.00'],
            ['صافي الشهر', $summary['net'], '#,##0.00'],
            ['اشتراكات الشهر', $summary['subscriptionCount'], '0'],
            ['المتوقع', $summary['required'], '#,##0.00'],
            ['المحصّل', $summary['collected'], '#,##0.00'],
            ['المتأخرات', $summary['arrears'], '#,##0.00'],
            ['نسبة التحصيل', $summary['collectionRate'], '0.0"%"'],
            ['اللاعبون النشطون', $summary['activePlayers'], '0'],
            ['الموظفون النشطون', $summary['activeStaff'], '0'],
        ]);

        $this->autoSize($sheet, 'B');
    }

    private function writeMonthComparison(Worksheet $sheet, array $report): void
    {
        $comparison = $report['monthComparison'];

        $this->title($sheet, 'مقارنة الشهرين', 'A1:D1');
        $this->headers($sheet, 3, [
            'البند',
            $report['monthLabel'].' '.$report['year'],
            $report['compareMonthLabel'].' '.$report['compareYear'],
            'الفرق',
        ]);

        $row = 4;

        foreach ([
            'income' => 'الإيرادات',
            'expenses' => 'المصروفات',
            'net' => 'الصافي',
            'collected' => 'المحصّل',
            'arrears' => 'المتأخرات',
        ] as $key => $label) {
            $sheet->setCellValue('A'.$row, $label);
            $sheet->setCellValue('B'.$row, $comparison['current'][$key]);
            $sheet->setCellValue('C'.$row, $comparison['compare'][$key]);
            $sheet->setCellValue('D'.$row, $comparison['delta'][$key]);

            foreach (['B', 'C', 'D'] as $column) {
                $sheet->getStyle($column.$row)
                    ->getNumberFormat()
                    ->setFormatCode('#,##0.00;[Red]-#,##0.00');
            }

            $row++;
        }

        $this->styleRows($sheet, 4, $row - 1, 'D');
        $this->autoSize($sheet, 'D');
    }

    private function writeIncomeExpenseChart(Worksheet $sheet, array $report): void
    {
        $this->title($sheet, 'حركة الإيرادات والمصروفات ('.$report['year'].')', 'A1:D1');
        $this->headers($sheet, 3, ['الشهر', 'الإيرادات', 'المصروفات', 'الصافي']);

        $row = 4;

        foreach ($report['incomeExpenseChart'] as $month) {
            $sheet->setCellValue('A'.$row, $month['label']);
            $sheet->setCellValue('B'.$row, $month['income']);
            $sheet->setCellValue('C'.$row, $month['expenses']);
            $sheet->setCellValue('D'.$row, $month['net']);

            foreach (['B', 'C', 'D'] as $column) {
                $sheet->getStyle($column.$row)
                    ->getNumberFormat()
                    ->setFormatCode('#,##0.00;[Red]-#,##0.00');
            }

            $row++;
        }

        $this->styleRows($sheet, 4, $row - 1, 'D');
        $sheet->freezePane('A4');
        $this->autoSize($sheet, 'D');
    }

    private function writeIncomeSources(Worksheet $sheet, array $report): void
    {
        $this->title($sheet, 'مصادر الإيرادات', 'A1:C1');
        $this->headers($sheet, 3, ['المصدر', 'المبلغ', 'النسبة']);

        $row = 4;

        foreach ($report['incomeSources'] as $source) {
            $sheet->setCellValue('A'.$row, $source['label']);
            $sheet->setCellValue('B'.$row, $source['amount']);
            $sheet->setCellValue('C'.$row, $source['percent']);

            $sheet->getStyle('B'.$row)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle('C'.$row)->getNumberFormat()->setFormatCode('0.0"%"');

            $row++;
        }

        if ($row === 4) {
            $sheet->setCellValue('A4', 'لا توجد إيرادات مسجلة لهذا الشهر.');
        }

        $this->styleRows($sheet, 4, max(4, $row - 1), 'C');
        $this->autoSize($sheet, 'C');
    }

    private function writeExpenseStructure(Worksheet $sheet, array $report): void
    {
        $structure = $report['expenseStructure'];

        $this->title($sheet, 'هيكل المصروفات ونسبة الرواتب', 'A1:C1');
        $this->headers($sheet, 3, ['البند', 'المبلغ', 'النسبة']);

        $row = 4;

        foreach ($structure['items'] as $item) {
            $sheet->setCellValue('A'.$row, $item['label']);
            $sheet->setCellValue('B'.$row, $item['amount']);
            $sheet->setCellValue('C'.$row, $item['percent']);

            $sheet->getStyle('B'.$row)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle('C'.$row)->getNumberFormat()->setFormatCode('0.0"%"');

            $row++;
        }

        if ($row === 4) {
            $sheet->setCellValue('A4', 'لا توجد مصروفات مسجلة لهذا الشهر.');
            $row = 5;
        }

        $sheet->setCellValue('A'.$row, 'نسبة الرواتب');
        $sheet->setCellValue('B'.$row, $structure['salaryPercent']);
        $sheet->getStyle('B'.$row)->getNumberFormat()->setFormatCode('0.0"%"');

        $sheet->setCellValue('A'.($row + 1), 'إجمالي المصروفات');
        $sheet->setCellValue('B'.($row + 1), $structure['total']);
        $sheet->getStyle('B'.($row + 1))->getNumberFormat()->setFormatCode('#,##0.00');

        $this->styleRows($sheet, 4, $row + 1, 'C');
        $this->autoSize($sheet, 'C');
    }

    private function writeArrears(Worksheet $sheet, array $report): void
    {
        $arrears = $report['arrears'];

        $this->title($sheet, 'المتأخرات ونسبة التحصيل', 'A1:B1');
        $this->headers($sheet, 3, ['البند', 'القيمة']);

        $this->writeKeyValueRows($sheet, 4, [
            ['المطلوب', $arrears['required'], '#,##0.00'],
            ['المحصّل', $arrears['collected'], '#,##0.00'],
            ['المحصّل كاش', $arrears['cashCollected'], '#,##0.00'],
            ['المحصّل إنستاباي', $arrears['instapayCollected'], '#,##0.00'],
            ['الخصومات', $arrears['discount'], '#,##0.00'],
            ['المتأخرات', $arrears['arrears'], '#,##0.00'],
            ['نسبة التحصيل', $arrears['collectionRate'], '0.0"%"'],
            ['عدد الاشتراكات', $arrears['subscriptionCount'], '0'],
            ['اشتراكات متأخرة', $arrears['unpaidCount'], '0'],
        ]);

        $this->autoSize($sheet, 'B');
    }

    private function writePayroll(Worksheet $sheet, array $report): void
    {
        $payroll = $report['payroll'];

        $this->title($sheet, 'ملخص الرواتب', 'A1:B1');
        $this->headers($sheet, 3, ['البند', 'القيمة']);

        if (! $payroll['exists']) {
            $sheet->setCellValue('A4', 'لا يوجد كشف رواتب لهذا الشهر.');
            $this->styleRows($sheet, 4, 4, 'B');
            $this->autoSize($sheet, 'B');

            return;
        }

        $this->writeKeyValueRows($sheet, 4, [
            ['الحالة', $payroll['status'], '@'],
            ['عدد الموظفين', $payroll['items_count'], '0'],
            ['إجمالي المستحقات', $payroll['gross_total'], '#,##0.00'],
            ['السلف المخصومة', $payroll['advances_total'], '#,##0.00'],
            ['إجمالي الصافي', $payroll['net_total'], '#,##0.00'],
            ['الأساسي', $payroll['base_total'], '#,##0.00'],
            ['البدلات', $payroll['bonus_total'] + $payroll['additions_total'], '#,##0.00'],
            ['الخصومات', $payroll['deductions_total'], '#,##0.00'],
        ]);

        $this->autoSize($sheet, 'B');
    }

    private function writeYearlyTable(Worksheet $sheet, array $report): void
    {
        $yearly = $report['yearlyTable'];

        $this->title($sheet, 'الجدول السنوي '.$report['year'], 'A1:G1');
        $this->headers($sheet, 3, [
            'الشهر',
            'الإيرادات',
            'المصروفات',
            'الصافي',
            'المطلوب',
            'المحصّل',
            'المتأخرات',
        ]);

        $row = 4;

        foreach ($yearly['rows'] as $month) {
            $sheet->setCellValue('A'.$row, $month['label']);

            $values = [
                $month['income'],
                $month['expenses'],
                $month['net'],
                $month['required'],
                $month['collected'],
                $month['arrears'],
            ];

            foreach (['B', 'C', 'D', 'E', 'F', 'G'] as $index => $column) {
                $sheet->setCellValue($column.$row, $values[$index]);
                $sheet->getStyle($column.$row)
                    ->getNumberFormat()
                    ->setFormatCode('#,##0.00;[Red]-#,##0.00');
            }

            $row++;
        }

        $sheet->setCellValue('A'.$row, 'الإجمالي');

        $totals = [
            $yearly['totals']['income'],
            $yearly['totals']['expenses'],
            $yearly['totals']['net'],
            $yearly['totals']['required'],
            $yearly['totals']['collected'],
            $yearly['totals']['arrears'],
        ];

        foreach (['B', 'C', 'D', 'E', 'F', 'G'] as $index => $column) {
            $sheet->setCellValue($column.$row, $totals[$index]);
            $sheet->getStyle($column.$row)
                ->getNumberFormat()
                ->setFormatCode('#,##0.00;[Red]-#,##0.00');
        }

        $this->styleRows($sheet, 4, $row, 'G');
        $sheet->getStyle('A'.$row.':G'.$row)->getFont()->setBold(true);
        $sheet->freezePane('A4');
        $this->autoSize($sheet, 'G');
    }

    private function writeKeyValueRows(Worksheet $sheet, int $startRow, array $rows): void
    {
        $row = $startRow;

        foreach ($rows as [$label, $value, $format]) {
            $sheet->setCellValue('A'.$row, $label);
            $sheet->setCellValue('B'.$row, $value);
            $sheet->getStyle('B'.$row)->getNumberFormat()->setFormatCode($format);
            $row++;
        }

        $this->styleRows($sheet, $startRow, $row - 1, 'B');
    }

    private function title(Worksheet $sheet, string $title, string $range): void
    {
        $sheet->mergeCells($range);
        $sheet->setCellValue('A1', $title);
        $sheet->getStyle($range)->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension(1)->setRowHeight(24);
    }

    private function headers(Worksheet $sheet, int $row, array $headers): void
    {
        $column = 'A';

        foreach ($headers as $header) {
            $sheet->setCellValue($column.$row, $header);
            $column++;
        }

        $lastColumn = chr(ord('A') + count($headers) - 1);
        $range = 'A'.$row.':'.$lastColumn.$row;

        $sheet->getStyle($range)->getFont()->setBold(true);
        $sheet->getStyle($range)
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('FFF1F5F9');
        $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    }

    private function styleRows(Worksheet $sheet, int $firstRow, int $lastRow, string $lastColumn): void
    {
        $range = 'A'.$firstRow.':'.$lastColumn.$lastRow;

        $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    }

    private function autoSize(Worksheet $sheet, string $lastColumn): void
    {
        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
    }

    private function sheetTitle(string $widget): string
    {
        return match ($widget) {
            DirectorWidget::CurrentMonth->value => 'ملخص الشهر',
            DirectorWidget::MonthComparison->value => 'مقارنة الشهرين',
            DirectorWidget::IncomeExpenseChart->value => 'حركة 12 شهر',
            DirectorWidget::IncomeSources->value => 'مصادر الإيرادات',
            DirectorWidget::ExpenseStructure->value => 'هيكل المصروفات',
            DirectorWidget::ArrearsCollection->value => 'المتأخرات',
            DirectorWidget::PayrollSummary->value => 'الرواتب',
            DirectorWidget::YearlyTable->value => 'الجدول السنوي',
            default => 'تقرير',
        };
    }
}
