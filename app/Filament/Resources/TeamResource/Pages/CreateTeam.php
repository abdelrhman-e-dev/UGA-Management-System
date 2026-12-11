<?php

namespace App\Filament\Resources\TeamResource\Pages;

use App\Filament\Concerns\RedirectsToIndexAfterCreate;
use App\Filament\Concerns\SyncsTeamCoaches;
use App\Filament\Resources\TeamResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTeam extends CreateRecord
{
    use RedirectsToIndexAfterCreate;
    use SyncsTeamCoaches;

    protected static string $resource = TeamResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->extractTeamCoaches($data);
    }

    protected function afterCreate(): void
    {
        $this->syncTeamCoaches($this->record);
    }
}
