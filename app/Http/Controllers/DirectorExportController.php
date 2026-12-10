<?php

namespace App\Http\Controllers;

use App\Models\DirectorSetting;
use App\Services\DirectorExportService;
use App\Services\DirectorReportService;
use App\Support\DirectorReportFilters;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DirectorExportController extends Controller
{
    public function pdf(
        Request $request,
        DirectorReportService $reportService,
        DirectorExportService $exportService,
    ): Response {
        return $this->download($request, $reportService, $exportService, 'pdf');
    }

    public function excel(
        Request $request,
        DirectorReportService $reportService,
        DirectorExportService $exportService,
    ): Response {
        return $this->download($request, $reportService, $exportService, 'excel');
    }

    private function download(
        Request $request,
        DirectorReportService $reportService,
        DirectorExportService $exportService,
        string $format,
    ): Response {
        $filters = DirectorReportFilters::fromRequest($request);

        $report = $reportService->build(
            $filters->year,
            $filters->month,
            $filters->compareYear,
            $filters->compareMonth,
        );

        $visibleWidgets = DirectorSetting::current()->visibleWidgetList();

        if ($format === 'pdf') {
            $content = $exportService->pdf($report, $visibleWidgets);
            $contentType = 'application/pdf';
            $extension = 'pdf';
        } else {
            $content = $exportService->excel($report, $visibleWidgets);
            $contentType = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
            $extension = 'xlsx';
        }

        $filename = sprintf(
            'director-report-%d-%02d-vs-%d-%02d.%s',
            $filters->year,
            $filters->month,
            $filters->compareYear,
            $filters->compareMonth,
            $extension,
        );

        return response($content, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
