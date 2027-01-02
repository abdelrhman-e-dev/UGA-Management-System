<?php

namespace App\Models;

use App\Enums\CoachRole;
use App\Services\PayrollService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'phone', 'phone_2', 'address', 'photo', 'job_grade_id', 'team_id', 'base_salary', 'is_active', 'exclude_from_payroll'])]
class Staff extends Model
{
    use HasFactory;

    protected $table = 'staff';

    protected function casts(): array
    {
        return [
            'base_salary' => 'decimal:2',
            'is_active' => 'boolean',
            'exclude_from_payroll' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Staff $staff): void {
            if (
                ! $staff->wasRecentlyCreated
                && ! $staff->wasChanged(['base_salary', 'is_active', 'exclude_from_payroll'])
            ) {
                return;
            }

            app(PayrollService::class)->syncCurrentMonthForStaff($staff);
        });
    }

    public function scopePayrollEligible(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where('exclude_from_payroll', false);
    }

    public function photoUrl(): ?string
    {
        if (blank($this->photo)) {
            return null;
        }

        $disk = Storage::disk('uploads');

        if (! $disk->exists($this->photo)) {
            return null;
        }

        return $disk->url($this->photo);
    }

    public function coachRole(): ?CoachRole
    {
        return $this->jobGrade?->coach_role;
    }

    public function isCoach(): bool
    {
        return $this->coachRole() !== null;
    }

    public function scopeCoaches(Builder $query): Builder
    {
        return $query->whereHas('jobGrade', fn (Builder $query): Builder => $query->whereNotNull('coach_role'));
    }

    public function scopeWithCoachRole(Builder $query, CoachRole $role): Builder
    {
        return $query->whereHas('jobGrade', fn (Builder $query): Builder => $query->where('coach_role', $role->value));
    }

    public function jobGrade(): BelongsTo
    {
        return $this->belongsTo(JobGrade::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'staff_team')->withTimestamps();
    }

    public function coachedGroups(): BelongsToMany
    {
        return $this->belongsToMany(TrainingGroup::class, 'staff_training_group')->withTimestamps();
    }

    public function payrollItems(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }
}
