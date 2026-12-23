@extends('layouts.mitra')

@section('judul', 'Penghasilan & Pajak')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" data-muncul-grup>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs text-slate-500">Total Tarif Bruto Layanan</p>
            <p class="text-xl font-bold font-mono tabular-nums text-slate-900 mt-1" x-data="angkaNaik({{ $ringkasan['bruto'] }}, '', true)" x-text="tampil">@rupiah($ringkasan['bruto'])</p>
            <p class="text-[11px] text-slate-500 mt-1">Dari kunjungan yang sudah selesai</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs text-slate-500">Total Potongan Pajak (5%)</p>
            <p class="text-xl font-bold font-mono tabular-nums text-red-700 mt-1">-<span x-data="angkaNaik({{ $ringkasan['pajak'] }}, '', true)" x-text="tampil">@rupiah($ringkasan['pajak'])</span></p>
            <p class="text-[11px] text-slate-500 mt-1">Asumsi perhitungan simulasi</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs text-slate-500">Total Hak Bersih Mitra</p>
            <p class="text-xl font-bold font-mono tabular-nums text-[#14533C] mt-1" x-data="angkaNaik({{ $ringkasan['bersih'] }}, '', true)" x-text="tampil">@rupiah($ringkasan['bersih'])</p>
            <p class="text-[11px] text-slate-500 mt-1">Termasuk 100% transport (@rupiah($ringkasan['transport']))</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs text-slate-500">Sudah Dicairkan Admin</p>
            <p class="text-xl font-bold font-mono tabular-nums text-slate-900 mt-1" x-data="angkaNaik({{ $ringkasan['sudahCair'] }}, '', true)" x-text="tampil">@rupiah($ringkasan['sudahCair'])</p>
            <p class="text-[11px] text-slate-500 mt-1">Siap dicairkan: @rupiah($ringkasan['siapCair'])</p>
        </div>
    </div>

    @if ($ringkasan['estimasiBerjalan'] > 0)
        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900" data-muncul>
            Estimasi tambahan dari kunjungan yang masih berjalan: <strong class="font-mono">@rupiah($ringkasan['estimasiBerjalan'])</strong> (masuk hitungan setelah kunjungan selesai).
        </div>
    @endif

    @if (count($grafik))
        <div class="bg-white border border-slate-200 rounded-2xl p-5" data-muncul>
            <p class="text-sm font-bold text-slate-900">Grafik Penghasilan Bersih vs Potongan Pajak (5%) per Kunjungan</p>
            <p class="text-xs text-slate-500 mt-0.5">Arahkan kursor ke batang untuk melihat rinciannya.</p>
            <div class="mt-4">
                <x-grafik-batang-tumpuk :data="$grafik" />
            </div>
        </div>
    @endif

    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden" data-muncul>
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="text-sm font-bold text-slate-900">Rincian Pembayaran Masuk Admin &amp; Potongan Pajak</h2>
            <p class="text-xs text-slate-500 mt-0.5">Pembayaran tunai diterima langsung oleh mitra. Pembayaran online memiliki catatan penyaluran admin. Potongan 5% merupakan asumsi simulasi proyek; sistem tidak mentransfer dana otomatis.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold text-slate-500">
                        <th class="py-3 px-4">Kode &amp; Tanggal</th>
                        <th class="py-3 px-4">Pelanggan &amp; Layanan</th>
                        <th class="py-3 px-4 text-right">Tarif Bruto</th>
                        <th class="py-3 px-4 text-right">Pajak (5%)</th>
                        <th class="py-3 px-4 text-right">Transport</th>
                        <th class="py-3 px-4 text-right">Bersih Mitra</th>
                        <th class="py-3 px-4">Pencairan Admin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/70 text-xs">
                    @forelse ($transaksi as $p)
                        <tr class="hover:bg-slate-50/60">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="font-mono font-bold text-slate-900 tabular-nums">{{ $p->kode_booking }}</div>
                                <div class="text-slate-500 mt-0.5 tabular-nums">{{ $p->tanggal->translatedFormat('d M Y') }} · <span class="{{ $p->warnaStatus() }}">{{ $p->status }}</span></div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-900">{{ $p->pemilik->name }}</div>
                                <div class="text-slate-500 mt-0.5">{{ $p->layanan->nama_layanan }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono tabular-nums text-slate-800 whitespace-nowrap">@rupiah($p->tarif_layanan)</td>
                            <td class="py-3.5 px-4 text-right font-mono tabular-nums text-red-700 whitespace-nowrap">-@rupiah($p->potongan_pajak)</td>
                            <td class="py-3.5 px-4 text-right font-mono tabular-nums text-slate-600 whitespace-nowrap">+@rupiah($p->biaya_transport)</td>
                            <td class="py-3.5 px-4 text-right font-mono font-bold tabular-nums text-[#14533C] whitespace-nowrap">@rupiah($p->pendapatan_bersih_mitra)</td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-semibold {{ $p->status_pencairan === 'Sudah Dicairkan' ? 'text-emerald-700' : ($p->status_pencairan === 'Siap Dicairkan' ? 'text-amber-700' : 'text-slate-600') }}">{{ $p->status_pencairan }}</span>
                                @if ($p->waktu_pencairan)
                                    <div class="text-[11px] text-slate-400 mt-0.5 tabular-nums">{{ $p->waktu_pencairan->translatedFormat('d M Y, H:i') }} WIB</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-10 text-center text-slate-500">Belum ada transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
