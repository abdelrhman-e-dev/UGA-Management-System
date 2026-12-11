<?php

namespace App\Filament\Concerns;

use App\Models\Team;
use App\Support\CoachCoverage;
use Illuminate\Validation\ValidationException;

trait SyncsTeamCoaches
{
    /** @var array<int, int> */
    protected array $trainerIds = [];

    /** @var array<int, int> */
    protected array $assistantIds = [];

    protected function extractTeamCoaches(array $data): array
    {
        $this->trainerIds = $this->normalizeCoachIds($data['trainer_ids'] ?? []);
        $this->assistantIds = $this->normalizeCoachIds($data['assistant_ids'] ?? []);

        unset($data['trainer_ids'], $data['assistant_ids']);

        $reason = CoachCoverage::teamSaveReason($this->teamForCoverage(), $this->trainerIds, $this->assistantIds);

        if ($reason !== null) {
            throw ValidationException::withMessages([
                'data.trainer_ids' => $reason,
            ]);
        }

        return $data;
    }

    protected function syncTeamCoaches(Team $team): void
    {
        $team->coaches()->sync(array_merge($this->trainerIds, $this->assistantIds));
    }

    protected function fillTeamCoaches(Team $team): array
    {
        return [
            'trainer_ids' => $team->trainers()->pluck('staff.id')->all(),
            'assistant_ids' => $team->assistants()->pluck('staff.id')->all(),
        ];
    }

    /**
     * @return array<int, int>
     */
    private function normalizeCoachIds(mixed $ids): array
    {
        return collect(is_array($ids) ? $ids : [])
            ->filter(fn ($id): bool => $id !== null && $id !== '')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function teamForCoverage(): Team
    {
        return property_exists($this, 'record') && $this->record instanceof Team
            ? $this->record
            : new Team;
    }
}
