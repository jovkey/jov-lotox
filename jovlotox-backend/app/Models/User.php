<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'first_name', 'last_name', 'email', 'password',
        'country', 'country_code',
        'account_type', 'is_active', 'is_banned', 'ban_reason',
        'fcm_token', 'referral_code', 'referred_by', 'profile_meta',
    ];

    protected $hidden = [
        'password', 'remember_token',
        'account_type', // CRITIQUE : ne jamais exposer real/virtual au client
    ];

    protected $casts = [
        'is_active'    => 'boolean',
        'is_banned'    => 'boolean',
        'profile_meta' => 'array',
        'password'     => 'hashed',
    ];

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (empty($user->referral_code)) {
                $user->referral_code = strtoupper(Str::random(8));
            }
        });

        static::created(function (User $user) {
            $user->wallet()->create(['balance' => 0]);
        });
    }

    public function wallet()    { return $this->hasOne(Wallet::class); }
    public function bets()      { return $this->hasMany(Bet::class); }
    public function transactions() { return $this->hasMany(Transaction::class); }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function getInitialsAttribute(): string
    {
        return strtoupper(substr($this->first_name, 0, 1) . substr($this->last_name, 0, 1));
    }
}
