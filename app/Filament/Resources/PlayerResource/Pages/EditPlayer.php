<?php

namespace App\Filament\Resources\PlayerResource\Pages;

use App\Filament\Resources\PlayerResource;
use App\Support\DeletionGuard;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPlayer extends EditRecord
{
    protected static string $resource = PlayerResource::class;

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
