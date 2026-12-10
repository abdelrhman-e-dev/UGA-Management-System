<?php

namespace App\Http\Controllers;

use App\Models\DirectorSetting;
use App\Services\DirectorReportService;
use App\Support\DirectorReportFilters;
use App\Support\Months;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DirectorPortalController extends Controller
{
    public function showLogin(): View
    {
        return view('director.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
        ]);

        $settings = DirectorSetting::current();

        if (blank($settings->access_password)) {
            throw ValidationException::withMessages([
                'password' => 'لم يتم تعيين كلمة مرور بوابة المدير بعد.',
            ]);
        }

        if (! Hash::check((string) $request->input('password'), $settings->access_password)) {
            throw ValidationException::withMessages([
                'password' => 'كلمة المرور غير صحيحة.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put('director_authenticated', true);

        return redirect()->intended(route('director.report'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('director_authenticated');
        $request->session()->regenerate();

        return redirect()->route('director.login');
    }

    public function report(Request $request, DirectorReportService $service): View
    {
        $filters = DirectorReportFilters::fromRequest($request);

        return view('director.report', [
            'report' => $service->build(
                $filters->year,
                $filters->month,
                $filters->compareYear,
                $filters->compareMonth,
            ),
            'visibleWidgets' => DirectorSetting::current()->visibleWidgetList(),
            'yearOptions' => DirectorReportFilters::yearOptions(),
            'monthOptions' => Months::options(),
        ]);
    }
}
