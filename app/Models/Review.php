<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = ['listing_id', 'user_id', 'booking_id', 'rating', 'comment'];

    public function author(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function listing(): BelongsTo { return $this->belongsTo(Listing::class); }
}
