<?php

namespace App\Filament\Resources\PayrollResource\Pages;

use App\Filament\Resources\PayrollResource;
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
        ];
    }
}
