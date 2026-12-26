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
            Actions\DeleteAction::make()
                ->visible(fn (): bool => $this->record->status === PayrollStatus::Draft),
        ];
    }
}
