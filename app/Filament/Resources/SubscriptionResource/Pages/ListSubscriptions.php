<?php

namespace App\Filament\Resources\SubscriptionResource\Pages;

use App\Filament\Resources\SubscriptionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSubscriptions extends ListRecords
{
    protected static string $resource = SubscriptionResource::class;

    public function bootedInteractsWithTable(): void
    {
        $periodKey = 'subscriptions.filter_period';
        $currentPeriod = now()->format('Y-m');

        if (session($periodKey) !== $currentPeriod) {
            $filtersKey = $this->getTableFiltersSessionKey();

            if (session()->has($filtersKey)) {
                $filters = session($filtersKey, []);

                if (is_array($filters)) {
                    $filters['year'] = ['value' => (string) now()->year];
                    $filters['month'] = ['value' => (string) now()->month];
                    session()->put($filtersKey, $filters);
                }
            }

            session()->put($periodKey, $currentPeriod);
        }

        parent::bootedInteractsWithTable();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
