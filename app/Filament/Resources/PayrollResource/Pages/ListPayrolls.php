<?php

namespace App\Filament\Resources\PayrollResource\Pages;

use App\Filament\Resources\PayrollResource;
use App\Models\Payroll;
use App\Services\PayrollService;
use App\Support\Months;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListPayrolls extends ListRecords
{
    protected static string $resource = PayrollResource::class;

    protected function getHeaderActions(): array
    {
        $currentPayroll = Payroll::query()
            ->where('year', now()->year)
            ->where('month', now()->month)
            ->first();

        return [
            Action::make('generate')
                ->label('توليد كشف الشهر')
                ->icon('heroicon-o-arrow-path')
                ->color('success')
                ->form([
                    Forms\Components\TextInput::make('year')
                        ->label('السنة')
                        ->numeric()
                        ->required()
                        ->default(now()->year)
                        ->minValue(2000)
                        ->maxValue(2100),
                    Forms\Components\Select::make('month')
                        ->label('الشهر')
                        ->options(Months::options())
                        ->default(now()->month)
                        ->required(),
                ])
                ->modalHeading('توليد كشف المرتبات')
                ->modalSubmitActionLabel('توليد')
                ->action(function (array $data): void {
                    app(PayrollService::class)->generate((int) $data['year'], (int) $data['month']);

                    $this->resetTable();

                    Notification::make()
                        ->success()
                        ->title('تم توليد كشف المرتبات')
                        ->send();
                }),
            Action::make('print_current')
                ->label('طباعة الكشف للشهر الحالي')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->openUrlInNewTab()
                ->disabled(fn (): bool => $currentPayroll === null)
                ->url(fn (): string => $currentPayroll
                    ? route('admin.payrolls.print', ['payroll' => $currentPayroll], false)
                    : '#'),
            Action::make('export_current_excel')
                ->label('تصدير Excel للشهر الحالي')
                ->icon('heroicon-o-table-cells')
                ->color('success')
                ->openUrlInNewTab()
                ->disabled(fn (): bool => $currentPayroll === null)
                ->url(fn (): string => $currentPayroll
                    ? route('admin.payrolls.export.excel', ['payroll' => $currentPayroll])
                    : '#'),
            Action::make('export_current_pdf')
                ->label('تصدير PDF للشهر الحالي')
                ->icon('heroicon-o-document-arrow-down')
                ->color('danger')
                ->openUrlInNewTab()
                ->disabled(fn (): bool => $currentPayroll === null)
                ->url(fn (): string => $currentPayroll
                    ? route('admin.payrolls.export.pdf', ['payroll' => $currentPayroll])
                    : '#'),
        ];
    }
}
