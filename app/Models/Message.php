<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $fillable = ['listing_id', 'student_id', 'sender_id', 'body', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function listing(): BelongsTo { return $this->belongsTo(Listing::class); }
    public function student(): BelongsTo { return $this->belongsTo(User::class, 'student_id'); }
    public function sender(): BelongsTo { return $this->belongsTo(User::class, 'sender_id'); }

    /** Samarkan nomor telepon (deretan >= 9 digit) agar transaksi tetap lewat platform. */
    public static function mask(string $text): string
    {
        return preg_replace('/(?:\+?\d[\s\-.]?){9,}/', '[nomor disembunyikan]', $text);
    }
}
