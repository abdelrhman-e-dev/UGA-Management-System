<?php

namespace App\Filament\Resources\PayrollResource\Pages;

use App\Enums\PayrollStatus;
use App\Filament\Resources\PayrollResource;
use App\Services\PayrollService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditPayroll extends EditRecord
{
    protected static string $resource = PayrollResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('print')
                ->label('طباعة الكشف')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->openUrlInNewTab()
                ->url(fn (): string => route('admin.payrolls.print', ['payroll' => $this->record], false)),
            Actions\Action::make('approve')
                ->label('اعتماد الكشف')
                ->icon('heroicon-o-lock-closed')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('اعتماد كشف المرتبات')
                ->modalDescription('سيتم اعتماد الكشف وتسجيل إجمالي صافي الرواتب كمصروف واحد، مع تسجيل مسحوبات الكافيتريا كإيراد. يمكن تعديل بنود الكشف لاحقاً وستُحدَّث القيود المالية تلقائياً.')
                ->visible(fn (): bool => $this->record->status === PayrollStatus::Draft)
                ->action(function (): void {
                    app(PayrollService::class)->approve($this->record);

                    Notification::make()
                        ->success()
                        ->title('تم اعتماد الكشف وتسجيل المصروف')
                        ->send();

                    $this->redirect(static::getUrl(['record' => $this->record]));
                }),
            Actions\Action::make('sync_staff')
                ->label('إضافة الموظفين الناقصين')
                ->icon('heroicon-o-user-plus')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('إضافة الموظفين الناقصين')
                ->modalDescription('سيتم إضافة الموظفين النشطين غير المستبعدين من كشوف المرتبات والذين ليس لهم بند في هذا الكشف. لن يتم تعديل البنود الحالية.')
                ->modalSubmitActionLabel('إضافة')
                ->action(function (): void {
                    $added = app(PayrollService::class)->syncEligibleStaff($this->record);
                    $this->record->refresh();

                    Notification::make()
                        ->success()
                        ->title($added > 0
                            ? 'تمت إضافة '.$added.' موظف إلى الكشف'
                            : 'لا يوجد موظفون ناقصون في الكشف')
                        ->send();
                }),
            Actions\Action::make('sync_postings')
                ->label('إعادة ترحيل القيود المالية')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('إعادة ترحيل القيود المالية')
                ->modalDescription('سيتم إنشاء أو تحديث مصروف الرواتب وإيراد مسحوبات الكافيتريا المرتبطين بهذا الكشف دون تكرار. لا يتغير إجمالي الكشف أو حالة الاعتماد.')
                ->visible(fn (): bool => $this->record->status === PayrollStatus::Approved)
                ->action(function (): void {
                    app(PayrollService::class)->syncApprovedPostings($this->record);

                    Notification::make()
                        ->success()
                        ->title('تمت مزامنة القيود المالية بنجاح')
                        ->send();
                }),
            Actions\DeleteAction::make()
                ->visible(fn (): bool => $this->record->status === PayrollStatus::Draft),
        ];
    }
}
