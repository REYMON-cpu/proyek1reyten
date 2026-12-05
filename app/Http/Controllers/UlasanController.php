<?php

namespace App\Http\Controllers;

use App\Models\Pemesanan;
use App\Models\PenyediaJasa;
use App\Models\Ulasan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UlasanController extends Controller
{
    /** Ulasan umum dari form "Bagikan Pengalaman Anda" di beranda. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_hewan' => ['required', 'string', 'max:100'],
            'penyedia_jasa_id' => ['required', 'exists:penyedia_jasa,id_penyedia'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'pengalaman' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($data, $request) {
            Ulasan::create([
                'id_user' => $request->user()->id,
                'id_penyedia' => $data['penyedia_jasa_id'],
                'nama_pemilik' => $request->user()->name,
                'nama_hewan' => $data['nama_hewan'],
                'rating' => $data['rating'],
                'pengalaman' => $data['pengalaman'],
            ]);

            PenyediaJasa::lockForUpdate()->find($data['penyedia_jasa_id'])->catatRating($data['rating']);
        });

        return redirect(route('beranda').'#cerita')->with('ulasan_terkirim', true);
    }

    /** Ulasan dari tombol "Ulas" di riwayat (hanya pesanan Selesai, sekali per pesanan). */
    public function storeDariPesanan(Request $request, Pemesanan $pemesanan): RedirectResponse
    {
        abort_unless($pemesanan->id_user === $request->user()->id, 404);

        if (! $pemesanan->bisaDiulas()) {
            return redirect()->route('riwayat')->with('status', 'Pesanan ini belum selesai atau sudah pernah diulas.');
        }

        $data = $request->validateWithBag('ulasan', [
            'rating' => ['required', 'integer', 'between:1,5'],
            'pengalaman' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($data, $request, $pemesanan) {
            $pemesanan->load(['hewan', 'penyediaJasa']);

            Ulasan::create([
                'id_user' => $request->user()->id,
                'id_penyedia' => $pemesanan->id_penyedia,
                'id_pemesanan' => $pemesanan->id,
                'nama_pemilik' => $request->user()->name,
                'nama_hewan' => "{$pemesanan->hewan->nama_hewan} ({$pemesanan->hewan->jenis})",
                'rating' => $data['rating'],
                'pengalaman' => $data['pengalaman'],
            ]);

            $pemesanan->update(['sudah_diulas' => true]);
            PenyediaJasa::lockForUpdate()->find($pemesanan->id_penyedia)->catatRating($data['rating']);
        });

        return redirect()->route('riwayat')->with('status', 'Terima kasih! Ulasan Anda sudah tersimpan.');
    }
}
