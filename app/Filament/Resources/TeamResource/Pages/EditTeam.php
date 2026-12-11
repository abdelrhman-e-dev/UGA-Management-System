<?php

namespace App\Filament\Resources\TeamResource\Pages;

use App\Filament\Concerns\SyncsTeamCoaches;
use App\Filament\Resources\TeamResource;
use App\Support\DeletionGuard;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTeam extends EditRecord
{
    use SyncsTeamCoaches;

    protected static string $resource = TeamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeletionGuard::configureDeleteAction(Actions\DeleteAction::make())
                ->modalHeading('حذف الفريق')
                ->modalDescription('هل أنت متأكد من حذف هذا الفريق؟ لا يمكن التراجع عن هذا الإجراء.')
                ->modalSubmitActionLabel('نعم، احذف')
                ->successNotificationTitle('تم حذف الفريق'),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return array_merge($data, $this->fillTeamCoaches($this->record));
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->extractTeamCoaches($data);
    }

    protected function afterSave(): void
    {
        $this->syncTeamCoaches($this->record);
    }
}
