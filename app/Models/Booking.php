<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    public const STATUS_LABELS = [
        'pending_payment' => 'Menunggu pembayaran',
        'paid'            => 'Menunggu konfirmasi pemilik',
        'confirmed'       => 'Dikonfirmasi',
        'rejected'        => 'Ditolak pemilik',
        'cancelled'       => 'Dibatalkan',
        'expired'         => 'Kedaluwarsa',
    ];

    public const STATUS_TONES = [
        'pending_payment' => 'butter',
        'paid'            => 'sky',
        'confirmed'       => 'mint',
        'rejected'        => 'rose',
        'cancelled'       => 'gray',
        'expired'         => 'gray',
    ];

    protected $fillable = [
        'code', 'user_id', 'listing_id', 'check_in', 'duration_months', 'monthly_price',
        'dp_amount', 'service_fee', 'total_amount', 'commission_amount', 'payment_method',
        'payment_ref', 'status', 'notes', 'owner_note', 'expires_at', 'paid_at',
        'responded_at', 'refund_amount', 'refunded_at', 'checked_in_at',
    ];

    protected function casts(): array
    {
        return [
            'check_in'     => 'date',
            'expires_at'   => 'datetime',
            'paid_at'      => 'datetime',
            'checked_in_at' => 'datetime',
            'responded_at' => 'datetime',
            'refunded_at'  => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function student(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function listing(): BelongsTo { return $this->belongsTo(Listing::class); }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function getStatusToneAttribute(): string
    {
        return self::STATUS_TONES[$this->status] ?? 'gray';
    }

    public function getMethodLabelAttribute(): string
    {
        return config('kostkita.payment_methods.' . $this->payment_method . '.nama', strtoupper((string) $this->payment_method));
    }

    public function getMethodGroupAttribute(): string
    {
        return config('kostkita.payment_methods.' . $this->payment_method . '.grup', 'Lainnya');
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['pending_payment', 'paid', 'confirmed'], true);
    }
}
