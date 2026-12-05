<?php

namespace App\Support;

/**
 * Perhitungan jarak, ETA, dan ongkos transport kunjungan di Kota Bandung.
 * Rumusnya sama dengan yang dipakai Konfigurator Cepat di beranda (versi JavaScript).
 */
class GeoJarak
{
    /** Jarak Haversine (km) x 1.28 sebagai koreksi jalan perkotaan, minimal 0.5 km. */
    public static function jarakKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        $km = $r * 2 * atan2(sqrt($a), sqrt(1 - $a)) * 1.28;

        return max(0.5, round($km, 1));
    }

    /** Estimasi waktu tiba (menit). */
    public static function etaMenit(float $jarakKm): int
    {
        return max(6, (int) round($jarakKm * 3.8 + 4));
    }

    /** Rp10.000 untuk <= 1.5 km, lalu +Rp3.000/km, dibulatkan ke Rp500. */
    public static function ongkosTransport(float $jarakKm): int
    {
        $raw = 10000 + max(0, $jarakKm - 1.5) * 3000;

        return max(10000, (int) (round($raw / 500) * 500));
    }
}
