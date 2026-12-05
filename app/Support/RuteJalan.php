<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Mengambil rute yang mengikuti jalan raya dari layanan OSRM (OpenStreetMap, gratis, tanpa API key).
 * Kalau internet / layanan sedang tidak bisa diakses, hasilnya null dan aplikasi memakai garis lurus.
 */
class RuteJalan
{
    public const URL = 'https://router.project-osrm.org/route/v1/driving/';

    /**
     * @return array{titik: array<int, array{lat: float, lng: float}>, jarak_km: float, menit: int}|null
     */
    public static function ambil(float $dariLat, float $dariLng, float $keLat, float $keLng): ?array
    {
        $kunci = 'rute-jalan:'.md5(implode(',', array_map(fn ($n) => round($n, 5), [$dariLat, $dariLng, $keLat, $keLng])));

        // Rute yang sama disimpan 7 hari supaya tidak bolak-balik memanggil layanan luar
        $hasil = Cache::remember($kunci, now()->addDays(7), function () use ($dariLat, $dariLng, $keLat, $keLng) {
            try {
                $res = Http::timeout(6)->get(self::URL."{$dariLng},{$dariLat};{$keLng},{$keLat}", [
                    'overview' => 'full',
                    'geometries' => 'geojson',
                ]);

                $rute = $res->json('routes.0');
                if (! $res->ok() || ! $rute) {
                    return false;
                }

                // GeoJSON memakai urutan [lng, lat]
                $titik = array_map(fn ($k) => ['lat' => round($k[1], 6), 'lng' => round($k[0], 6)], $rute['geometry']['coordinates']);

                return [
                    'titik' => self::sederhanakan($titik, 150),
                    'jarak_km' => round($rute['distance'] / 1000, 1),
                    'menit' => (int) ceil($rute['duration'] / 60),
                ];
            } catch (Throwable) {
                return false;
            }
        });

        // false = gagal (tidak disimpan lama supaya bisa dicoba lagi)
        if ($hasil === false) {
            Cache::forget($kunci);

            return null;
        }

        return $hasil;
    }

    /** Ambil maksimal $maks titik (titik awal & akhir selalu ikut) supaya data tidak terlalu besar. */
    private static function sederhanakan(array $titik, int $maks): array
    {
        $n = count($titik);
        if ($n <= $maks) {
            return $titik;
        }

        $hasil = [];
        for ($i = 0; $i < $maks; $i++) {
            $hasil[] = $titik[(int) round($i * ($n - 1) / ($maks - 1))];
        }

        return $hasil;
    }
}
