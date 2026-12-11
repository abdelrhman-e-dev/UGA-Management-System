<?php

namespace App\Filament\Resources\TrainingGroupResource\Pages;

use App\Filament\Concerns\RedirectsToIndexAfterCreate;
use App\Filament\Concerns\SyncsGroupCoaches;
use App\Filament\Resources\TrainingGroupResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTrainingGroup extends CreateRecord
{
    use RedirectsToIndexAfterCreate;
    use SyncsGroupCoaches;

    protected static string $resource = TrainingGroupResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->extractGroupCoaches($data);
    }

    protected function afterCreate(): void
    {
        $this->syncGroupCoaches($this->record);
    }
}
