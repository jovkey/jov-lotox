<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Bet extends Model
{
    protected $fillable = [
        'user_id', 'draw_id', 'amount', 'status', 'ticket_number',
    ];

    protected $casts = [
        'amount' => 'integer',
    ];

    // ─── Relations ────────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function draw(): BelongsTo
    {
        return $this->belongsTo(Draw::class);
    }

    // ─── Accessor ─────────────────────────────────────────────────────────────

    public function getAmountFcfaAttribute(): float
    {
        return $this->amount / 100;
    }

    // ─── Boot ─────────────────────────────────────────────────────────────────

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Bet $bet) {
            $bet->ticket_number = 'JX-' . strtoupper(Str::random(10));
        });
    }
}
