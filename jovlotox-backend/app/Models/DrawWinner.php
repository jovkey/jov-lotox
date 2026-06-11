<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DrawWinner extends Model
{
    protected $fillable = [
        'draw_id', 'user_id', 'bet_id', 'winner_type',
        'display_position', 'display_name', 'display_phone', 'country_flag',
        'amount_won', 'payment_status', 'paid_at', 'fedapay_transaction_id',
    ];

    protected $hidden = [
        'winner_type',      // CRITIQUE : jamais exposé via API publique
        'fedapay_transaction_id',
    ];

    protected $casts = [
        'amount_won' => 'integer',
        'paid_at'    => 'datetime',
    ];

    public function draw(): BelongsTo
    {
        return $this->belongsTo(Draw::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Retourne uniquement les données affichables publiquement
    public function toPublicArray(): array
    {
        return [
            'position'     => $this->display_position,
            'name'         => $this->display_name,
            'phone'        => $this->display_phone,
            'flag'         => $this->country_flag,
            'amount_fcfa'  => $this->amount_won / 100,
            'paid'         => $this->payment_status === 'paid',
        ];
    }
}
