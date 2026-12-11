<?php

namespace App\Filament\Resources\ExpenseResource\Pages;

use App\Filament\Concerns\RedirectsToIndexAfterCreate;
use App\Filament\Resources\ExpenseResource;
use Filament\Resources\Pages\CreateRecord;

class CreateExpense extends CreateRecord
{
    use RedirectsToIndexAfterCreate;

    protected static string $resource = ExpenseResource::class;
}
