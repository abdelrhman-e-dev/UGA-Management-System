<?php

namespace App\Http\Controllers;

use App\Models\Payroll;
use App\Services\PayrollPrintService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PayrollPrintController extends Controller
{
    public function show(Request $request, Payroll $payroll, PayrollPrintService $printService): View
    {
        $submitted = $request->boolean('fields_submitted') || $request->has('fields');
        $selectedFields = $printService->resolveFields($request->input('fields', []), $submitted);

        return view('payroll.print', [
            ...$printService->build($payroll, $selectedFields),
            'autoPrint' => $request->boolean('print'),
        ]);
    }
}
