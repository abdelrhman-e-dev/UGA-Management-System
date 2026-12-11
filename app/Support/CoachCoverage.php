<?php

namespace App\Support;

use App\Enums\CoachRole;
use App\Models\JobGrade;
use App\Models\Staff;
use App\Models\Team;
use Illuminate\Support\Collection;

final class CoachCoverage
{
    /**
     * @param  array<int, int|string>  $newTeamIds
     */
    public static function staffSaveReason(Staff $staff, ?CoachRole $newRole, array $newTeamIds): ?string
    {
        $newTeamIds = self::normalizeIds($newTeamIds);
        $currentTeamIds = self::normalizeIds($staff->teams()->pluck('teams.id')->all());

        if ($newRole !== null && $newTeamIds === []) {
            return 'يجب تعيين فريق واحد على الأقل للمدرب أو المساعد.';
        }

        if ($staff->coachRole() === CoachRole::Trainer) {
            $removedTeamIds = $newRole === CoachRole::Trainer
                ? array_diff($currentTeamIds, $newTeamIds)
                : $currentTeamIds;

            foreach (Team::query()->whereIn('id', $removedTeamIds)->get() as $team) {
                if (! $team->trainers()->where('staff.id', '!=', $staff->id)->exists()) {
                    return "لا يمكن إزالة المدرب «{$staff->name}» من الفريق «{$team->name}» لأنه آخر مدرب عليه.";
                }
            }
        }

        return null;
    }

    /**
     * @param  array<int, int|string>  $newTrainerIds
     * @param  array<int, int|string>  $newAssistantIds
     */
    public static function teamSaveReason(Team $team, array $newTrainerIds, array $newAssistantIds): ?string
    {
        $newTrainerIds = self::normalizeIds($newTrainerIds);
        $newAssistantIds = self::normalizeIds($newAssistantIds);

        if ($newTrainerIds === []) {
            return 'يجب اختيار مدرب واحد على الأقل للفريق.';
        }

        $invalidTrainers = Staff::query()
            ->whereIn('id', $newTrainerIds)
            ->whereDoesntHave(
                'jobGrade',
                fn ($query) => $query->where('coach_role', CoachRole::Trainer->value),
            )
            ->exists();

        if ($invalidTrainers) {
            return 'كل من تم اختياره في قائمة المدربين يجب أن تكون درجته الوظيفية «مدرب».';
        }

        $invalidAssistants = Staff::query()
            ->whereIn('id', $newAssistantIds)
            ->whereDoesntHave(
                'jobGrade',
                fn ($query) => $query->where('coach_role', CoachRole::Assistant->value),
            )
            ->exists();

        if ($invalidAssistants) {
            return 'كل من تم اختياره في قائمة المساعدين يجب أن تكون درجته الوظيفية «مساعد».';
        }

        $currentTrainerIds = self::normalizeIds($team->trainers()->pluck('staff.id')->all());
        $currentAssistantIds = self::normalizeIds($team->assistants()->pluck('staff.id')->all());

        foreach (array_diff($currentTrainerIds, $newTrainerIds) as $removedTrainerId) {
            $trainer = Staff::query()->find($removedTrainerId);

            if ($trainer !== null && $trainer->teams()->where('teams.id', '!=', $team->id)->doesntExist()) {
                return "لا يمكن إزالة المدرب «{$trainer->name}» من الفريق «{$team->name}» لأنه آخر فريق له.";
            }
        }

        foreach (array_diff($currentAssistantIds, $newAssistantIds) as $removedAssistantId) {
            $assistant = Staff::query()->find($removedAssistantId);

            if ($assistant !== null && $assistant->teams()->where('teams.id', '!=', $team->id)->doesntExist()) {
                return "لا يمكن إزالة المساعد «{$assistant->name}» من الفريق «{$team->name}» لأنه آخر فريق له.";
            }
        }

        return null;
    }

    public static function staffDeleteReason(Staff $staff): ?string
    {
        if ($staff->coachRole() !== CoachRole::Trainer) {
            return null;
        }

        $team = $staff->teams()
            ->get()
            ->first(fn (Team $team): bool => ! $team->trainers()->where('staff.id', '!=', $staff->id)->exists());

        if ($team !== null) {
            return "لا يمكن حذف المدرب «{$staff->name}» لأنه آخر مدرب على الفريق «{$team->name}». عيّن مدربًا بديلًا أولًا.";
        }

        return null;
    }

    public static function teamDeleteReason(Team $team): ?string
    {
        foreach ($team->coaches()->with('jobGrade')->get() as $coach) {
            if ($coach->teams()->where('teams.id', '!=', $team->id)->doesntExist()) {
                $role = $coach->coachRole()?->getLabel() ?? 'مدرب';

                return "لا يمكن حذف الفريق «{$team->name}» لأنه آخر فريق للمدرب/المساعد «{$coach->name}» ({$role}).";
            }
        }

        return null;
    }

    /**
     * @param  Collection<int, Team>  $teams
     */
    public static function teamsBulkDeleteReason(Collection $teams): ?string
    {
        $teamIds = self::normalizeIds($teams->modelKeys());

        if ($teamIds === []) {
            return null;
        }

        $coaches = Staff::query()
            ->whereHas('teams', fn ($query) => $query->whereIn('teams.id', $teamIds))
            ->with('teams')
            ->get();

        foreach ($coaches as $coach) {
            $remainingTeamIds = $coach->teams
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->diff($teamIds);

            if ($remainingTeamIds->isEmpty()) {
                return "لا يمكن حذف الفرق المحددة لأنها كل فرق المدرب/المساعد «{$coach->name}».";
            }
        }

        return null;
    }

    /**
     * @param  Collection<int, Staff>  $staff
     */
    public static function staffBulkDeleteReason(Collection $staff): ?string
    {
        $trainerIds = self::normalizeIds(
            $staff
                ->filter(fn (Staff $record): bool => $record->coachRole() === CoachRole::Trainer)
                ->modelKeys(),
        );

        if ($trainerIds === []) {
            return null;
        }

        $teams = Team::query()
            ->whereHas('trainers', fn ($query) => $query->whereIn('staff.id', $trainerIds))
            ->get();

        foreach ($teams as $team) {
            if (! $team->trainers()->whereNotIn('staff.id', $trainerIds)->exists()) {
                return "لا يمكن حذف المدربين المحددين لأن الفريق «{$team->name}» سيصبح بدون مدرب.";
            }
        }

        return null;
    }

    public static function jobGradeDeleteReason(JobGrade $grade): ?string
    {
        if ($grade->coach_role === null) {
            return null;
        }

        $hasAssignments = Staff::query()
            ->where('job_grade_id', $grade->id)
            ->where(function ($query): void {
                $query->whereHas('teams')->orWhereHas('coachedGroups');
            })
            ->exists();

        if ($hasAssignments) {
            return "لا يمكن حذف الدرجة «{$grade->title}» لأن موظفيها مرتبطون بفرق أو مجموعات. غيّر درجاتهم أو أزل الارتباطات أولًا.";
        }

        return null;
    }

    public static function jobGradeRoleChangeReason(JobGrade $grade, ?CoachRole $newRole): ?string
    {
        if ($grade->coach_role !== CoachRole::Trainer || $newRole === CoachRole::Trainer) {
            return null;
        }

        $trainerIds = Staff::query()
            ->where('job_grade_id', $grade->id)
            ->pluck('id')
            ->all();

        if ($trainerIds === []) {
            return null;
        }

        $teams = Team::query()
            ->whereHas('trainers', fn ($query) => $query->whereIn('staff.id', $trainerIds))
            ->get();

        foreach ($teams as $team) {
            if (! $team->trainers()->whereNotIn('staff.id', $trainerIds)->exists()) {
                return "لا يمكن تغيير دور الدرجة «{$grade->title}» لأن الفريق «{$team->name}» سيصبح بدون مدرب.";
            }
        }

        return null;
    }

    /**
     * @param  array<int, int|string|null>  $ids
     * @return array<int, int>
     */
    private static function normalizeIds(array $ids): array
    {
        return collect($ids)
            ->filter(fn ($id): bool => $id !== null && $id !== '')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
