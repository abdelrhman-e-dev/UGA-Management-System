<?php

namespace App\Filament\Concerns;

use App\Enums\CoachRole;
use App\Models\JobGrade;
use App\Models\Staff;
use App\Models\TrainingGroup;
use Illuminate\Validation\ValidationException;

trait SyncsCoachAssignments
{
    /** @var array<int, int> */
    protected array $coachTeamIds = [];

    /** @var array<int, int> */
    protected array $coachGroupIds = [];

    protected ?CoachRole $coachRole = null;

    protected function extractCoachAssignments(array $data): array
    {
        $this->coachTeamIds = $this->normalizeAssignmentIds($data['team_ids'] ?? []);
        $this->coachGroupIds = $this->normalizeAssignmentIds($data['group_ids'] ?? []);

        unset($data['team_ids'], $data['group_ids'], $data['coach_role']);

        $gradeId = $data['job_grade_id'] ?? null;
        $this->coachRole = filled($gradeId)
            ? JobGrade::query()->find($gradeId)?->coach_role
            : null;

        if ($this->coachRole === null) {
            $this->coachTeamIds = [];
            $this->coachGroupIds = [];
        }

        $this->validateCoachGroups();

        return $data;
    }

    protected function syncCoachAssignments(Staff $staff): void
    {
        $staff->teams()->sync($this->coachTeamIds);
        $staff->coachedGroups()->sync($this->coachGroupIds);
    }

    /**
     * @return array<int, int>
     */
    protected function normalizeAssignmentIds(mixed $ids): array
    {
        return collect(is_array($ids) ? $ids : [])
            ->filter(fn ($id): bool => $id !== null && $id !== '')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function validateCoachGroups(): void
    {
        if ($this->coachGroupIds === []) {
            return;
        }

        if ($this->coachTeamIds === []) {
            throw ValidationException::withMessages([
                'data.group_ids' => 'يجب اختيار فريق واحد على الأقل قبل اختيار المجموعات.',
            ]);
        }

        $hasInvalidGroup = TrainingGroup::query()
            ->whereIn('id', $this->coachGroupIds)
            ->whereNotIn('team_id', $this->coachTeamIds)
            ->exists();

        if ($hasInvalidGroup) {
            throw ValidationException::withMessages([
                'data.group_ids' => 'كل مجموعة مختارة يجب أن تكون تابعة لأحد الفرق المختارة.',
            ]);
        }
    }
}
