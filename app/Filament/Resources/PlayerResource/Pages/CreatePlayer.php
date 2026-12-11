<?php

namespace App\Filament\Resources\PlayerResource\Pages;

use App\Filament\Concerns\RedirectsToIndexAfterCreate;
use App\Filament\Resources\PlayerResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePlayer extends CreateRecord
{
    use RedirectsToIndexAfterCreate;

    protected static string $resource = PlayerResource::class;
}
