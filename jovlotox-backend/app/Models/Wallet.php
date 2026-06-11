<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Wallet extends Model
{
    protected $fillable = [
        'user_id', 'balance', 'locked_balance',
        'total_deposited', 'total_withdrawn', 'total_won', 'currency',
    ];

    protected $casts = [
        'balance'         => 'integer',
        'locked_balance'  => 'integer',
        'total_deposited' => 'integer',
        'total_withdrawn' => 'integer',
        'total_won'       => 'integer',
    ];

    // ─── Relations ────────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ─── Accessors (FCFA) ─────────────────────────────────────────────────────

    public function getBalanceFcfaAttribute(): float
    {
        return $this->balance / 100;
    }

    public function getAvailableBalanceAttribute(): int
    {
        return $this->balance - $this->locked_balance;
    }

    // ─── Méthodes métier ──────────────────────────────────────────────────────

    public function canAfford(int $amountCentimes): bool
    {
        return $this->available_balance >= $amountCentimes;
    }

    public function credit(int $amountCentimes): void
    {
        $this->increment('balance', $amountCentimes);
    }

    public function debit(int $amountCentimes): void
    {
        if (!$this->canAfford($amountCentimes)) {
            throw new \RuntimeException('Solde insuffisant');
        }
        $this->decrement('balance', $amountCentimes);
    }
}
