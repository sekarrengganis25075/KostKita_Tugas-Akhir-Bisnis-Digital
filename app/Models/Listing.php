<?php

namespace App\Models;

use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Listing extends Model
{
    protected $fillable = [
        'user_id', 'campus_id', 'name', 'slug', 'description', 'type', 'address', 'city',
        'latitude', 'longitude', 'price', 'room_size', 'max_occupants', 'extra_person_fee', 'total_rooms', 'available_rooms',
        'deposit', 'electricity_fee', 'water_fee', 'other_costs', 'rules',
        'status', 'is_verified', 'verified_at', 'admin_note',
    ];

    protected function casts(): array
    {
        return [
            'latitude'    => 'float',
            'longitude'   => 'float',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    /** Route model binding memakai slug: /kost/kost-melati-telang-ab12c */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected static function booted(): void
    {
        static::creating(function (Listing $listing) {
            if (! $listing->slug) {
                $listing->slug = Str::slug($listing->name) . '-' . Str::lower(Str::random(5));
            }
        });
    }

    /** Tampil ke publik: aktif DAN masih ada kamar kosong. Kost penuh otomatis hilang dari pencarian. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', 'active')->where('available_rooms', '>', 0);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function campus(): BelongsTo { return $this->belongsTo(Campus::class); }
    public function photos(): HasMany { return $this->hasMany(ListingPhoto::class)->orderBy('sort')->orderBy('id'); }
    public function facilities(): BelongsToMany { return $this->belongsToMany(Facility::class); }
    public function reviews(): HasMany { return $this->hasMany(Review::class); }
    public function bookings(): HasMany { return $this->hasMany(Booking::class); }
    public function stats(): HasMany { return $this->hasMany(ListingStat::class); }
    public function reports(): HasMany { return $this->hasMany(Report::class); }
    public function favoritedBy(): BelongsToMany { return $this->belongsToMany(User::class, 'favorites')->withTimestamps(); }

    public function getCoverUrlAttribute(): ?string
    {
        return $this->photos->first()?->url;
    }

    public function getTypeLabelAttribute(): string
    {
        return config('kostkita.types.' . $this->type, ucfirst($this->type));
    }

    /** Daftar aturan: satu baris = satu aturan */
    public function getRulesListAttribute(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $this->rules))));
    }

    /** Peringkat prioritas pencarian dari paket pemilik (Verified Plus > Premium > Gratis). */
    public function getPriorityAttribute(): int
    {
        $plan = $this->owner?->active_plan ?? 'free';

        return config("kostkita.plans.$plan.priority", 0);
    }

    public function getBadgePlanAttribute(): ?string
    {
        $plan = $this->owner?->active_plan ?? 'free';

        return $plan === 'free' ? null : config("kostkita.plans.$plan.label");
    }

    public function getAvailabilityAttribute(): string
    {
        if ($this->available_rooms <= 0) {
            return 'full';
        }

        return $this->available_rooms <= 2 ? 'limited' : 'available';
    }

    public function getAvailabilityLabelAttribute(): string
    {
        return match ($this->availability) {
            'full'    => 'Penuh',
            'limited' => 'Sisa ' . $this->available_rooms . ' kamar',
            default   => $this->available_rooms . ' kamar kosong',
        };
    }

    public function getPriceLabelAttribute(): string
    {
        return Format::rupiah($this->price);
    }

    public function distanceTo(?Campus $campus): ?float
    {
        if (! $campus) {
            return null;
        }

        return Format::haversine($this->latitude, $this->longitude, $campus->latitude, $campus->longitude);
    }

    public function getStatusLabelAttribute(): string
    {
        return ['pending' => 'Menunggu verifikasi', 'active' => 'Aktif', 'rejected' => 'Ditolak', 'suspended' => 'Ditangguhkan'][$this->status] ?? $this->status;
    }

    /** Kamar sharing: harga yang tertera adalah harga PER ORANG. */
    public function getIsSharingAttribute(): bool
    {
        return $this->max_occupants >= 2;
    }

    public function getPriceUnitAttribute(): string
    {
        return $this->is_sharing ? '/orang/bln' : '/bln';
    }

    /** Total sewa satu kamar kalau dihuni penuh (mis. 350rb x 2 = 700rb). */
    public function getRoomTotalAttribute(): int
    {
        return $this->price * max(1, (int) $this->max_occupants);
    }

    public function getWhatsappMessageAttribute(): string
    {
        return "Halo, saya tertarik dengan {$this->name} yang saya lihat di KostKita. Apakah kamar masih tersedia?";
    }
}
