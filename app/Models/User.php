<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'phone', 'campus_id', 'budget_max',
        'plan', 'plan_expires_at', 'is_suspended', 'privacy_consented_at',
        'bank_name', 'bank_account_number', 'bank_account_name',
        'password_set', 'google_id', 'avatar', 'email_verified_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at'    => 'datetime',
            'plan_expires_at'      => 'datetime',
            'privacy_consented_at' => 'datetime',
            'is_suspended'         => 'boolean',
            'password_set'         => 'boolean',
            'password'             => 'hashed',
        ];
    }

    public function isAdmin(): bool   { return $this->role === 'admin'; }
    public function isOwner(): bool   { return $this->role === 'owner'; }
    public function isStudent(): bool { return $this->role === 'student'; }

    /** Paket yang sedang berlaku (kembali ke "free" jika langganan sudah habis). */
    public function getActivePlanAttribute(): string
    {
        if ($this->plan !== 'free' && $this->plan_expires_at && $this->plan_expires_at->isFuture()) {
            return $this->plan;
        }

        return 'free';
    }

    public function planConfig(): array
    {
        return config('kostkita.plans.' . $this->active_plan);
    }

    public function getRoleLabelAttribute(): string
    {
        return ['student' => 'Mahasiswa', 'owner' => 'Pemilik Kost', 'admin' => 'Admin'][$this->role] ?? $this->role;
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));

        return mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
    }

    public function campus(): BelongsTo { return $this->belongsTo(Campus::class); }
    public function hasBankAccount(): bool { return $this->bank_name && $this->bank_account_number && $this->bank_account_name; }

    public function listings(): HasMany { return $this->hasMany(Listing::class); }
    public function bookings(): HasMany { return $this->hasMany(Booking::class); }
    public function reviews(): HasMany { return $this->hasMany(Review::class); }
    public function subscriptions(): HasMany { return $this->hasMany(Subscription::class); }

    public function favorites(): BelongsToMany
    {
        return $this->belongsToMany(Listing::class, 'favorites')->withTimestamps();
    }
}
