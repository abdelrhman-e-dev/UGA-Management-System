<?php

namespace App\Filament\Concerns;

use App\Models\Staff;
use App\Models\TrainingGroup;
use Illuminate\Validation\ValidationException;

trait SyncsGroupCoaches
{
    /** @var array<int, int> */
    protected array $groupCoachIds = [];

    protected function extractGroupCoaches(array $data): array
    {
        $this->groupCoachIds = collect(is_array($data['coach_ids'] ?? []) ? $data['coach_ids'] : [])
            ->filter(fn ($id): bool => $id !== null && $id !== '')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        unset($data['coach_ids']);

        $this->validateGroupCoaches($data['team_id'] ?? null);

        return $data;
    }

    protected function syncGroupCoaches(TrainingGroup $group): void
    {
        $group->coaches()->sync($this->groupCoachIds);
    }

    protected function fillGroupCoaches(TrainingGroup $group): array
    {
        return [
            'coach_ids' => $group->coaches()->pluck('staff.id')->all(),
        ];
    }

    private function validateGroupCoaches(mixed $teamId): void
    {
        if ($this->groupCoachIds === [] || blank($teamId)) {
            return;
        }

        $hasInvalidCoach = Staff::query()
            ->whereIn('id', $this->groupCoachIds)
            ->whereDoesntHave('teams', fn ($query) => $query->where('teams.id', (int) $teamId))
            ->exists();

        if ($hasInvalidCoach) {
            throw ValidationException::withMessages([
                'data.coach_ids' => 'كل مدرب أو مساعد مختار يجب أن يكون معينًا على فريق المجموعة.',
            ]);
        }
    }
}
