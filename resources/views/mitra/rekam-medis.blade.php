@extends('layouts.mitra')

@section('judul', $mitra->isDokter() ? 'Rekam Medis' : 'Catatan Harian')

@section('content')
@php
    $dokter = $mitra->isDokter();
    $modalAwal = $errors->catatan->any() && old('_modal_url')
        ? ['jenis' => old('_modal_jenis'), 'url' => old('_modal_url'), 'judul' => old('_modal_judul'), 'sub' => old('_modal_sub')] : null;
@endphp
<div x-data="{ modal: @js($modalAwal), cari: '' }" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    {{-- Kiri: cara kerja + yang perlu dicatat --}}
    <div class="lg:col-span-5 space-y-4" data-muncul>
        <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-2">
            <h2 class="text-sm font-bold text-slate-900">{{ $dokter ? 'Cara Menulis Rekam Medis' : 'Cara Menulis Catatan Harian' }}</h2>
            <p class="text-xs text-slate-600 leading-relaxed">
                Catatan ditulis saat menekan <strong>Selesaikan</strong> di menu Jadwal, jadi setiap catatan selalu terhubung ke satu kunjungan dan anabul yang benar.
                Catatan langsung bisa dibaca pemilik di menu Riwayat.
            </p>
            <a href="{{ route('mitra.jadwal') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#14533C] hover:underline">
                <span>Buka Jadwal</span>
                <x-icon name="arrow-right" class="w-3.5 h-3.5" />
            </a>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-900">Kunjungan Selesai Tanpa Catatan ({{ $perluCatatan->count() }})</h2>
            </div>
            @forelse ($perluCatatan as $p)
                <div class="p-5 flex items-center justify-between gap-3 border-b border-slate-200/70 last:border-b-0 text-xs">
                    <div class="min-w-0">
                        <p class="font-bold text-slate-900">{{ $p->hewan->nama_hewan }} <span class="font-normal text-slate-500">· {{ $p->pemilik->name }}</span></p>
                        <p class="text-slate-500 mt-0.5 font-mono tabular-nums">{{ $p->kode_booking }} · {{ $p->tanggal->translatedFormat('d M Y') }}</p>
                    </div>
                    @include('mitra.partials.aksi-pesanan', ['p' => $p, 'kecil' => true])
                </div>
            @empty
                <div class="p-8 text-center text-xs text-slate-500">Semua kunjungan selesai sudah punya catatan. 👍</div>
            @endforelse
        </div>
    </div>

    {{-- Kanan: arsip --}}
    <div class="lg:col-span-7 bg-white border border-slate-200 rounded-2xl overflow-hidden" data-muncul="0.08">
        <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm font-bold text-slate-900">Arsip {{ $dokter ? 'Rekam Medis Pasien' : 'Catatan Harian Penitipan' }} ({{ $arsip->count() }})</h2>
            <div class="relative">
                <span class="absolute left-3 top-2.5"><x-icon name="search" class="w-4 h-4 text-slate-400" /></span>
                <input type="text" x-model="cari" placeholder="Cari anabul, pemilik, diagnosis..."
                       class="pl-9 pr-3 py-2 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C] w-56">
            </div>
        </div>
        @forelse ($arsip as $r)
            @php $teks = strtolower($r->nama_anabul.' '.$r->nama_pemilik_hewan.' '.$r->diagnosis.' '.$r->tindakan); @endphp
            <div x-show="!cari.trim() || @js($teks).includes(cari.trim().toLowerCase())" class="p-5 space-y-1.5 text-xs border-b border-slate-200/70 last:border-b-0">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-slate-900">{{ $r->nama_anabul }} ({{ $r->ras_anabul }}) <span class="font-normal text-slate-500">· {{ $r->nama_pemilik_hewan }}</span></span>
                    <span class="font-mono text-slate-500 tabular-nums">{{ $r->tanggal?->translatedFormat('d M Y') ?? '-' }}</span>
                </div>
                <p class="text-[11px] text-slate-400">{{ $r->jenis_layanan }} · {{ $r->tipe }}</p>
                <p class="text-[#14533C] font-semibold">{{ $r->diagnosis }}</p>
                <p class="text-slate-700">{{ $r->tindakan }}</p>
                <p class="text-slate-500">{{ $r->catatan }}</p>
            </div>
        @empty
            <div class="p-10 text-center text-xs text-slate-500">Belum ada catatan.</div>
        @endforelse
    </div>

    @include('mitra.partials.modal-aksi')
</div>
@endsection
