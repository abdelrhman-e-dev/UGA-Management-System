<?php

namespace App\Models;

use App\Enums\CoachRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'default_base_salary', 'coach_role'])]
class JobGrade extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'default_base_salary' => 'decimal:2',
            'coach_role' => CoachRole::class,
        ];
    }

    public function staff(): HasMany
    {
        return $this->hasMany(Staff::class);
    }
}
