<?php

namespace App\Filament\Resources\StaffResource\Pages;

use App\Filament\Concerns\RedirectsToIndexAfterCreate;
use App\Filament\Concerns\SyncsCoachAssignments;
use App\Filament\Resources\StaffResource;
use Filament\Resources\Pages\CreateRecord;

class CreateStaff extends CreateRecord
{
    use RedirectsToIndexAfterCreate;
    use SyncsCoachAssignments;

    protected static string $resource = StaffResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->extractCoachAssignments($data);
    }

    protected function afterCreate(): void
    {
        $this->syncCoachAssignments($this->record);
    }
}
