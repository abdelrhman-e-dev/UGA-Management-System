<?php

namespace App\Filament\Resources\TeamResource\Pages;

use App\Filament\Concerns\RedirectsToIndexAfterCreate;
use App\Filament\Resources\TeamResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTeam extends CreateRecord
{
    use RedirectsToIndexAfterCreate;

    protected static string $resource = TeamResource::class;
}
