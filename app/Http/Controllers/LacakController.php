<?php

namespace App\Http\Controllers;

use App\Models\Pemesanan;
use App\Models\PenyediaJasa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Halaman Lacak GPS untuk pemilik hewan. */
class LacakController extends Controller
{
    public function index(Request $request): View
    {
        $aktif = $request->user()->pemesanan()
            ->with(['penyediaJasa.user', 'hewan', 'layanan'])
            ->whereIn('status', Pemesanan::kodeStatus(['Diterima', 'Dalam Perjalanan', 'Sedang Dilayani']))
            // Yang sedang di jalan ditaruh paling depan
            ->orderByRaw("CASE status WHEN 'Dalam Perjalanan' THEN 0 WHEN 'Berlangsung' THEN 1 ELSE 2 END")
            ->orderBy('tanggal')
            ->get();

        $terpilih = $aktif->firstWhere('id', (int) $request->query('pesanan')) ?? $aktif->first();

        // Data lama / contoh yang rutenya masih garis lurus → ganti dengan rute jalan raya
        $terpilih?->perbaikiRuteKeJalan();

        return view('pemilik.lacak', [
            'aktif' => $aktif,
            'p' => $terpilih,
            'posisi' => $terpilih?->posisiSekarang(),
            'menungguKonfirmasi' => $request->user()->pemesanan()->where('status', Pemesanan::kodeStatus('Menunggu Konfirmasi'))->count(),
            'mitraKlinik' => PenyediaJasa::with('user')->diKatalog()->orderBy('id_penyedia')->get(),
        ]);
    }

    /** Dipanggil tiap beberapa detik oleh peta untuk menggerakkan penanda mitra. */
    public function posisi(Request $request, Pemesanan $pemesanan): JsonResponse
    {
        abort_unless($pemesanan->id_user === $request->user()->id, 404);

        return response()->json($pemesanan->posisiSekarang());
    }

    /**
     * Cadangan kalau server tidak bisa mengambil rute jalan (misal PHP belum punya sertifikat SSL):
     * browser mengambil rute dari OSRM lalu mengirimkannya ke sini.
     * Hanya diterima kalau rute tersimpan masih garis lurus dan ujung-ujungnya cocok dengan asal & tujuan.
     */
    public function simpanRute(Request $request, Pemesanan $pemesanan): JsonResponse
    {
        abort_unless($pemesanan->id_user === $request->user()->id, 404);

        $data = $request->validate([
            'titik' => ['required', 'array', 'min:2', 'max:200'],
            'titik.*.lat' => ['required', 'numeric', 'between:-7.3,-6.6'],
            'titik.*.lng' => ['required', 'numeric', 'between:107.3,107.9'],
            'jarak_km' => ['required', 'numeric', 'min:0', 'max:60'],
        ]);

        if (! $pemesanan->ruteMasihLurus()) {
            return response()->json(['disimpan' => false, 'rute' => $pemesanan->rute_waypoints]);
        }

        $titik = array_map(fn ($t) => ['lat' => round((float) $t['lat'], 6), 'lng' => round((float) $t['lng'], 6)], $data['titik']);
        $asal = $pemesanan->rute_waypoints[0] ?? ['lat' => (float) $pemesanan->mitra_lat, 'lng' => (float) $pemesanan->mitra_lng];
        $tujuan = ['lat' => (float) $pemesanan->tujuan_lat, 'lng' => (float) $pemesanan->tujuan_lng];

        // Ujung rute harus dekat (≤ 400 m) dengan klinik & rumah supaya data tidak bisa diakali
        $dekat = fn ($a, $b) => \App\Support\GeoJarak::jarakKm($a['lat'], $a['lng'], $b['lat'], $b['lng']) <= 0.4;
        abort_unless($dekat($titik[0], $asal) && $dekat(end($titik), $tujuan), 422, 'Rute tidak cocok dengan pesanan.');

        $pemesanan->update([
            'rute_waypoints' => $titik,
            'jarak_km' => max((float) $pemesanan->jarak_km, round((float) $data['jarak_km'], 1)),
        ]);

        return response()->json(['disimpan' => true]);
    }
}
