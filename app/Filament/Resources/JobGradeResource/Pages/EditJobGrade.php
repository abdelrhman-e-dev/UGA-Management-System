<?php

namespace App\Filament\Resources\JobGradeResource\Pages;

use App\Enums\CoachRole;
use App\Filament\Resources\JobGradeResource;
use App\Models\Staff;
use App\Support\CoachCoverage;
use App\Support\DeletionGuard;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditJobGrade extends EditRecord
{
    protected static string $resource = JobGradeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeletionGuard::configureDeleteAction(Actions\DeleteAction::make()),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $rawRole = $data['coach_role'] ?? null;

        $newRole = match (true) {
            $rawRole instanceof CoachRole => $rawRole,
            filled($rawRole) => CoachRole::from((string) $rawRole),
            default => null,
        };

        $reason = CoachCoverage::jobGradeRoleChangeReason($this->record, $newRole);

        if ($reason !== null) {
            throw ValidationException::withMessages([
                'data.coach_role' => $reason,
            ]);
        }

        $data['coach_role'] = $newRole?->value;

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->record->coach_role !== null) {
            return;
        }

        Staff::query()
            ->where('job_grade_id', $this->record->id)
            ->get()
            ->each(function (Staff $staff): void {
                $staff->teams()->detach();
                $staff->coachedGroups()->detach();
            });
    }
}
