<?php

namespace App\Http\Controllers;

use App\Models\Pemesanan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RiwayatController extends Controller
{
    public function index(Request $request): View
    {
        Pemesanan::batalkanYangKedaluwarsa();

        $user = $request->user();

        $pesanan = $user->pemesanan()
            ->with(['penyediaJasa.user', 'layanan', 'hewan'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id_pemesanan')
            ->get();

        $rekamMedis = $user->rekamMedis()
            ->with(['hewan', 'penyediaJasa.user'])
            ->orderByDesc('id')
            ->get();

        $hewan = $user->hewan()
            ->withCount(['pemesanan', 'rekamMedis'])
            ->orderBy('id_hewan')
            ->get();

        // Ringkasan biaya: pesanan yang tidak dibatalkan
        $valid = $pesanan->where('status', '!=', 'Dibatalkan');

        $tab = $request->query('tab', session('tab', 'pesanan'));

        return view('pemilik.riwayat', [
            'pesanan' => $pesanan,
            'rekamMedis' => $rekamMedis,
            'hewan' => $hewan,
            'tab' => in_array($tab, ['pesanan', 'medis', 'anabul'], true) ? $tab : 'pesanan',
            'grafik' => $valid->take(6)->reverse()->values(),
            'totalDokter' => $valid->filter(fn ($p) => $p->penyediaJasa?->isDokter())->sum('total_bayar'),
            'totalSitter' => $valid->filter(fn ($p) => $p->penyediaJasa && ! $p->penyediaJasa->isDokter())->sum('total_bayar'),
        ]);
    }
}
