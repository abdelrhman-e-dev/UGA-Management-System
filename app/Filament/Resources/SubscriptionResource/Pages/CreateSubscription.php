<?php

namespace App\Filament\Resources\SubscriptionResource\Pages;

use App\Filament\Concerns\RedirectsToIndexAfterCreate;
use App\Filament\Resources\SubscriptionResource;
use App\Services\SubscriptionService;
use Filament\Resources\Pages\CreateRecord;

class CreateSubscription extends CreateRecord
{
    use RedirectsToIndexAfterCreate;

    protected static string $resource = SubscriptionResource::class;

    protected function afterCreate(): void
    {
        app(SubscriptionService::class)->syncTotals($this->record);
    }
}
