<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListingStat extends Model
{
    public $timestamps = false;

    protected $fillable = ['listing_id', 'date', 'views', 'contact_clicks'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d'];
    }

    /** Tambah 1 ke kolom views / contact_clicks untuk hari ini. */
    public static function bump(Listing $listing, string $column): void
    {
        $date = now()->toDateString();

        $stat = static::firstOrCreate(
            ['listing_id' => $listing->id, 'date' => $date],
            ['views' => 0, 'contact_clicks' => 0]
        );
        $stat->increment($column);
    }
}
