@extends('layouts.mitra')

@section('judul', 'Dashboard')

@section('content')
@php
    $modalAwal = $errors->catatan->any() && old('_modal_url')
        ? ['jenis' => old('_modal_jenis'), 'url' => old('_modal_url'), 'judul' => old('_modal_judul'), 'sub' => old('_modal_sub')] : null;
@endphp
<div x-data="{ modal: @js($modalAwal) }" class="space-y-6">
    {{-- 4 KPI --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" data-muncul-grup>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs text-slate-500">Menunggu Konfirmasi</p>
            <p class="text-2xl font-bold font-mono tabular-nums text-slate-900 mt-1" x-data="angkaNaik({{ $jumlahMenunggu }})" x-text="tampil">{{ $jumlahMenunggu }}</p>
            <p class="text-[11px] text-amber-700 mt-1">Perlu respon segera</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs text-slate-500">Kunjungan Aktif</p>
            <p class="text-2xl font-bold font-mono tabular-nums text-slate-900 mt-1" x-data="angkaNaik({{ $jumlahAktif }})" x-text="tampil">{{ $jumlahAktif }}</p>
            <p class="text-[11px] text-[#14533C] mt-1">GPS sinkron saat berangkat</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs text-slate-500">Pendapatan Bersih (Pasca Pajak)</p>
            <p class="text-2xl font-bold font-mono tabular-nums text-slate-900 mt-1" x-data="angkaNaik({{ $ringkasan['bersih'] }}, '', true)" x-text="tampil">@rupiah($ringkasan['bersih'])</p>
            <p class="text-[11px] text-slate-500 mt-1 tabular-nums">Potongan pajak Admin 5%: @rupiah($ringkasan['pajak'])</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs text-slate-500">Tarif Resmi Saat Ini</p>
            <p class="text-2xl font-bold font-mono tabular-nums text-[#14533C] mt-1" x-data="angkaNaik({{ $mitra->tarif }}, '', true)" x-text="tampil">@rupiah($mitra->tarif)</p>
            <p class="text-[11px] text-slate-500 mt-1">{{ $jumlahSelesai }} kunjungan selesai</p>
        </div>
    </div>

    @if (count($grafik))
        <div class="bg-white border border-slate-200 rounded-2xl p-5" data-muncul>
            <p class="text-sm font-bold text-slate-900">Grafik Penghasilan Bersih vs Potongan Pajak (5%) per Kunjungan</p>
            <p class="text-xs text-slate-500 mt-0.5">Rincian dana bersih yang disalurkan Admin dan potongan pajak jasa mitra per kode booking.</p>
            <div class="mt-4">
                <x-grafik-batang-tumpuk :data="$grafik" />
            </div>
        </div>
    @endif

    {{-- Antrian --}}
    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden" data-muncul>
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Permintaan &amp; Jadwal Terdekat</h2>
                <p class="text-xs text-slate-500 mt-0.5">Pembayaran pelanggan diterima oleh Admin GoPet dan disalurkan ke Anda setelah dipotong pajak 5%.</p>
            </div>
            <a href="{{ route('mitra.jadwal') }}" class="text-xs font-semibold text-[#14533C] hover:underline whitespace-nowrap">Lihat Semua Jadwal</a>
        </div>

        @forelse ($antrian as $p)
            <div class="p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200/70 last:border-b-0">
                <div class="space-y-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="font-mono font-bold text-slate-900 tabular-nums">{{ $p->kode_booking }}</span>
                        <span class="text-slate-300">·</span>
                        <span class="font-semibold text-slate-800">{{ $p->hewan->nama_hewan }} ({{ $p->hewan->ras }})</span>
                        <span class="text-slate-300">·</span>
                        <span class="text-slate-600">Pemilik: {{ $p->pemilik->name }}</span>
                    </div>
                    @if ($p->skriningLuka)
                        <div>@include('mitra.partials.cek-luka', ['p' => $p])</div>
                    @endif
                    @if ($p->keluhanTampil() !== '')
                        <p class="text-xs text-slate-600">{{ $p->keluhanTampil() }}</p>
                    @endif
                    <p class="text-[11px] text-slate-500 flex items-center gap-1.5">
                        <x-icon name="map-pin" class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                        <span>{{ $p->tanggal->translatedFormat('d M Y') }} {{ $p->jam }} · {{ $p->alamat }}</span>
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <span class="text-xs font-semibold mr-1 {{ $p->warnaStatus() }}">{{ $p->status }}</span>
                    @include('mitra.partials.aksi-pesanan', ['p' => $p, 'kecil' => false])
                </div>
            </div>
        @empty
            <div class="p-10 text-center text-sm text-slate-600">Belum ada pesanan yang perlu ditangani. 🎉</div>
        @endforelse
    </div>

    @include('mitra.partials.modal-aksi')
</div>
@endsection
