<?php

namespace App\Models;

use App\Enums\CoachRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'is_active'])]
class Team extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function trainingGroups(): HasMany
    {
        return $this->hasMany(TrainingGroup::class);
    }

    public function staff(): HasMany
    {
        return $this->hasMany(Staff::class);
    }

    public function coaches(): BelongsToMany
    {
        return $this->belongsToMany(Staff::class, 'staff_team')->withTimestamps();
    }

    public function trainers(): BelongsToMany
    {
        return $this->coaches()->whereHas(
            'jobGrade',
            fn (Builder $query): Builder => $query->where('coach_role', CoachRole::Trainer->value),
        );
    }

    public function assistants(): BelongsToMany
    {
        return $this->coaches()->whereHas(
            'jobGrade',
            fn (Builder $query): Builder => $query->where('coach_role', CoachRole::Assistant->value),
        );
    }
}
