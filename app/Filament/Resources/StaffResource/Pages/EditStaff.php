<?php

namespace App\Filament\Resources\StaffResource\Pages;

use App\Filament\Concerns\SyncsCoachAssignments;
use App\Filament\Resources\StaffResource;
use App\Support\CoachCoverage;
use App\Support\DeletionGuard;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditStaff extends EditRecord
{
    use SyncsCoachAssignments;

    protected static string $resource = StaffResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('view_profile')
                ->label('الملف الشخصي')
                ->icon('heroicon-o-identification')
                ->url(fn (): string => StaffResource::getUrl('view', ['record' => $this->record]))
                ->visible(fn (): bool => $this->record->coachRole() !== null),
            DeletionGuard::configureDeleteAction(Actions\DeleteAction::make())
                ->modalHeading('حذف الموظف')
                ->modalDescription('هل أنت متأكد من حذف هذا الموظف؟ لا يمكن التراجع عن هذا الإجراء.')
                ->modalSubmitActionLabel('نعم، احذف')
                ->successNotificationTitle('تم حذف الموظف'),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['team_ids'] = $this->record->teams()->pluck('teams.id')->all();
        $data['group_ids'] = $this->record->coachedGroups()->pluck('training_groups.id')->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = $this->extractCoachAssignments($data);

        $reason = CoachCoverage::staffSaveReason($this->record, $this->coachRole, $this->coachTeamIds);

        if ($reason !== null) {
            throw ValidationException::withMessages([
                $this->coachRole === null ? 'data.job_grade_id' : 'data.team_ids' => $reason,
            ]);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $this->syncCoachAssignments($this->record);
    }
}
