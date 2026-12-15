<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    public const REASONS = [
        'info_tidak_sesuai' => 'Informasi tidak sesuai kenyataan',
        'foto_menyesatkan'  => 'Foto menyesatkan',
        'harga_berbeda'     => 'Harga berbeda dari iklan',
        'penipuan'          => 'Dugaan penipuan',
        'listing_duplikat'  => 'Listing duplikat',
        'kamar_tidak_sesuai' => 'Kamar tidak sesuai deskripsi (saat check-in)',
        'lainnya'           => 'Lainnya',
    ];

    /** Batas waktu respons admin (1x24 jam). */
    public function getDeadlineAtAttribute(): \Illuminate\Support\Carbon
    {
        return $this->created_at->copy()->addHours((int) config('kostkita.report_response_hours'));
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->status === 'open' && $this->deadline_at->isPast();
    }

    /** Sisa jam sebelum batas respons (negatif = sudah terlambat). */
    public function getHoursLeftAttribute(): int
    {
        return (int) (now()->diffInMinutes($this->deadline_at, false) / 60);   // dipotong ke arah nol
    }

    protected $fillable = ['user_id', 'listing_id', 'booking_id', 'reason', 'detail', 'status', 'admin_note'];

    public function reporter(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function listing(): BelongsTo { return $this->belongsTo(Listing::class); }
    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }

    public function getReasonLabelAttribute(): string
    {
        return self::REASONS[$this->reason] ?? $this->reason;
    }
}
