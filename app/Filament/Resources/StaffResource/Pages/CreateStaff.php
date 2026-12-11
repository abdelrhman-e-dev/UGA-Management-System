<?php

namespace App\Filament\Resources\StaffResource\Pages;

use App\Filament\Concerns\RedirectsToIndexAfterCreate;
use App\Filament\Resources\StaffResource;
use Filament\Resources\Pages\CreateRecord;

class CreateStaff extends CreateRecord
{
    use RedirectsToIndexAfterCreate;

    protected static string $resource = StaffResource::class;
}
