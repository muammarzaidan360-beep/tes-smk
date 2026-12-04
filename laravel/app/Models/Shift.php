<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    protected $fillable = [
        'user_id',
        'opening_cash',
        'closing_cash',
        'expected_cash',
        'cash_difference',
        'total_sales',
        'cash_sales',
        'noncash_sales',
        'transaction_count',
        'closing_note',
        'opened_at',
        'closed_at',
    ];

    protected $casts = [
        'opening_cash' => 'decimal:2',
        'closing_cash' => 'decimal:2',
        'expected_cash' => 'decimal:2',
        'cash_difference' => 'decimal:2',
        'total_sales' => 'decimal:2',
        'cash_sales' => 'decimal:2',
        'noncash_sales' => 'decimal:2',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function cashMovements(): HasMany
    {
        return $this->hasMany(ShiftCashMovement::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('closed_at');
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public static function activeForUser(int $userId): ?self
    {
        return static::query()->forUser($userId)->open()->latest('opened_at')->first();
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    public function summarize(): array
    {
        $transactions = $this->transactions();
        $totalSales = (float) (clone $transactions)->sum('total');
        $cashSales = (float) (clone $transactions)->where('payment_method', 'cash')->sum('total');
        $noncashSales = max(0, $totalSales - $cashSales);
        $transactionCount = (clone $transactions)->count();

        $movements = $this->cashMovements();
        $cashIn = (float) (clone $movements)->where('type', 'in')->sum('amount');
        $cashOut = (float) (clone $movements)->where('type', 'out')->sum('amount');
        $expectedCash = round((float) $this->opening_cash + $cashSales + $cashIn - $cashOut, 2);

        return [
            'transaction_count' => $transactionCount,
            'total_sales' => round($totalSales, 2),
            'cash_sales' => round($cashSales, 2),
            'noncash_sales' => round($noncashSales, 2),
            'cash_in' => round($cashIn, 2),
            'cash_out' => round($cashOut, 2),
            'expected_cash' => $expectedCash,
        ];
    }
}
