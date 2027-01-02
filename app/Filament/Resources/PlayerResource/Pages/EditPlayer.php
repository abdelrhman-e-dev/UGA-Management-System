<?php

namespace App\Filament\Resources\PlayerResource\Pages;

use App\Filament\Resources\PlayerResource;
use App\Services\SubscriptionService;
use App\Support\DeletionGuard;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPlayer extends EditRecord
{
    protected static string $resource = PlayerResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['team_id'] = $this->record->trainingGroup?->team_id;

        return $data;
    }

    protected function afterSave(): void
    {
        if (! $this->record->wasChanged(['training_group_id', 'status'])) {
            return;
        }

        app(SubscriptionService::class)->ensureCurrentMonthSubscription($this->record, updateUnpaid: true);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeletionGuard::configureDeleteAction(Actions\DeleteAction::make())
                ->modalHeading('حذف اللاعب')
                ->modalDescription('هل أنت متأكد من حذف هذا اللاعب؟ لا يمكن التراجع عن هذا الإجراء.')
                ->modalSubmitActionLabel('نعم، احذف')
                ->successNotificationTitle('تم حذف اللاعب'),
        ];
    }
}
