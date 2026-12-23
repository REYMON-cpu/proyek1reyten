@extends('layouts.app')

@section('title', 'Lacak GPS — GoPet')

@section('content')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    {{-- Judul + pilihan pesanan --}}
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold text-[#14533C]">Pelacakan GPS Langsung · Bandung</p>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight mt-1">Pantau Posisi Penyedia Jasa</h1>
            <p class="text-sm text-slate-600 mt-1">Lokasi diperbarui otomatis selama perjalanan menuju alamat kunjungan Anda.</p>
        </div>
        @if ($aktif->count() > 1)
            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                @foreach ($aktif as $a)
                    <a href="{{ route('gps', ['pesanan' => $a->id]) }}"
                       class="px-3.5 py-2 rounded-lg text-xs font-semibold border whitespace-nowrap transition-colors {{ $p && $p->id === $a->id ? 'bg-[#14533C] text-white border-[#14533C]' : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300' }}">
                        {{ $a->hewan->nama_hewan }} · {{ $a->penyediaJasa->nama }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    @if (! $p)
        <div class="bg-white border border-slate-200 rounded-2xl p-10 text-center max-w-xl mx-auto" data-muncul>
            <span class="inline-flex text-slate-400"><x-icon name="map-pin" class="w-10 h-10" /></span>
            <h2 class="text-xl font-bold text-slate-900 mt-4">Belum Ada Kunjungan Aktif</h2>
            <p class="text-sm text-slate-600 mt-2">
                @if ($menungguKonfirmasi > 0)
                    Ada {{ $menungguKonfirmasi }} pesanan yang masih menunggu konfirmasi mitra. Peta aktif setelah pesanan diterima.
                @else
                    Pesan layanan Dokter Hewan atau Pet Sitter terlebih dahulu untuk melacak pergerakan lokasi secara langsung.
                @endif
            </p>
            <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('pesan.create') }}" class="px-5 py-2.5 rounded-lg bg-[#14533C] text-white text-sm font-semibold hover:bg-[#0F3F2E]">Pesan Kunjungan Rumah</a>
                <a href="{{ route('riwayat') }}" class="px-5 py-2.5 rounded-lg border border-slate-200 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50">Lihat Riwayat</a>
            </div>
        </div>
    @else
        @php
            $m = $p->penyediaJasa;
            $rute = $p->rute_waypoints ?: [['lat' => (float) $m->lat, 'lng' => (float) $m->lng], ['lat' => (float) $p->tujuan_lat, 'lng' => (float) $p->tujuan_lng]];
            $cfgPeta = [
                'posisi' => $posisi,
                'status' => $p->status,
                'rute' => $rute,
                'asal' => $rute[0],
                'tujuan' => ['lat' => (float) $p->tujuan_lat, 'lng' => (float) $p->tujuan_lng],
                'urlPosisi' => route('gps.posisi', $p),
                'urlRute' => route('gps.rute', $p),
                'foto' => $m->foto_url,
                'namaMitra' => $m->nama,
                'namaKlinik' => $m->nama_klinik ?? 'Klinik Mitra',
                'googleKey' => config('gopet.google_maps_key'),
            ];
            $urutan = ['Diterima' => 1, 'Dalam Perjalanan' => 2, 'Sedang Dilayani' => 3, 'Selesai' => 4];
            $tahapSekarang = $urutan[$p->status] ?? 0;
            $tahapan = [1 => 'Pesanan Diterima', 2 => 'Dalam Perjalanan', 3 => 'Tiba & Mulai Layanan', 4 => 'Layanan Selesai'];
            $keteranganSumber = ['gps' => 'GPS asli dari HP mitra', 'simulasi' => 'SIMULASI DEMO — bukan GPS aktual', 'gps-lama' => 'GPS tidak aktual — lokasi terakhir', 'gps-belum' => 'GPS belum tersedia — titik awal', 'belum-berangkat' => 'Mitra belum berangkat', 'tiba' => 'Mitra sudah di lokasi'];
        @endphp

        <div x-data="lacakGps(@js($cfgPeta))" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
            {{-- Peta --}}
            <div class="lg:col-span-8 bg-white border border-slate-200 rounded-2xl overflow-hidden flex flex-col" data-muncul>
                <div x-ref="bingkai" class="h-[420px] lg:h-[520px] w-full relative z-0 bg-[#E8EAED]">
                    <div x-ref="peta" class="absolute inset-0 isolate bg-[#E8EAED]"></div>

                    {{-- Tombol gaya Google Maps (untuk peta gratis; Google Maps asli punya tombolnya sendiri) --}}
                    <template x-if="siap && !pakaiGoogle">
                        <div>
                            <div class="absolute top-3 left-3 z-[500] flex bg-white rounded-sm shadow-[0_1px_4px_rgba(0,0,0,0.3)] overflow-hidden text-[15px]">
                                <button type="button" @click="gantiJenis('peta')" class="px-4 py-2.5 transition-colors" :class="jenis === 'peta' ? 'font-semibold text-black' : 'text-slate-600 hover:bg-slate-50'">Peta</button>
                                <button type="button" @click="gantiJenis('satelit')" class="px-4 py-2.5 border-l border-slate-200 transition-colors" :class="jenis === 'satelit' ? 'font-semibold text-black' : 'text-slate-600 hover:bg-slate-50'">Satelit</button>
                            </div>
                            <button type="button" @click="layarPenuh()" title="Layar penuh" class="absolute top-3 right-3 z-[500] w-10 h-10 bg-white rounded-sm shadow-[0_1px_4px_rgba(0,0,0,0.3)] flex items-center justify-center text-slate-600 hover:text-black">
                                <svg viewBox="0 0 24 24" class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>
                            </button>
                            <button type="button" @click="pusatkan()" title="Tampilkan mitra" class="absolute right-3 bottom-[108px] z-[500] w-10 h-10 bg-white rounded-sm shadow-[0_1px_4px_rgba(0,0,0,0.3)] flex items-center justify-center text-slate-600 hover:text-[#1a73e8]">
                                <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg>
                            </button>
                        </div>
                    </template>

                    {{-- Kartu progres di atas peta --}}
                    <div class="absolute left-4 right-4 bottom-4 z-[500] bg-white/95 border border-slate-200 rounded-xl p-4 max-w-md pointer-events-none">
                        <div class="flex items-center justify-between text-xs font-semibold text-slate-900 mb-2">
                            <span x-text="['gps-lama','gps-belum'].includes(posisi.sumber) ? 'Menunggu pembaruan GPS' : (posisi.sumber === 'simulasi' ? 'Simulasi perjalanan' : (posisi.tiba ? 'Mitra sudah tiba di lokasi' : (posisi.sumber === 'belum-berangkat' ? 'Menunggu mitra berangkat' : 'Perjalanan menuju rumah Anda')))"></span>
                            <span class="font-mono tabular-nums text-[#14533C]" x-text="posisi.eta === null ? '—' : `${persen}%`"></span>
                        </div>
                        <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-[#14533C] transition-all duration-700" :style="`width: ${persen}%`"></div>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-500 mt-2 gap-2">
                            <span class="truncate">Dari: {{ $m->nama_klinik }}</span>
                            <span class="shrink-0">Tujuan: Rumah Anda</span>
                        </div>
                    </div>
                </div>

                <div class="px-5 py-3.5 border-t border-slate-200 bg-white flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600">
                    <div class="flex flex-wrap items-center gap-4">
                        <span class="font-mono tabular-nums">Kode: <strong class="text-slate-900">{{ $p->kode_booking }}</strong></span>
                        <span aria-hidden="true">·</span>
                        <span>Koordinat: <span class="font-mono tabular-nums" x-text="`${posisi.lat.toFixed(4)}, ${posisi.lng.toFixed(4)}`"></span></span>
                    </div>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full" :class="posisi.sumber === 'gps' ? 'bg-emerald-500 animate-pulse' : (posisi.sumber === 'simulasi' ? 'bg-amber-500 animate-pulse' : 'bg-slate-300')"></span>
                        <span x-text="@js($keteranganSumber)[posisi.sumber] ?? ''"></span>
                    </span>
                </div>
            </div>

            {{-- Panel info --}}
            <aside class="lg:col-span-4 bg-white border border-slate-200 rounded-2xl p-5 flex flex-col justify-between space-y-5" data-muncul="0.08">
                <div class="space-y-5">
                    <div class="grid grid-cols-2 gap-3 pb-4 border-b border-slate-200">
                        <div>
                            <p class="text-xs text-slate-500">Estimasi Tiba</p>
                            <p class="text-2xl font-bold font-mono tabular-nums text-slate-900 mt-0.5" x-text="posisi.eta === null ? '—' : (posisi.tiba ? 'Tiba' : `${posisi.eta} mnt`)"></p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">Jarak Tersisa</p>
                            <p class="text-2xl font-bold font-mono tabular-nums text-slate-900 mt-0.5" x-text="posisi.jarak === null ? '—' : `${Number(posisi.jarak).toFixed(1)} km`"></p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 pb-4 border-b border-slate-200">
                        <img src="{{ $m->foto_url }}" alt="{{ $m->nama }}" class="w-12 h-12 rounded-xl object-cover border border-slate-200 shrink-0">
                        <div class="min-w-0 flex-1">
                            <h2 class="text-sm font-bold text-slate-900 truncate">{{ $m->nama }}</h2>
                            <p class="text-xs text-slate-500 mt-0.5">{{ $m->jenis }} · {{ $p->layanan->nama_layanan }}</p>
                            <p class="text-xs font-semibold text-[#14533C] mt-1 flex items-center gap-1.5">
                                <x-icon name="building" class="w-3.5 h-3.5 shrink-0" />
                                <span class="truncate">{{ $m->nama_klinik }}</span>
                            </p>
                            <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">{{ $m->alamat_klinik }}</p>
                            <p class="text-xs text-slate-600 mt-1.5 font-mono tabular-nums">{{ $m->no_hp ?: $m->user?->no_hp }}</p>
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-semibold text-slate-900 mb-3">Status Perjalanan</p>
                        <ol class="space-y-3">
                            @foreach ($tahapan as $n => $label)
                                <li class="flex items-center gap-3">
                                    @if ($n <= $tahapSekarang)
                                        <x-icon name="circle-check" class="w-4 h-4 text-[#14533C] shrink-0" />
                                    @else
                                        <x-icon name="clock" class="w-4 h-4 text-slate-300 shrink-0" />
                                    @endif
                                    <span class="text-xs {{ $n <= $tahapSekarang ? 'font-semibold text-slate-900' : 'text-slate-400' }}">{{ $label }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    <div class="pt-4 border-t border-slate-200 space-y-1.5">
                        <p class="text-xs font-semibold text-slate-900">Tujuan Kunjungan ({{ $p->hewan->nama_hewan }} · {{ $p->hewan->jenis }})</p>
                        <p class="text-xs text-slate-600 leading-relaxed">{{ $p->alamat }}</p>
                        <p class="text-[11px] text-slate-500">Patokan: {{ $p->patokan }}</p>
                        <p class="text-[11px] text-slate-500">Jadwal: {{ $p->tanggal->translatedFormat('d M Y') }} · {{ $p->jam }}</p>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-200 grid grid-cols-2 gap-2.5">
                    <a href="{{ route('chat', ['mitra' => $m->id]) }}" @click.prevent="$dispatch('buka-chat', { lawan: {{ $m->id }} })"
                       class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E] whitespace-nowrap">
                        <x-icon name="message-square" class="w-3.5 h-3.5" />
                        <span>Chat Langsung</span>
                    </a>
                    <a href="{{ route('pesanan.invoice', $p) }}" class="text-center px-3 py-2.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap">Detail &amp; Invoice</a>
                </div>
            </aside>
        </div>
    @endif

    {{-- Titik klinik mitra --}}
    <div class="bg-white border border-slate-200 rounded-2xl p-6 space-y-5" data-muncul>
        <div class="border-b border-slate-100 pb-4">
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#14533C]">Titik Keberangkatan Resmi di Peta</p>
            <h2 class="text-lg font-bold text-slate-900 mt-0.5">Klinik &amp; Pusat Pet Care Mitra Bandung</h2>
            <p class="text-xs text-slate-600 mt-0.5">Demi keamanan dan privasi, pin peta menampilkan lokasi klinik atau tempat kerja resmi, bukan alamat rumah pribadi mitra.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" data-muncul-grup>
            @foreach ($mitraKlinik as $k)
                <div class="border border-slate-200 rounded-xl p-4 bg-[#F8FAF9] flex flex-col justify-between gap-3">
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2 text-xs font-bold text-[#14533C]">
                            <x-icon name="building" class="w-4 h-4 shrink-0" />
                            <span>{{ $k->nama_klinik }}</span>
                        </div>
                        <p class="text-[11px] text-slate-600 leading-relaxed">{{ $k->alamat_klinik }}</p>
                        <p class="text-[11px] font-mono text-slate-400 tabular-nums">Pin Peta: {{ number_format($k->lat, 4) }}, {{ number_format($k->lng, 4) }}</p>
                    </div>
                    <div class="pt-3 border-t border-slate-200/80 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-900 truncate">{{ $k->nama }}</p>
                            <p class="text-[11px] text-slate-500">{{ $k->jenis }} · {{ $k->status_ketersediaan }}</p>
                        </div>
                        <a href="{{ route('pesan.create', ['mitra' => $k->id]) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#14533C] text-white text-[11px] font-semibold hover:bg-[#0F3F2E] shrink-0">
                            <x-icon name="calendar" class="w-3.5 h-3.5" />
                            <span>Pesan</span>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
