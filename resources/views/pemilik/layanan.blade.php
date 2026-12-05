@extends('layouts.app')

@section('title', 'Layanan — GoPet Bandung')

@section('content')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-10">
    {{-- Paket layanan --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" data-muncul-grup>
        @foreach ($layanan as $l)
            <div class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col justify-between gap-3">
                <div>
                    <div class="flex items-center justify-between text-xs text-slate-500">
                        <span class="font-semibold text-[#14533C]">{{ $l->kategori }}</span>
                        <span class="tabular-nums">{{ $l->durasi_menit }} mnt</span>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900 mt-1.5">{{ $l->nama_layanan }}</h3>
                    <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">{{ $l->deskripsi }}</p>
                </div>
                <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-xs text-slate-500">Mulai dari</span>
                    <span class="text-sm font-bold font-mono tabular-nums text-slate-900">@rupiah($l->harga_dasar)</span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Katalog mitra --}}
    @php
        $daftarFilter = $mitra->map(fn ($m) => [
            'jenis' => $m->jenis,
            'teks' => strtolower($m->nama.' '.$m->spesialis.' '.$m->lokasi_base),
        ])->values()->all();
    @endphp
    <div x-data="direktoriMitra(@js($daftarFilter))" class="space-y-6">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold text-[#14533C]">Tenaga Profesional Terverifikasi</p>
                <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight mt-1">Pilih Dokter Hewan atau Pet Sitter</h2>
                <p class="text-sm text-slate-600 mt-1">Seluruh mitra telah melewati pemeriksaan STRV/SIP, KTP, dan SKCK untuk kunjungan area Bandung.</p>
            </div>
            @include('partials.filter-mitra', ['placeholder' => 'Cari nama atau keahlian...', 'lebar' => 'w-56'])
        </div>

        <div x-show="jumlahCocok === 0" x-cloak class="bg-white border border-slate-200 rounded-2xl p-10 text-center">
            <p class="text-sm font-semibold text-slate-700">Tidak ditemukan dokter atau sitter dengan kata kunci tersebut.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5" data-muncul-grup>
            @foreach ($mitra as $i => $m)
                @php $teks = strtolower($m->nama.' '.$m->spesialis.' '.$m->lokasi_base); @endphp
                <article x-show="cocok(@js($m->jenis), @js($teks))"
                         class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col justify-between gap-5 hover:border-slate-300 hover:-translate-y-0.5 transition">
                    <div class="space-y-4">
                        <div class="flex items-start gap-3.5">
                            <div class="w-14 h-14 rounded-xl overflow-hidden border border-slate-200 bg-slate-100 shrink-0">
                                <img src="{{ $m->foto_url }}" alt="{{ $m->nama }}" class="w-full h-full object-cover">
                            </div>
                            <div class="min-w-0 flex-1">
                                <h3 class="text-base font-bold text-slate-900 truncate">{{ $m->nama }}</h3>
                                <div class="flex items-center gap-1.5 text-xs text-slate-500 mt-0.5">
                                    <span class="font-medium text-[#14533C]">{{ $m->jenis }}</span>
                                    <span aria-hidden="true">·</span>
                                    <span class="tabular-nums">{{ $m->pengalaman_tahun }} tahun</span>
                                </div>
                                <div class="flex items-center gap-1.5 text-xs text-slate-600 mt-1">
                                    @if ($m->jumlah_ulasan > 0)
                                        <x-icon name="star" class="w-3.5 h-3.5 fill-amber-400 text-amber-400 shrink-0" />
                                        <span class="font-semibold text-slate-900 tabular-nums">{{ number_format($m->rating_rata, 1) }}</span>
                                        <span class="text-slate-400 tabular-nums">({{ $m->jumlah_ulasan }} ulasan)</span>
                                    @else
                                        <x-icon name="star" class="w-3.5 h-3.5 text-slate-300 shrink-0" />
                                        <span class="text-slate-400">Belum ada ulasan</span>
                                    @endif
                                    @if ($m->lokasi_base)
                                        <span aria-hidden="true">·</span>
                                        <span class="truncate">{{ $m->lokasi_base }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if ($m->bio)
                            <p class="text-xs text-slate-600 leading-relaxed">{{ $m->bio }}</p>
                        @endif

                        <div class="pt-3 border-t border-slate-100 space-y-1.5 text-xs">
                            <div class="text-slate-800 font-semibold">{{ $m->nama_klinik }}</div>
                            <div class="text-slate-600">{{ $m->spesialis }}</div>
                            <div class="flex items-center justify-between text-slate-500">
                                <span>{{ $m->dokumen_ref }}</span>
                                <span class="font-semibold {{ $m->status_ketersediaan === 'Tersedia' ? 'text-emerald-700' : 'text-amber-700' }}">{{ $m->status_ketersediaan }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-200 flex items-center justify-between gap-3">
                        <div>
                            <span class="block text-[11px] text-slate-500">Tarif Kunjungan</span>
                            <span class="text-base font-bold font-mono tabular-nums text-slate-900">@rupiah($m->tarif)</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('chat', ['mitra' => $m->id]) }}" @click.prevent="$dispatch('buka-chat', { lawan: {{ (int) ($m->id) }} })" aria-label="Chat dengan {{ $m->nama }}"
                               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap">
                                <x-icon name="message-square" class="w-3.5 h-3.5" />
                                <span>Chat</span>
                            </a>
                            <a href="{{ route('pesan.create', ['mitra' => $m->id]) }}" class="px-3.5 py-2 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E] whitespace-nowrap">Pesan</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endsection
