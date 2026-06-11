<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrashBet extends Model
{
    protected $fillable = [
        'crash_game_id', 'user_id', 'amount',
        'cashout_multiplier', 'payout', 'status', 'auto_cashout',
    ];

    protected $casts = [
        'amount'             => 'float',
        'cashout_multiplier' => 'float',
        'payout'             => 'float',
        'auto_cashout'       => 'float',
    ];

    public function game(): BelongsTo
    {
        return $this->belongsTo(CrashGame::class, 'crash_game_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
