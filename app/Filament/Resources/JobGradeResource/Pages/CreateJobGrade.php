<?php

namespace App\Filament\Resources\JobGradeResource\Pages;

use App\Filament\Concerns\RedirectsToIndexAfterCreate;
use App\Filament\Resources\JobGradeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateJobGrade extends CreateRecord
{
    use RedirectsToIndexAfterCreate;

    protected static string $resource = JobGradeResource::class;
}
