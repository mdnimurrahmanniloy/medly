<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class ShareSession extends Model
{
    // The expiry choices on the form, in minutes.
    public const DURATIONS = [
        '1h' => ['1 hour', 60],
        '24h' => ['24 hours', 1440],
        '7d' => ['7 days', 10080],
    ];

    protected $fillable = [
        'family_member_id',
        'user_id',
        'token',
        'expires_at',
        'status',
        'revoked_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function familyMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // F12: the records the owner chose to share.
    public function records(): HasMany
    {
        return $this->hasMany(ShareSessionRecord::class);
    }

    // F12: the owner's agreement to share them.
    public function consent(): HasOne
    {
        return $this->hasOne(ShareConsent::class);
    }

    public function hasConsent(): bool
    {
        return $this->consent()->exists();
    }

    // Is this exact record part of the session?
    public function includesRecord(string $type, int $id): bool
    {
        return $this->records()->where('record_type', $type)->where('record_id', $id)->exists();
    }

    // A long random code that cannot be guessed.
    public static function newToken(): string
    {
        do {
            $token = Str::random(48);
        } while (static::where('token', $token)->exists());

        return $token;
    }

    public function isRevoked(): bool
    {
        return $this->status === 'revoked';
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    // The rule: a session works only while it is not revoked and not expired.
    public function isActive(): bool
    {
        return ! $this->isRevoked() && ! $this->isExpired();
    }

    // "active", "revoked", or "expired" (revoked wins if both are true).
    public function state(): string
    {
        if ($this->isRevoked()) {
            return 'revoked';
        }

        return $this->isExpired() ? 'expired' : 'active';
    }

    public function link(): string
    {
        return route('share.public', $this->token);
    }
}
