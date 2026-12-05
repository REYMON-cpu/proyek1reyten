@extends('layouts.app')

@section('title', 'Pesanan '.$p->kode_booking.' — GoPet')

@section('content')
@php
    $tunai = $p->metode_pembayaran === 'Tunai (Cash)';
    $lunas = $p->status_pembayaran === 'Lunas';
@endphp
<section class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h1 class="text-lg font-bold text-slate-900">Pemesanan Berhasil Dikirim</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ $p->penyediaJasa->nama }} · {{ $p->penyediaJasa->jenis }} · @rupiah($p->tarif_layanan)</p>
        </div>

        <div class="p-6 py-8 text-center space-y-4">
            <div class="w-14 h-14 rounded-full bg-emerald-50 text-[#14533C] flex items-center justify-center mx-auto">
                <x-icon name="circle-check" class="w-8 h-8" />
            </div>
            <div>
                <p class="text-xs font-mono text-slate-500 tabular-nums">{{ $p->kode_booking }}</p>
                <h2 class="text-xl font-bold text-slate-900 mt-1">
                    @if ($tunai)
                        Pesanan Diterima · Pembayaran Tunai di Lokasi
                    @elseif ($lunas)
                        Pembayaran via {{ $p->metode_pembayaran }} Berhasil
                    @else
                        Pesanan {{ $p->status }} · Pembayaran {{ $p->status_pembayaran }}
                    @endif
                </h2>
                <p class="text-sm text-slate-600 mt-2 max-w-md mx-auto">
                    Jadwal kunjungan sudah dikirim ke {{ $p->penyediaJasa->nama }}
                    ({{ number_format($p->jarak_km, 1) }} km · estimasi perjalanan ~{{ $p->eta_menit }} menit).
                    Status pesanan: <strong class="text-amber-700">{{ $p->status }}</strong> sampai mitra mengonfirmasi.
                </p>
            </div>

            <div class="max-w-md mx-auto text-left p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2 text-xs">
                <div class="flex justify-between text-slate-600"><span>Anabul</span><span class="font-semibold text-slate-900">{{ $p->hewan->nama_hewan }} ({{ $p->hewan->jenis }})</span></div>
                <div class="flex justify-between text-slate-600"><span>Layanan</span><span class="font-semibold text-slate-900">{{ $p->layanan->nama_layanan }}</span></div>
                <div class="flex justify-between text-slate-600"><span>Jadwal</span><span class="font-semibold text-slate-900">{{ $p->tanggal->translatedFormat('d M Y') }} · {{ $p->jam }}</span></div>
                <div class="pt-2 border-t border-slate-200 flex justify-between font-bold text-slate-900">
                    <span>Total ({{ $p->metode_pembayaran }})</span>
                    <span class="font-mono tabular-nums text-[#14533C]">@rupiah($p->total_bayar)</span>
                </div>
                <p class="text-[11px] {{ $p->warnaPembayaran() }} font-semibold">
                    {{ $p->status_pembayaran }}@if ($lunas && $p->waktu_bayar) · {{ $p->waktu_bayar->translatedFormat('d M Y, H:i') }} WIB @endif
                </p>
            </div>

            <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('riwayat') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#14533C] text-white text-sm font-semibold hover:bg-[#0F3F2E]">
                    <x-icon name="file-text" class="w-4 h-4" />
                    <span>Lihat Riwayat &amp; Invoice</span>
                </a>
                <a href="{{ route('gps') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-slate-200 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    <x-icon name="navigation" class="w-4 h-4" />
                    <span>Pantau Lacak GPS</span>
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
