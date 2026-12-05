@extends('layouts.mitra')

@section('judul', $mitra->isDokter() ? 'Jadwal Konsultasi' : 'Jadwal Penitipan')

@section('content')
@php
    $modalAwal = $errors->catatan->any() && old('_modal_url')
        ? ['jenis' => old('_modal_jenis'), 'url' => old('_modal_url'), 'judul' => old('_modal_judul'), 'sub' => old('_modal_sub')] : null;
    $hitung = fn ($st) => $st === 'Semua' ? $pesanan->count() : ($st === 'Aktif' ? $pesanan->filter(fn ($p) => $p->isAktif())->count() : $pesanan->where('status', $st)->count());
@endphp
<div x-data="{ modal: @js($modalAwal), filter: 'Aktif' }" class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs text-slate-600">Kelola status kunjungan agar pemilik hewan dapat melacak posisi Anda secara langsung. Status harus dilalui berurutan.</p>
        <div class="inline-flex items-center gap-1 p-1 bg-slate-100 rounded-lg">
            @foreach (['Aktif', 'Menunggu Konfirmasi', 'Selesai', 'Dibatalkan', 'Semua'] as $f)
                <button type="button" @click="filter = '{{ $f }}'"
                        :class="filter === '{{ $f }}' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                        class="px-3 py-1.5 text-xs font-semibold rounded-md cursor-pointer whitespace-nowrap">{{ $f === 'Menunggu Konfirmasi' ? 'Menunggu' : $f }} ({{ $hitung($f) }})</button>
            @endforeach
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden" data-muncul>
        @if ($pesanan->isEmpty())
            <div class="p-10 text-center text-sm text-slate-600">Belum ada pesanan masuk.</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold text-slate-500">
                            <th class="py-3 px-4">Kode &amp; Jadwal</th>
                            <th class="py-3 px-4">Pemilik &amp; Anabul</th>
                            <th class="py-3 px-4">Alamat &amp; Keluhan</th>
                            <th class="py-3 px-4">Pembayaran (Escrow Admin)</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/70 text-xs">
                        @foreach ($pesanan as $p)
                            <tr x-show="filter === 'Semua' || (filter === 'Aktif' ? {{ $p->isAktif() ? 'true' : 'false' }} : filter === @js($p->status))" class="hover:bg-slate-50/60 align-top">
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="font-mono font-bold text-slate-900 tabular-nums">{{ $p->kode_booking }}</div>
                                    <div class="text-slate-500 mt-0.5 tabular-nums">{{ $p->tanggal->translatedFormat('d M Y') }} · {{ $p->jam }}</div>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="font-semibold text-slate-900">{{ $p->pemilik->name }}</div>
                                    <div class="text-slate-600 mt-0.5">{{ $p->hewan->nama_hewan }} ({{ $p->hewan->ras }})</div>
                                    <div class="text-slate-400 mt-0.5">{{ $p->pemilik->no_hp }}</div>
                                </td>
                                <td class="py-3.5 px-4 min-w-[16rem] max-w-sm">
                                    <div class="text-slate-800">{{ $p->alamat }}</div>
                                    <div class="text-slate-500 mt-0.5">Patokan: {{ $p->patokan }}</div>
                                    <div class="text-slate-600 mt-1">{{ $p->keluhanTampil() }}</div>
                                    @if ($p->skriningLuka)
                                        <div class="mt-1.5">@include('mitra.partials.cek-luka', ['p' => $p])</div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="font-mono font-semibold text-slate-900 tabular-nums">Bersih: @rupiah($p->pendapatan_bersih_mitra)</div>
                                    <div class="text-slate-500 mt-0.5 tabular-nums">{{ $p->metode_pembayaran }} · Potong Pajak {{ $p->pajak_persen }}%</div>
                                    <div class="mt-0.5 font-medium {{ $p->warnaPembayaran() }}">{{ $p->status_pembayaran }}</div>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="font-semibold {{ $p->warnaStatus() }}">{{ $p->status }}</span>
                                    @if ($p->status === 'Dibatalkan')
                                        <div class="text-[11px] text-slate-400 mt-0.5 max-w-[12rem] whitespace-normal">{{ $p->alasan_batal }}</div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    @include('mitra.partials.aksi-pesanan', ['p' => $p, 'kecil' => true])
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @include('mitra.partials.modal-aksi')
</div>
@endsection
