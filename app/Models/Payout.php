<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payout extends Model
{
    public const STATE_LABELS = [
        'scheduled' => 'Terjadwal',
        'due'       => 'Siap dicairkan',
        'paid'      => 'Sudah dicairkan',
        'cancelled' => 'Dibatalkan',
    ];

    public const STATE_TONES = [
        'scheduled' => 'sky',
        'due'       => 'butter',
        'paid'      => 'mint',
        'cancelled' => 'gray',
    ];

    protected $fillable = ['user_id', 'booking_id', 'amount', 'commission', 'due_date', 'status', 'paid_at', 'reference'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'paid_at' => 'datetime'];
    }

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }

    /** Belum dicairkan dan tanggal H+1 sudah tiba. */
    public function scopeDue(Builder $q): Builder
    {
        return $q->where('status', 'scheduled')->whereDate('due_date', '<=', today());
    }

    public function scopeUpcoming(Builder $q): Builder
    {
        return $q->where('status', 'scheduled')->whereDate('due_date', '>', today());
    }

    /** Status yang ditampilkan: scheduled dipecah jadi "terjadwal" dan "siap dicairkan". */
    public function getStateAttribute(): string
    {
        if ($this->status !== 'scheduled') {
            return $this->status;
        }

        return $this->due_date->lte(today()) ? 'due' : 'scheduled';
    }

    public function getStateLabelAttribute(): string
    {
        return self::STATE_LABELS[$this->state] ?? $this->state;
    }

    public function getStateToneAttribute(): string
    {
        return self::STATE_TONES[$this->state] ?? 'gray';
    }

    public function isDue(): bool
    {
        return $this->state === 'due';
    }
}
