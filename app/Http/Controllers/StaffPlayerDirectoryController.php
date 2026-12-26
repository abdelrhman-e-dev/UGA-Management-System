<?php

namespace App\Http\Controllers;

use App\Enums\PlayerStatus;
use App\Models\Player;
use App\Models\Team;
use App\Models\TrainingGroup;
use App\Services\SubscriptionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StaffPlayerDirectoryController extends Controller
{
    public function index(Request $request): Response
    {
        $search = Str::limit(trim((string) $request->query('q', '')), 100, '');
        $team = $request->query('team');
        $teamId = is_scalar($team) && ctype_digit((string) $team) ? (int) $team : null;

        $players = Player::query()
            ->with(['trainingGroup.team'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.$search.'%';

                $query->where(function (Builder $query) use ($like): void {
                    $query->where('full_name', 'like', $like)
                        ->orWhereHas(
                            'trainingGroup.team',
                            fn (Builder $query): Builder => $query->where('name', 'like', $like),
                        );
                });
            })
            ->when($teamId !== null, function (Builder $query) use ($teamId): void {
                $query->whereHas(
                    'trainingGroup',
                    fn (Builder $query): Builder => $query->where('team_id', $teamId),
                );
            })
            ->orderBy('full_name')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Player $player): array => [
                'id' => $player->id,
                'name' => $player->full_name,
                'team' => $player->trainingGroup?->team?->name,
                'guardian_phone' => filled($player->guardian_phone) ? $player->guardian_phone : null,
            ]);

        return $this->publicView('staff.players.index', [
            'players' => $players,
            'teams' => Team::query()->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'q' => $search,
                'team' => $teamId,
            ],
        ]);
    }

    public function create(): Response
    {
        return $this->publicView('staff.players.create', [
            'teams' => Team::query()->orderBy('name')->get(['id', 'name']),
            'groups' => TrainingGroup::query()->orderBy('name')->get(['id', 'team_id', 'name']),
            'statuses' => PlayerStatus::cases(),
            'defaultStatus' => PlayerStatus::Active->value,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'guardian_phone' => ['required', 'string', 'max:20'],
            'guardian_phone_2' => ['nullable', 'string', 'max:20'],
            'status' => ['required', Rule::enum(PlayerStatus::class)],
            'team_id' => ['nullable', 'integer', Rule::exists('teams', 'id')],
            'training_group_id' => ['nullable', 'integer', Rule::exists('training_groups', 'id')],
        ]);

        $teamId = filled($validated['team_id'] ?? null) ? (int) $validated['team_id'] : null;
        $groupId = filled($validated['training_group_id'] ?? null) ? (int) $validated['training_group_id'] : null;

        if ($teamId === null && $groupId !== null) {
            throw ValidationException::withMessages([
                'team_id' => 'اختر الفريق أولاً.',
            ]);
        }

        if ($teamId !== null && $groupId === null) {
            throw ValidationException::withMessages([
                'training_group_id' => 'اختر المجموعة التدريبية التابعة للفريق.',
            ]);
        }

        if ($groupId !== null) {
            $group = TrainingGroup::query()->findOrFail($groupId);

            if ((int) $group->team_id !== $teamId) {
                throw ValidationException::withMessages([
                    'training_group_id' => 'المجموعة المختارة لا تتبع الفريق المحدد.',
                ]);
            }
        }

        DB::transaction(function () use ($validated, $groupId): void {
            $player = Player::create([
                'full_name' => $validated['full_name'],
                'phone' => $validated['phone'] ?? null,
                'guardian_phone' => $validated['guardian_phone'],
                'guardian_phone_2' => $validated['guardian_phone_2'] ?? null,
                'status' => PlayerStatus::from($validated['status']),
                'training_group_id' => $groupId,
            ]);

            app(SubscriptionService::class)->ensureCurrentMonthSubscription($player);
        });

        return redirect()
            ->route('staff.players.index')
            ->with('status', 'تم إضافة اللاعب بنجاح.');
    }

    public function edit(Player $player): Response
    {
        $player->load(['trainingGroup.team']);

        return $this->publicView('staff.players.edit', [
            'player' => $player,
        ]);
    }

    public function update(Request $request, Player $player): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'guardian_phone' => ['required', 'string', 'max:20'],
        ]);

        $player->update([
            'full_name' => $validated['full_name'],
            'guardian_phone' => $validated['guardian_phone'],
        ]);

        return redirect()
            ->route('staff.players.index')
            ->with('status', 'تم تحديث بيانات اللاعب بنجاح.');
    }

    private function publicView(string $view, array $data = []): Response
    {
        return response()
            ->view($view, $data)
            ->header('Cache-Control', 'no-store, private');
    }
}
