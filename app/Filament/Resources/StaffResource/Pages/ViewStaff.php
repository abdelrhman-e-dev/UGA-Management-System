<?php

namespace App\Filament\Resources\StaffResource\Pages;

use App\Filament\Resources\StaffResource;
use App\Models\Staff;
use App\Models\Team;
use App\Models\TrainingGroup;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewStaff extends ViewRecord
{
    protected static string $resource = StaffResource::class;

    protected static string $view = 'filament.resources.staff-resource.pages.view-staff';

    protected static ?string $title = 'الملف الشخصي';

    protected static ?string $breadcrumb = 'الملف الشخصي';

    protected function authorizeAccess(): void
    {
        parent::authorizeAccess();

        abort_unless($this->getRecord()->coachRole() !== null, 404);
    }

    protected function hasInfolist(): bool
    {
        return true;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->label('تعديل البيانات')
                ->url(fn (): string => StaffResource::getUrl('edit', ['record' => $this->getRecord()])),
        ];
    }

    public function getProfile(): array
    {
        /** @var Staff $staff */
        $staff = $this->getRecord()->loadMissing(['jobGrade', 'teams', 'coachedGroups.team']);

        $teams = $staff->teams
            ->sortBy('name')
            ->map(fn (Team $team): array => [
                'name' => filled($team->name) ? $team->name : null,
                'description' => filled($team->description) ? $team->description : null,
            ])
            ->filter(fn (array $team): bool => filled($team['name']))
            ->values()
            ->all();

        $groups = $staff->coachedGroups
            ->sortBy('name')
            ->map(fn (TrainingGroup $group): array => [
                'name' => filled($group->name) ? $group->name : null,
                'team' => filled($group->team?->name) ? $group->team->name : null,
            ])
            ->filter(fn (array $group): bool => filled($group['name']))
            ->values()
            ->all();

        $salary = $staff->base_salary !== null && (float) $staff->base_salary > 0
            ? (float) $staff->base_salary
            : null;

        return [
            'name' => filled($staff->name) ? $staff->name : null,
            'photo' => $staff->photoUrl(),
            'role' => $staff->coachRole()?->getLabel(),
            'job_grade' => filled($staff->jobGrade?->title) ? $staff->jobGrade->title : null,
            'phone' => filled($staff->phone) ? $staff->phone : null,
            'phone_2' => filled($staff->phone_2) ? $staff->phone_2 : null,
            'address' => filled($staff->address) ? $staff->address : null,
            'base_salary' => $salary,
            'teams' => $teams !== [] ? $teams : null,
            'groups' => $groups !== [] ? $groups : null,
        ];
    }
}
