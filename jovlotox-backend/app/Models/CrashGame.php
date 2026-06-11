<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrashGame extends Model
{
    protected $fillable = [
        'code', 'status', 'crash_point', 'current_multiplier',
        'seed_hash', 'seed', 'redistribution_pool',
        'total_bet_amount', 'total_payout', 'started_at', 'crashed_at',
    ];

    protected $casts = [
        'crash_point'        => 'float',
        'current_multiplier' => 'float',
        'redistribution_pool'=> 'float',
        'total_bet_amount'   => 'float',
        'total_payout'       => 'float',
        'started_at'         => 'datetime',
        'crashed_at'         => 'datetime',
    ];

    // ─── Relations ────────────────────────────────────────────────────────────

    public function bets(): HasMany
    {
        return $this->hasMany(CrashBet::class);
    }

    public function activeBets(): HasMany
    {
        return $this->hasMany(CrashBet::class)->where('status', 'active');
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    /**
     * Multiplier as a function of elapsed seconds: e^(0.06 * t)
     */
    public static function computeMultiplier(float $elapsedSeconds): float
    {
        return round(exp(0.06 * $elapsedSeconds), 2);
    }

    /**
     * Generate a unique 8-char round code.
     */
    public static function nextCode(): string
    {
        do {
            $code = 'CR' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        } while (static::where('code', $code)->exists());

        return $code;
    }
}
