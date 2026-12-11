<?php

namespace App\Filament\Resources\TrainingGroupResource\Pages;

use App\Filament\Concerns\SyncsGroupCoaches;
use App\Filament\Resources\TrainingGroupResource;
use App\Support\DeletionGuard;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTrainingGroup extends EditRecord
{
    use SyncsGroupCoaches;

    protected static string $resource = TrainingGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeletionGuard::configureDeleteAction(Actions\DeleteAction::make())
                ->modalHeading('حذف المجموعة')
                ->modalDescription('هل أنت متأكد من حذف هذه المجموعة؟ لا يمكن التراجع عن هذا الإجراء.')
                ->modalSubmitActionLabel('نعم، احذف')
                ->successNotificationTitle('تم حذف المجموعة'),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return array_merge($data, $this->fillGroupCoaches($this->record));
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->extractGroupCoaches($data);
    }

    protected function afterSave(): void
    {
        $this->syncGroupCoaches($this->record);
    }
}
