<?php

namespace App\Filament\Resources\RevenueResource\Pages;

use App\Filament\Concerns\RedirectsToIndexAfterCreate;
use App\Filament\Resources\RevenueResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRevenue extends CreateRecord
{
    use RedirectsToIndexAfterCreate;

    protected static string $resource = RevenueResource::class;
}
