<?php

namespace App\Http\Controllers;

use App\Models\ChatPesan;
use App\Models\Layanan;
use App\Models\PenyediaJasa;
use App\Models\RekamMedis;
use App\Models\Ulasan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // Beranda untuk tamu & pemilik hewan; mitra dan admin langsung ke dashboard masing-masing
        if ($user && ! $user->isPemilik()) {
            return redirect($user->halamanAwal());
        }
        $mitra = $this->mitraTerverifikasi();

        // Data milik pemilik yang sedang login (tamu tidak melihat data orang lain)
        $pesananAktif = null;
        $chatTerakhir = null;
        $rekamContoh = null;

        if ($user?->isPemilik()) {
            $pesananAktif = $user->pemesanan()
                ->with(['penyediaJasa.user', 'hewan'])
                ->whereIn('status', ['Dalam Perjalanan', 'Diterima'])
                ->oldest('id_pemesanan')
                ->first();

            $chatTerakhir = ChatPesan::with('penyediaJasa.user')
                ->where('id_pemilik', $user->id)
                ->latest('id')
                ->first();

            $rekamContoh = RekamMedis::with(['hewan', 'penyediaJasa.user'])
                ->where('id_user', $user->id)
                ->latest('id')
                ->first();
        }

        return view('pemilik.beranda', [
            'mitra' => $mitra,
            'mitraUnggulan' => $mitra->first(),
            'mitraJs' => $this->mitraUntukKonfigurator($mitra),
            'lokasi' => config('gopet.lokasi_bandung'),
            'ulasan' => Ulasan::with('penyediaJasa.user')->latest('id')->take(3)->get(),
            'pesananAktif' => $pesananAktif,
            'posisiAktif' => $pesananAktif?->posisiSekarang(),
            'chatTerakhir' => $chatTerakhir,
            'rekamContoh' => $rekamContoh,
        ]);
    }

    public function layanan(): View
    {
        return view('pemilik.layanan', [
            'layanan' => Layanan::tampil()->orderBy('id_layanan')->get(),
            'mitra' => $this->mitraTerverifikasi(),
        ]);
    }

    public function tentang(): View
    {
        return view('pemilik.tentang', [
            'faq' => config('gopet.faq'),
        ]);
    }

    private function mitraTerverifikasi()
    {
        return PenyediaJasa::with('user')->diKatalog()->orderBy('id_penyedia')->get();
    }

    /** Data ringkas mitra untuk dihitung jaraknya di browser (Alpine.js). */
    private function mitraUntukKonfigurator($mitra): array
    {
        return $mitra->map(fn (PenyediaJasa $m) => [
            'id' => $m->id,
            'nama' => $m->nama,
            'jenis' => $m->jenis_label,
            'spesialis' => $m->spesialis,
            'bio' => $m->bio,
            'status' => $m->status_ketersediaan,
            'lat' => $m->lat,
            'lng' => $m->lng,
            'rating' => $m->rating_rata,
            'klinik' => $m->nama_klinik ?: $m->spesialis,
            'pengalaman' => $m->pengalaman_tahun,
            'dokumen' => $m->dokumen_ref,
            'tarif' => $m->tarif,
            'foto' => $m->foto_url,
        ])->values()->all();
    }
}
