<?php

namespace App\Filament\Resources\SubscriptionResource\Pages;

use App\Filament\Resources\SubscriptionResource;
use App\Services\SubscriptionService;
use App\Support\DeletionGuard;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSubscription extends EditRecord
{
    protected static string $resource = SubscriptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeletionGuard::configureDeleteAction(Actions\DeleteAction::make())
                ->modalHeading('حذف الاشتراك')
                ->modalDescription('هل أنت متأكد من حذف هذا الاشتراك؟ سيتم حذف المدفوعات المرتبطة به أيضاً ولا يمكن التراجع.')
                ->modalSubmitActionLabel('نعم، احذف')
                ->successNotificationTitle('تم حذف الاشتراك'),
        ];
    }

    protected function afterSave(): void
    {
        app(SubscriptionService::class)->syncTotals($this->record);
    }
}
