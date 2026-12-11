<?php

namespace App\Filament\Resources\TrainingGroupResource\Pages;

use App\Filament\Concerns\RedirectsToIndexAfterCreate;
use App\Filament\Resources\TrainingGroupResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTrainingGroup extends CreateRecord
{
    use RedirectsToIndexAfterCreate;

    protected static string $resource = TrainingGroupResource::class;
}
