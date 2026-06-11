<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DerbyBet extends Model
{
    protected $fillable = [
        'derby_race_id', 'user_id', 'horse',
        'amount', 'odds_at_bet', 'payout', 'status',
    ];

    protected $casts = [
        'horse'      => 'integer',
        'amount'     => 'float',
        'odds_at_bet'=> 'float',
        'payout'     => 'float',
    ];

    public function race(): BelongsTo
    {
        return $this->belongsTo(DerbyRace::class, 'derby_race_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
