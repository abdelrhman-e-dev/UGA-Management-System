<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\RevenueType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['type', 'player_id', 'payroll_id', 'amount', 'payment_method', 'revenue_date', 'notes'])]
class Revenue extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => RevenueType::class,
            'amount' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
            'revenue_date' => 'date',
        ];
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class);
    }
}
