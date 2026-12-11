<?php

namespace App\Support;

use App\Models\JobGrade;
use App\Models\Player;
use App\Models\Staff;
use App\Models\Team;
use App\Models\TrainingGroup;
use Filament\Actions\MountableAction;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

final class DeletionGuard
{
    public static function configureDeleteAction(MountableAction $action): MountableAction
    {
        return $action
            ->requiresConfirmation(fn (Model $record): bool => self::reason($record) === null)
            ->before(function ($action, Model $record): void {
                $reason = static::reason($record);

                if ($reason === null) {
                    return;
                }

                static::notify($reason);
                $action->halt();
            });
    }

    public static function configureBulkDeleteAction(MountableAction $action): MountableAction
    {
        return $action
            ->requiresConfirmation(fn (Collection $records): bool => self::bulkReason($records) === null)
            ->before(function ($action, Collection $records): void {
                $reason = static::bulkReason($records);

                if ($reason === null) {
                    return;
                }

                static::notify($reason);
                $action->halt();
            });
    }

    public static function reason(Model $record): ?string
    {
        return match (true) {
            $record instanceof Team && $record->trainingGroups()->exists() => "لا يمكن حذف الفريق «{$record->name}» لوجود مجموعات تدريبية مرتبطة به. احذف المجموعات أولاً.",
            $record instanceof Team => CoachCoverage::teamDeleteReason($record),
            $record instanceof JobGrade => CoachCoverage::jobGradeDeleteReason($record),
            $record instanceof Staff => CoachCoverage::staffDeleteReason($record),
            $record instanceof TrainingGroup && $record->players()->exists() => "لا يمكن حذف المجموعة «{$record->name}» لوجود لاعبين مرتبطين بها. انقل اللاعبين أو احذفهم أولاً.",
            $record instanceof TrainingGroup && $record->subscriptions()->exists() => "لا يمكن حذف المجموعة «{$record->name}» لوجود اشتراكات مرتبطة بها. احذف الاشتراكات أولاً.",
            $record instanceof Player && $record->subscriptions()->exists() => "لا يمكن حذف اللاعب «{$record->full_name}» لوجود اشتراكات مرتبطة به. احذف الاشتراكات أولاً.",
            default => null,
        };
    }

    public static function bulkReason(Collection $records): ?string
    {
        $reason = $records
            ->map(fn (Model $record): ?string => self::reason($record))
            ->filter()
            ->first();

        if ($reason !== null) {
            return $reason;
        }

        $teams = $records
            ->filter(fn (Model $record): bool => $record instanceof Team)
            ->values();

        if ($teams->isNotEmpty()) {
            $reason = CoachCoverage::teamsBulkDeleteReason($teams);

            if ($reason !== null) {
                return $reason;
            }
        }

        $staff = $records
            ->filter(fn (Model $record): bool => $record instanceof Staff)
            ->values();

        if ($staff->isNotEmpty()) {
            return CoachCoverage::staffBulkDeleteReason($staff);
        }

        return null;
    }

    private static function notify(string $reason): void
    {
        Notification::make()
            ->danger()
            ->title('تعذر الحذف')
            ->body($reason)
            ->send();
    }
}
