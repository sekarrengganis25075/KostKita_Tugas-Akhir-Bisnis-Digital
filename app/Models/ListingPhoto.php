<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingPhoto extends Model
{
    protected $fillable = ['listing_id', 'path', 'sort'];

    /** Foto contoh (seed) ada di public/images/seed, foto unggahan ada di storage/app/public. */
    public function getUrlAttribute(): string
    {
        return str_starts_with($this->path, 'seed/')
            ? asset('images/' . $this->path)
            : asset('storage/' . $this->path);
    }

    public function listing(): BelongsTo { return $this->belongsTo(Listing::class); }
}
