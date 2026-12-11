<?php

namespace App\Filament\Resources\PayrollResource\Pages;

use App\Filament\Concerns\RedirectsToIndexAfterCreate;
use App\Filament\Resources\PayrollResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePayroll extends CreateRecord
{
    use RedirectsToIndexAfterCreate;

    protected static string $resource = PayrollResource::class;
}
