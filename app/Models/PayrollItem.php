<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'payroll_id',
    'staff_id',
    'sessions_count',
    'base_salary',
    'bonus',
    'other_additions',
    'advances',
    'advances_auto',
    'advance_carry_in',
    'advance_carry_out',
    'cafeteria_deduction',
    'month_days',
    'attended_days',
    'absence_days',
    'absence_deduction',
    'other_deductions',
    'carried_from_previous',
    'carried_to_next',
    'net_salary',
    'notes',
])]
class PayrollItem extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'sessions_count' => 'integer',
            'month_days' => 'integer',
            'attended_days' => 'integer',
            'absence_days' => 'integer',
            'base_salary' => 'decimal:2',
            'bonus' => 'decimal:2',
            'other_additions' => 'decimal:2',
            'advances' => 'decimal:2',
            'advances_auto' => 'boolean',
            'advance_carry_in' => 'decimal:2',
            'advance_carry_out' => 'decimal:2',
            'cafeteria_deduction' => 'decimal:2',
            'absence_deduction' => 'decimal:2',
            'other_deductions' => 'decimal:2',
            'carried_from_previous' => 'decimal:2',
            'carried_to_next' => 'decimal:2',
            'net_salary' => 'decimal:2',
        ];
    }

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }
}
