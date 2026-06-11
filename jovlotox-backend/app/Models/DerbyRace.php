<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DerbyRace extends Model
{
    const HORSE_GREEN  = 0;
    const HORSE_YELLOW = 1;
    const HORSE_RED    = 2;
    const HORSE_BLACK  = 3;

    const HORSE_NAMES = ['Vert', 'Jaune', 'Rouge', 'Noir'];
    const HORSE_KEYS  = ['green', 'yellow', 'red', 'black'];

    protected $fillable = [
        'code', 'status', 'winner_horse',
        'total_pool', 'green_pool', 'yellow_pool', 'red_pool', 'black_pool',
        'winner_odds', 'redistribution_pool', 'total_payout',
        'betting_ends_at', 'finished_at',
    ];

    protected $casts = [
        'winner_horse'        => 'integer',
        'total_pool'          => 'float',
        'green_pool'          => 'float',
        'yellow_pool'         => 'float',
        'red_pool'            => 'float',
        'black_pool'          => 'float',
        'winner_odds'         => 'float',
        'redistribution_pool' => 'float',
        'total_payout'        => 'float',
        'betting_ends_at'     => 'datetime',
        'finished_at'         => 'datetime',
    ];

    // ─── Relations ────────────────────────────────────────────────────────────

    public function bets(): HasMany
    {
        return $this->hasMany(DerbyBet::class);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    /**
     * Returns [green_pool, yellow_pool, red_pool, black_pool]
     */
    public function poolsArray(): array
    {
        return [
            $this->green_pool,
            $this->yellow_pool,
            $this->red_pool,
            $this->black_pool,
        ];
    }

    public static function nextCode(): string
    {
        do {
            $code = 'DR' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        } while (static::where('code', $code)->exists());

        return $code;
    }
}
