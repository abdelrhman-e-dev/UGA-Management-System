<?php

namespace App\Models;

use App\Enums\PlayerStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'full_name', 'phone', 'guardian_phone', 'guardian_phone_2', 'training_group_id', 'status'])]
class Player extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => PlayerStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Player $player): void {
            if (filled($player->code)) {
                return;
            }

            $next = ((int) static::max('id')) + 1;

            do {
                $code = 'P-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
                $next++;
            } while (static::query()->where('code', $code)->exists());

            $player->code = $code;
        });
    }

    public function trainingGroup(): BelongsTo
    {
        return $this->belongsTo(TrainingGroup::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function revenues(): HasMany
    {
        return $this->hasMany(Revenue::class);
    }
}
