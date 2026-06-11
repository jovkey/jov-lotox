<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Draw extends Model
{
    protected $fillable = [
        'draw_date', 'total_pool', 'commission_amount', 'winning_pool',
        'unit_gain', 'commission_rate', 'status', 'total_bets_count',
        'participants_count', 'announced_at', 'drawn_at', 'paid_at',
        'draw_seed', 'draw_hash',
    ];

    protected $casts = [
        'draw_date'       => 'date',
        'commission_rate' => 'decimal:4',
        'announced_at'    => 'datetime',
        'drawn_at'        => 'datetime',
        'paid_at'         => 'datetime',
    ];

    // ─── Relations ────────────────────────────────────────────────────────────

    public function bets(): HasMany
    {
        return $this->hasMany(Bet::class);
    }

    public function winners(): HasMany
    {
        return $this->hasMany(DrawWinner::class);
    }

    // ─── Accessors (conversion centimes → FCFA pour affichage) ────────────────

    public function getTotalPoolFcfaAttribute(): float
    {
        return $this->total_pool / 100;
    }

    public function getUnitGainFcfaAttribute(): float
    {
        return $this->unit_gain / 100;
    }

    public function getWinningPoolFcfaAttribute(): float
    {
        return $this->winning_pool / 100;
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeToday($query)
    {
        return $query->where('draw_date', today()->toDateString());
    }

    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    // Données publiques sécurisées (jamais les montants commission internes)
    public function toPublicArray(): array
    {
        return [
            'draw_date'        => $this->draw_date->format('d/m/Y'),
            'total_pool_fcfa'  => $this->total_pool_fcfa,
            'unit_gain_fcfa'   => $this->status === 'announced' || $this->status === 'closed'
                                    ? $this->unit_gain_fcfa
                                    : null,
            'participants'     => $this->participants_count,
            'status'           => $this->status,
            'announced_at'     => $this->announced_at?->format('H:i'),
            'drawn_at'         => $this->drawn_at?->format('H:i'),
        ];
    }
}
