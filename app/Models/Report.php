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

    protected $fillable = ['user_id', 'listing_id', 'booking_id', 'reason', 'detail', 'status', 'admin_note'];

    public function reporter(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function listing(): BelongsTo { return $this->belongsTo(Listing::class); }
    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }

    public function getReasonLabelAttribute(): string
    {
        return self::REASONS[$this->reason] ?? $this->reason;
    }
}
