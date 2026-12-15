<?php

namespace App\Support;

class Format
{
    public static function rupiah(int|float|null $amount): string
    {
        return 'Rp' . number_format((int) ($amount ?? 0), 0, ',', '.');
    }

    public static function distance(?float $km): string
    {
        if ($km === null) {
            return '-';
        }

        return $km < 1 ? round($km * 1000 / 10) * 10 . ' m' : number_format($km, 1, ',', '.') . ' km';
    }

    /** Ubah 0812xxxx / +62812xxxx / 812xxxx menjadi 62812xxxx untuk tautan wa.me */
    public static function waNumber(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (str_starts_with($digits, '62')) {
            return $digits;
        }

        return '62' . $digits;
    }

    /** Jarak garis lurus (km) memakai rumus Haversine */
    public static function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /** Operator pencarian teks: ILIKE di PostgreSQL (Supabase) agar tidak peka huruf besar/kecil, LIKE di MySQL/SQLite. */
    public static function likeOp(): string
    {
        return \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
    }
}
