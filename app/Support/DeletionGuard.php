<?php

namespace App\Support;

use App\Models\Player;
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
            ->requiresConfirmation(fn (Collection $records): bool => $records->every(
                fn (Model $record): bool => self::reason($record) === null,
            ))
            ->before(function ($action, Collection $records): void {
                $reason = $records
                    ->map(fn (Model $record): ?string => static::reason($record))
                    ->filter()
                    ->first();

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
            $record instanceof TrainingGroup && $record->players()->exists() => "لا يمكن حذف المجموعة «{$record->name}» لوجود لاعبين مرتبطين بها. انقل اللاعبين أو احذفهم أولاً.",
            $record instanceof TrainingGroup && $record->subscriptions()->exists() => "لا يمكن حذف المجموعة «{$record->name}» لوجود اشتراكات مرتبطة بها. احذف الاشتراكات أولاً.",
            $record instanceof Player && $record->subscriptions()->exists() => "لا يمكن حذف اللاعب «{$record->full_name}» لوجود اشتراكات مرتبطة به. احذف الاشتراكات أولاً.",
            default => null,
        };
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
