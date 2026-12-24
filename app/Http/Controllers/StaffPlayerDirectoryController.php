<?php

namespace App\Http\Controllers;

use App\Models\Player;
use App\Models\Team;
use App\Support\Months;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class StaffPlayerDirectoryController extends Controller
{
    public function index(Request $request): Response
    {
        $search = Str::limit(trim((string) $request->query('q', '')), 100, '');
        $team = $request->query('team');
        $teamId = is_scalar($team) && ctype_digit((string) $team) ? (int) $team : null;
        $outstandingOnly = $request->boolean('unpaid');

        $now = now();
        $year = (int) $now->year;
        $month = (int) $now->month;

        $paidCurrentMonth = function (Builder $query) use ($month, $year): Builder {
            return $query
                ->where('year', $year)
                ->where('month', $month)
                ->where('arrears_amount', '<=', 0);
        };

        $players = Player::query()
            ->with(['trainingGroup.team'])
            ->withExists(['subscriptions as current_month_paid' => $paidCurrentMonth])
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
            ->when($outstandingOnly, function (Builder $query) use ($paidCurrentMonth): void {
                $query->whereDoesntHave('subscriptions', $paidCurrentMonth);
            })
            ->orderBy('full_name')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Player $player): array => [
                'id' => $player->id,
                'name' => $player->full_name,
                'team' => $player->trainingGroup?->team?->name,
                'is_paid' => (bool) $player->current_month_paid,
                'guardian_phone' => filled($player->guardian_phone) ? $player->guardian_phone : null,
            ]);

        return response()
            ->view('staff.players.index', [
                'players' => $players,
                'teams' => Team::query()->orderBy('name')->get(['id', 'name']),
                'filters' => [
                    'q' => $search,
                    'team' => $teamId,
                    'unpaid' => $outstandingOnly,
                ],
                'monthLabel' => Months::options()[$month] ?? '',
                'year' => $year,
            ])
            ->header('Cache-Control', 'no-store, private');
    }
}
