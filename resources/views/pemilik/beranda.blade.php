@extends('layouts.app')

@section('content')
@php
    $pemilikLogin = auth()->user()?->isPemilik();
    $sudahLogin = auth()->check();
@endphp

{{-- ================= A. Judul besar + Konfigurator Cepat ================= --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
        {{-- Kiri: judul --}}
        <div class="lg:col-span-7 flex flex-col justify-between space-y-7 pt-1">
            <div class="space-y-4">
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-[#14533C]">
                    Layanan Veteriner &amp; Pengasuhan Rumahan · Kota Bandung
                </p>
                <h1 class="font-display text-[clamp(2.3rem,4.3vw,3.7rem)] font-extrabold text-slate-900 leading-[1.05] tracking-tight text-balance">
                    Perawatan veteriner ke rumah, <span class="text-[#14533C]">sehangat klinik pribadi.</span>
                </h1>
                <p class="text-base text-slate-600 leading-relaxed max-w-2xl">
                    Rawat kucing dan anjing kesayangan tanpa stres perjalanan di jalanan Bandung. Jadwalkan dokter hewan berizin SIP atau pet sitter tepercaya, pantau perjalanan melalui GPS langsung, dan nikmati transparansi escrow digital.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3.5">
                <a href="{{ route('pesan.create') }}"
                   class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-[#14533C] text-white text-sm font-semibold hover:bg-[#0F3F2E] transition-colors whitespace-nowrap">
                    <span>Pesan Kunjungan Rumah</span>
                    <x-icon name="arrow-right" class="w-4 h-4" />
                </a>

                @if ($pesananAktif)
                    <a href="{{ route('gps') }}"
                       class="inline-flex items-center gap-2 px-4 py-3.5 rounded-xl border border-slate-300 bg-white text-slate-800 text-sm font-semibold hover:bg-slate-50 transition-colors whitespace-nowrap">
                        <x-icon name="navigation" class="w-4 h-4 text-[#14533C]" />
                        <span>Lacak GPS ({{ $pesananAktif->penyediaJasa->nama }} · {{ $posisiAktif['tiba'] ? 'sudah tiba' : $posisiAktif['eta'].' mnt' }})</span>
                    </a>
                @else
                    <a href="{{ route('layanan') }}" class="px-4 py-3.5 text-sm font-semibold text-slate-700 hover:text-[#14533C] transition-colors whitespace-nowrap">
                        Eksplorasi Katalog Layanan
                    </a>
                @endif

                <a href="{{ route('skrining') }}"
                   class="inline-flex items-center gap-2 px-4 py-3.5 rounded-xl border border-[#14533C]/30 bg-[#14533C]/[0.04] text-[#14533C] text-sm font-semibold hover:bg-[#14533C]/10 transition-colors whitespace-nowrap">
                    <x-icon :name="$sudahLogin ? 'stethoscope' : 'lock'" class="w-4 h-4" />
                    <span>{{ $sudahLogin ? 'Cek Luka (Sistem Pakar)' : 'Cek Luka (Perlu Masuk)' }}</span>
                </a>
            </div>

            {{-- 3 angka ringkas --}}
            <div class="pt-6 border-t border-slate-200 grid grid-cols-3 gap-5">
                <div>
                    <div class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-slate-900" x-data="angkaNaik(500, '+')" x-text="tampil">500+</div>
                    <div class="text-xs text-slate-500 mt-0.5">Kunjungan tuntas di Bandung</div>
                </div>
                <div class="border-l border-slate-200 pl-5">
                    <div class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-slate-900">4.9 / 5.0</div>
                    <div class="text-xs text-slate-500 mt-0.5">Indeks kepuasan pemilik</div>
                </div>
                <div class="border-l border-slate-200 pl-5">
                    <div class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-slate-900">100%</div>
                    <div class="text-xs text-slate-500 mt-0.5">Terverifikasi STRV / SKCK</div>
                </div>
            </div>
        </div>

        {{-- Kanan: Konfigurator Cepat (dihitung di browser dengan Alpine.js) --}}
        <div x-data="konfigurator(@js($mitraJs), @js($lokasi), @js(route('pesan.create')), @js(route('chat')))"
             class="lg:col-span-5 bg-white border border-slate-200 rounded-2xl p-6 space-y-5" data-muncul>
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#14533C]">Konfigurator Cepat</p>
                    <h2 class="text-base font-bold text-slate-900 mt-0.5">Cek Ketersediaan Mitra Bandung</h2>
                </div>
                <span class="font-mono text-[11px] font-semibold text-slate-500 tabular-nums">EST. 15 MNT</span>
            </div>

            <div class="space-y-4">
                <div>
                    <span class="block text-[11px] font-semibold text-slate-600 mb-1.5">1. Jenis Anabul Anda</span>
                    <div class="grid grid-cols-2 gap-2 p-1 bg-slate-100 rounded-xl">
                        @foreach (['Kucing', 'Anjing'] as $opsi)
                            <button type="button" @click="hewan = '{{ $opsi }}'"
                                    :class="hewan === '{{ $opsi }}' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                    class="py-2 text-xs font-semibold rounded-lg transition-colors cursor-pointer">{{ $opsi }}</button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <span class="block text-[11px] font-semibold text-slate-600 mb-1.5">2. Kebutuhan Layanan</span>
                    <div class="grid grid-cols-2 gap-2 p-1 bg-slate-100 rounded-xl">
                        @foreach (['Dokter Hewan', 'Pet Sitter'] as $opsi)
                            <button type="button" @click="jenis = '{{ $opsi }}'"
                                    :class="jenis === '{{ $opsi }}' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                    class="py-2 text-xs font-semibold rounded-lg transition-colors cursor-pointer">{{ $opsi }}</button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label for="dispatch-location" class="block text-[11px] font-semibold text-slate-600 mb-1.5">3. Area Kunjungan di Bandung</label>
                    <select id="dispatch-location" x-model.number="lokasiIdx"
                            class="w-full px-3 py-2.5 text-xs font-medium text-slate-800 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#14533C]">
                        @foreach ($lokasi as $i => $l)
                            <option value="{{ $i }}">{{ $l['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Mitra yang paling cocok --}}
            <template x-if="hasil">
                <div class="pt-4 border-t border-slate-200 space-y-4">
                    <div class="flex items-start gap-3.5">
                        <div class="w-12 h-12 rounded-xl overflow-hidden border border-slate-200 bg-slate-100 shrink-0">
                            <img :src="hasil.foto" :alt="hasil.nama" class="w-full h-full object-cover">
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-sm font-bold text-slate-900 truncate" x-text="hasil.nama"></h3>
                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-slate-900 tabular-nums shrink-0">
                                    <x-icon name="star" class="w-3.5 h-3.5 fill-amber-400 text-amber-400" />
                                    <span x-text="hasil.rating > 0 ? hasil.rating.toFixed(1) : 'Baru'"></span>
                                </span>
                            </div>
                            <p class="text-[11px] font-semibold text-slate-700 mt-0.5 truncate" x-text="hasil.klinik"></p>
                            <p class="text-[11px] text-slate-500 mt-0.5 truncate">
                                <span class="font-mono font-semibold text-[#14533C] tabular-nums" x-text="`${hasil.km.toFixed(1)} km (~${hasil.eta} mnt)`"></span>
                                <span x-text="` · ${hasil.pengalaman} thn · ${hasil.dokumen}`"></span>
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-3 bg-[#F8FAF9] border border-slate-200/80 rounded-xl px-3.5 py-2.5">
                        <div>
                            <span class="block text-[10px] text-slate-500 uppercase tracking-wide" x-text="`Tarif + Transport (${hasil.km.toFixed(1)} km)`"></span>
                            <span class="text-sm font-bold font-mono tabular-nums text-slate-900">
                                <span x-text="rupiah(hasil.tarif)"></span>
                                <span class="text-[11px] font-normal text-slate-500" x-text="`(+${rupiah(hasil.transport)})`"></span>
                            </span>
                        </div>
                        <div class="flex items-center gap-2">
                            <a :href="linkChat()" @click.prevent="$dispatch('buka-chat', { lawan: hasil?.id })" class="px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap">Chat</a>
                            <a :href="linkPesan()" class="px-3.5 py-2 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E] whitespace-nowrap"
                               x-text="`Pesan dengan ${namaPendek(hasil.nama)}`"></a>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- ================= B. Foto + kartu GPS ================= --}}
    <div class="mt-10 grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch" data-muncul-grup>
        <div class="lg:col-span-7 bg-white border border-slate-200 rounded-2xl overflow-hidden flex flex-col">
            <div class="flex-1 min-h-[260px] sm:min-h-[340px] bg-slate-100 overflow-hidden">
                <img src="{{ asset('images/hero_vet_home_visit.jpg') }}" alt="Dokter hewan GoPet menyiapkan vaksin untuk kucing yang dipegang lembut" class="w-full h-full object-cover object-[60%_40%]">
            </div>
            <div class="px-5 py-4 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white">
                <div>
                    <p class="text-xs font-bold text-slate-900">Pemeriksaan Tanpa Stres di Ruang Keluarga</p>
                    <p class="text-xs text-slate-500 mt-0.5">Melayani Sukasari · Sukajadi · Dago · Setiabudi · Ciumbuleuit</p>
                </div>
                <span class="text-[11px] font-mono font-semibold text-[#14533C] tabular-nums shrink-0">HOME VISIT BANDUNG</span>
            </div>
        </div>

        <div class="lg:col-span-5 flex flex-col gap-5">
            <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden flex flex-col">
                <div class="aspect-[16/9] bg-slate-100 overflow-hidden">
                    <img src="{{ asset('images/service_pet_sitter.jpg') }}" alt="Pet sitter GoPet mengajak anjing jalan santai di sekitar rumah" class="w-full h-full object-cover">
                </div>
                <div class="px-5 py-3 border-t border-slate-200 flex items-center justify-between text-xs">
                    <span class="font-semibold text-slate-900">Pendampingan Harian &amp; Dog Walking</span>
                    <span class="text-slate-500 font-mono tabular-nums">Mulai Rp85.000</span>
                </div>
            </div>

            {{-- Kartu hijau GPS --}}
            <div class="flex-1 bg-[#14533C] text-white rounded-2xl p-5 flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-200">
                            {{ $pesananAktif ? 'Kunjungan Sedang Berlangsung' : 'Jaringan GPS Bandung' }}
                        </p>
                        <h3 class="text-sm font-bold mt-1">
                            {{ $pesananAktif ? $pesananAktif->penyediaJasa->nama.' menuju '.$pesananAktif->hewan->nama_hewan : 'Pantau Kedatangan Mitra Secara Langsung' }}
                        </h3>
                    </div>
                    <span class="font-mono text-xs font-bold text-emerald-100 tabular-nums shrink-0">
                        {{ $pesananAktif ? number_format($posisiAktif['jarak'], 1).' km' : '5 KECAMATAN' }}
                    </span>
                </div>

                <div class="bg-[#0F3F2E] rounded-xl px-4 py-3 border border-emerald-800/70">
                    <svg viewBox="0 0 320 58" class="w-full h-12 overflow-visible" aria-hidden="true">
                        <path d="M 14 42 C 74 42, 92 16, 160 28 C 224 40, 250 14, 304 18" fill="none" stroke="rgba(255,255,255,0.2)" stroke-width="2.5" stroke-linecap="round" />
                        <path class="rute-animasi" d="M 14 42 C 74 42, 92 16, 160 28 C 224 40, 250 14, 304 18" fill="none" stroke="#F59E0B" stroke-width="2.5" stroke-dasharray="6 6" stroke-linecap="round" />
                        <circle cx="14" cy="42" r="4.5" fill="#FFFFFF" />
                        <circle cx="160" cy="28" r="5" fill="#F59E0B" />
                        <circle cx="304" cy="18" r="5" fill="#34D399" />
                    </svg>
                    <div class="flex items-center justify-between text-[11px] text-emerald-100/90 font-mono mt-1">
                        <span>Klinik Sukajadi VetCare</span>
                        <span>Surya Sumantri</span>
                        <span>Sarijadi</span>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 pt-1">
                    <div>
                        <span class="block text-[11px] text-emerald-200">{{ $pesananAktif ? 'Estimasi Tiba' : 'Rata-rata Respon' }}</span>
                        <span class="text-lg font-bold font-mono tabular-nums">
                            @if ($pesananAktif)
                                <span x-data="angkaNaik({{ (int) $posisiAktif['eta'] }})" x-text="tampil">{{ $posisiAktif['eta'] }}</span> menit
                            @else
                                ~12 menit
                            @endif
                        </span>
                    </div>
                    <a href="{{ route('gps') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white text-[#14533C] text-xs font-bold hover:bg-emerald-50 transition-colors whitespace-nowrap">
                        <x-icon name="map-pin" class="w-3.5 h-3.5" />
                        <span>Pantau Peta Penuh</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ================= B2. Panduan 4 langkah + 4 fitur ================= --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-14 space-y-8">
    <div class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 space-y-7">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-slate-100 pb-5">
            <div class="space-y-1.5">
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#14533C]">Panduan Singkat Penggunaan</p>
                <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">Cara pesan GoPet dalam 4 langkah mudah</h2>
                <p class="text-sm text-slate-600 max-w-2xl">
                    Dirancang agar nyaman dipakai siapa saja—mulai dari keluarga di rumah, orang tua, hingga mahasiswa—tanpa istilah yang membingungkan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('pesan.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E] whitespace-nowrap">
                    <span>Mulai Pesan Sekarang</span>
                    <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                </a>
                <a href="{{ route('skrining') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-800 text-xs font-semibold hover:bg-slate-50 whitespace-nowrap">
                    @if ($sudahLogin)
                        <x-icon name="stethoscope" class="w-3.5 h-3.5 text-[#14533C]" />
                        <span>Coba Cek Luka Dulu</span>
                    @else
                        <x-icon name="lock" class="w-3.5 h-3.5 text-slate-500" />
                        <span>Cek Luka (Masuk Akun)</span>
                    @endif
                </a>
            </div>
        </div>

        @php
            $langkah = [
                ['Langkah 1', 'Pilih Dokter atau Pengasuh', 'Tentukan area rumah Anda di Bandung, lalu pilih dokter hewan atau pet sitter terdekat. Kalau anabul luka, boleh coba menu Cek Luka dulu.'],
                ['Langkah 2', 'Isi Nama Anabul & Alamat', 'Pilih profil kucing/anjing Anda, tentukan tanggal dan jam datang, lalu tuliskan patokan rumah agar mitra mudah menemukan lokasi.'],
                ['Langkah 3', 'Bayar Aman Sesuai Pilihan', 'Bisa bayar praktis lewat QRIS, transfer Virtual Account, GoPay/OVO, atau bayar Tunai langsung di rumah setelah selesai.'],
                ['Langkah 4', 'Pantau Peta & Terima Catatan', 'Lihat perjalanan dokter/pengasuh di menu Lacak GPS sampai tiba di pintu rumah, lalu simpan catatan kesehatannya di Riwayat.'],
            ];
        @endphp
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5" data-muncul-grup>
            @foreach ($langkah as $i => [$no, $judul, $isi])
                <div class="bg-[#F8FAF9] border border-slate-200/80 rounded-xl p-5 space-y-2">
                    <p class="font-mono text-xs font-bold text-[#14533C]">{{ $no }}</p>
                    <h3 class="text-sm font-bold text-slate-900">{{ $judul }}</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">{{ $isi }}</p>
                </div>
            @endforeach
        </div>

        <div class="pt-5 border-t border-slate-200 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-slate-900">Kenali 4 fitur utama yang bisa Anda pakai kapan saja:</h3>
                <span class="text-xs text-slate-500">Klik salah satu fitur untuk langsung mencoba</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" data-muncul-grup>
                <a href="{{ route('skrining') }}" class="text-left p-4 rounded-xl border border-slate-200 bg-white hover:border-[#14533C] transition-colors flex flex-col justify-between gap-3">
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2 text-xs font-bold text-[#14533C]">
                            <x-icon name="stethoscope" class="w-4 h-4 shrink-0" />
                            <span>Cek Luka (Pra-Diagnosa)</span>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Foto bagian yang luka atau gatal dan jawab pertanyaan singkat untuk tahu penanganan awal serta dokter terdekat.
                            @guest <span class="font-semibold text-slate-800">(Tersedia setelah masuk akun)</span> @endguest
                        </p>
                    </div>
                    <span class="text-xs font-semibold text-[#14533C] inline-flex items-center gap-1">
                        @auth
                            <span>Buka Cek Luka</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        @else
                            <x-icon name="lock" class="w-3.5 h-3.5" />
                            <span>Masuk untuk Cek Luka</span>
                        @endauth
                    </span>
                </a>

                @php
                    $fitur = [
                        ['chat', 'message-square', 'Chat Dokter & Sitter', 'Tombol hijau di pojok kanan bawah untuk bertanya langsung ke dokter/pengasuh sebelum memesan atau saat perjalanan.', 'Buka Jendela Chat'],
                        ['gps', 'map-pin', 'Lacak GPS di Peta', 'Pantau posisi dokter atau pengasuh yang sedang menuju rumah Anda lengkap dengan perkiraan menit tiba.', 'Lihat Peta GPS'],
                        ['riwayat', 'file-check', 'Riwayat & Catatan Medis', 'Simpan data profil anabul, bukti pembayaran, hasil pemeriksaan dokter, dan beri ulasan setelah kunjungan selesai.', 'Buka Riwayat'],
                    ];
                @endphp
                @foreach ($fitur as [$rute, $ikon, $judul, $isi, $aksi])
                    <a href="{{ route($rute) }}" @if ($rute === 'chat') @click.prevent="$dispatch('buka-chat')" @endif class="text-left p-4 rounded-xl border border-slate-200 bg-white hover:border-[#14533C] transition-colors flex flex-col justify-between gap-3">
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-2 text-xs font-bold text-[#14533C]">
                                <x-icon :name="$ikon" class="w-4 h-4 shrink-0" />
                                <span>{{ $judul }}</span>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">{{ $isi }}</p>
                        </div>
                        <span class="text-xs font-semibold text-[#14533C] inline-flex items-center gap-1">
                            <span>{{ $aksi }}</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ================= C. Alur 3 tahap ================= --}}
@php
    $tahap = [
        ['01', 'Konsultasi & Pilih Mitra Berizin', 'Periksa STRV/SIP atau SKCK mitra, lalu konsultasikan keluhan anabul lewat chat konsisten sebelum menjadwalkan kunjungan.'],
        ['02', 'Escrow Aman & Pelacakan GPS', 'Pembayaran ditampung aman oleh Admin GoPet dengan transparansi pajak mitra 5%, sambil Anda memantau posisi mitra di peta Bandung.'],
        ['03', 'Rekam Medis & Pencairan Terkendali', 'Setelah tindakan selesai, diagnosis digital langsung tersimpan di profil hewan dan dana bersih mitra siap dicairkan Admin.'],
    ];
    $mitraChat = $chatTerakhir?->penyediaJasa;
@endphp
<section x-data="{ tahap: 0 }" class="bg-white border-y border-slate-200/80 py-14">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#14533C]">Alur Terpadu GoPet</p>
                <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight mt-1">Dari klinik ke pintu rumah Anda dalam tiga tahap terukur</h2>
            </div>
            <p class="text-xs text-slate-500 max-w-md">
                Klik setiap tahap untuk melihat bagaimana komunikasi, perlindungan escrow admin, dan catatan medis bekerja berkesinambungan.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch" data-muncul-grup>
            <div class="lg:col-span-5 flex flex-col gap-3">
                @foreach ($tahap as $i => [$no, $judul, $isi])
                    <button type="button" @click="tahap = {{ $i }}"
                            :class="tahap === {{ $i }} ? 'border-[#14533C] bg-[#F8FAF9] ring-1 ring-inset ring-[#14533C]' : 'border-slate-200 bg-white hover:border-slate-300'"
                            class="relative text-left p-5 rounded-2xl border transition-colors cursor-pointer">
                        <div class="relative flex items-start gap-3.5">
                            <span :class="tahap === {{ $i }} ? 'text-[#14533C]' : 'text-slate-400'" class="font-mono text-sm font-bold tabular-nums pt-0.5">{{ $no }}</span>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">{{ $judul }}</h3>
                                <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">{{ $isi }}</p>
                            </div>
                        </div>
                    </button>
                @endforeach
            </div>

            <div class="lg:col-span-7 bg-[#F8FAF9] border border-slate-200 rounded-2xl p-6 sm:p-7 flex flex-col justify-between">
                {{-- Tahap 1: chat --}}
                <div x-show="tahap === 0" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" class="space-y-5 h-full flex flex-col justify-between">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                            <div class="flex items-center gap-2 text-xs font-bold text-[#14533C]">
                                <x-icon name="message-square" class="w-4 h-4" />
                                <span>Cuplikan Konsultasi Sebelum Kunjungan</span>
                            </div>
                            <span class="text-[11px] font-mono text-slate-500">CHAT PERSISTEN AKTIF</span>
                        </div>

                        <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-3">
                            <div class="flex items-center gap-3">
                                <img src="{{ $mitraChat?->foto_url ?? asset('images/avatar_vet_sarah.jpg') }}" alt="{{ $mitraChat?->nama ?? 'drh. Sarah Amanda' }}" class="w-10 h-10 rounded-lg object-cover border border-slate-200">
                                <div>
                                    <p class="text-xs font-bold text-slate-900">{{ $mitraChat?->nama ?? 'drh. Sarah Amanda' }} · {{ $mitraChat?->jenis ?? 'Dokter Hewan' }}</p>
                                    <p class="text-[11px] text-[#14533C] font-medium">{{ $mitraChat?->dokumen_ref ?? 'SIP-BDG/2026/0192 · STRV Terverifikasi' }}</p>
                                </div>
                            </div>
                            <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-3.5 text-xs text-slate-700 leading-relaxed">
                                “{{ $chatTerakhir?->pesan ?? 'Selamat sore Pak Budi. Baik, saya bawa alat cek suhu dan cairan elektrolit ya.' }}”
                            </div>
                            <p class="text-[11px] text-slate-400 font-mono">
                                Pesan terakhir pukul {{ $chatTerakhir?->created_at?->format('H:i') ?? '15:36' }} WIB · Riwayat tetap tersimpan lintas menu
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-slate-200">
                        <span class="text-xs text-slate-600">Diskusikan gejala anabul langsung dengan dokter pilihan Anda.</span>
                        <a href="{{ route('chat', ['mitra' => $mitraChat?->id ?? $mitraUnggulan?->id]) }}" @click.prevent="$dispatch('buka-chat', { lawan: {{ (int) ($mitraChat?->id ?? $mitraUnggulan?->id) }} })" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E]">
                            <x-icon name="message-square" class="w-3.5 h-3.5" />
                            <span>Buka Chat Sekarang</span>
                        </a>
                    </div>
                </div>

                {{-- Tahap 2: escrow --}}
                <div x-show="tahap === 1" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" class="space-y-5 h-full flex flex-col justify-between">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                            <div class="flex items-center gap-2 text-xs font-bold text-[#14533C]">
                                <x-icon name="shield-check" class="w-4 h-4" />
                                <span>Transparansi Escrow Admin &amp; Potongan Pajak 5%</span>
                            </div>
                            <span class="text-[11px] font-mono text-slate-500">TERTAHAN DI ADMIN</span>
                        </div>

                        <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-2.5 text-xs">
                            <div class="flex justify-between text-slate-600">
                                <span>Tarif Pemeriksaan Home Visit</span>
                                <span class="font-mono tabular-nums font-semibold text-slate-900">@rupiah(175000)</span>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Transportasi Bandung (Sukajadi → Sarijadi)</span>
                                <span class="font-mono tabular-nums font-semibold text-slate-900">@rupiah(15000)</span>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Biaya Layanan Platform</span>
                                <span class="font-mono tabular-nums font-semibold text-slate-900">@rupiah(2500)</span>
                            </div>
                            <div class="pt-2.5 border-t border-slate-200 flex justify-between font-bold text-slate-900">
                                <span>Total Dibayar ke Admin GoPet (QRIS / VA)</span>
                                <span class="font-mono tabular-nums">@rupiah(192500)</span>
                            </div>
                            <div class="pt-2 border-t border-dashed border-slate-200 flex justify-between text-[11px] text-slate-500">
                                <span>Pajak Mitra 5% dipotong Admin saat pencairan</span>
                                <span class="font-mono tabular-nums text-amber-700 font-semibold">-@rupiah(8750) · Bersih Mitra @rupiah(181250)</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-slate-200">
                        <span class="text-xs text-slate-600">Dana aman di Admin hingga kunjungan terverifikasi selesai.</span>
                        <a href="{{ route('gps') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E]">
                            <x-icon name="map-pin" class="w-3.5 h-3.5" />
                            <span>Buka Pelacakan GPS</span>
                        </a>
                    </div>
                </div>

                {{-- Tahap 3: rekam medis --}}
                <div x-show="tahap === 2" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" class="space-y-5 h-full flex flex-col justify-between">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                            <div class="flex items-center gap-2 text-xs font-bold text-[#14533C]">
                                <x-icon name="file-check" class="w-4 h-4" />
                                <span>Arsip Rekam Medis &amp; Invoice Digital</span>
                            </div>
                            <span class="text-[11px] font-mono text-slate-500">TERSIMPAN OTOMATIS</span>
                        </div>

                        <div class="bg-white border border-slate-200 rounded-xl p-4 space-y-3 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900">{{ $rekamContoh?->nama_anabul ?? 'Mochi' }} ({{ $rekamContoh?->ras_anabul ?? 'Kucing Persia' }})</span>
                                <span class="font-mono text-[11px] text-slate-500">{{ $rekamContoh?->tanggal?->format('Y-m-d') ?? '2026-11-12' }}</span>
                            </div>
                            <div class="space-y-1.5">
                                <p class="text-slate-700"><span class="font-semibold text-slate-900">Diagnosis:</span> {{ $rekamContoh?->diagnosis ?? 'Gastritis ringan & kotoran telinga menumpuk' }}</p>
                                <p class="text-slate-600"><span class="font-semibold text-slate-900">Tindakan:</span> {{ $rekamContoh?->tindakan ?? 'Pemberian probiotik oral & ear cleanser' }}</p>
                            </div>
                            <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] text-emerald-700 font-semibold">
                                <span class="inline-flex items-center gap-1">
                                    <x-icon name="circle-check" class="w-3.5 h-3.5" />
                                    Ditangani {{ $rekamContoh?->penyediaJasa?->nama ?? 'drh. Jinten Anggraeni' }}
                                </span>
                                <span>Siap Dicetak / PDF</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-slate-200">
                        <span class="text-xs text-slate-600">Semua riwayat pemeriksaan dan bukti bayar tersimpan rapi.</span>
                        <a href="{{ route('riwayat') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E]">
                            <span>Lihat Riwayat &amp; Medis</span>
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ================= D. Direktori mitra ================= --}}
@php
    $daftarFilter = $mitra->map(fn ($m) => [
        'jenis' => $m->jenis,
        'teks' => strtolower($m->nama.' '.$m->spesialis.' '.$m->lokasi_base),
    ])->values()->all();
@endphp
<section x-data="direktoriMitra(@js($daftarFilter))" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-7">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#14533C]">Direktori Mitra Bandung</p>
            <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight mt-1">Dokter hewan &amp; pet sitter berlisensi resmi</h2>
        </div>
        @include('partials.filter-mitra', ['placeholder' => 'Cari nama atau area...', 'lebar' => 'w-52'])
    </div>

    {{-- Mitra unggulan (hanya saat tidak sedang mencari) --}}
    @if ($mitraUnggulan)
        <article x-show="!sedangFilter" class="bg-white border border-slate-200 rounded-2xl p-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-center" data-muncul>
            <div class="lg:col-span-8 flex flex-col sm:flex-row items-start gap-5">
                <div class="w-20 h-20 rounded-2xl overflow-hidden border border-slate-200 bg-slate-100 shrink-0">
                    <img src="{{ $mitraUnggulan->foto_url }}" alt="{{ $mitraUnggulan->nama }}" class="w-full h-full object-cover">
                </div>
                <div class="space-y-2 min-w-0">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="font-bold text-[#14533C]">Mitra Unggulan</span>
                        <span class="text-slate-300">·</span>
                        <span class="text-slate-600 font-medium">{{ $mitraUnggulan->jenis }}</span>
                        <span class="text-slate-300">·</span>
                        <span class="inline-flex items-center gap-1 font-semibold text-slate-900 tabular-nums">
                            <x-icon name="star" class="w-3.5 h-3.5 fill-amber-400 text-amber-400" />
                            @if ($mitraUnggulan->jumlah_ulasan > 0)
                                {{ number_format($mitraUnggulan->rating_rata, 1) }} ({{ $mitraUnggulan->jumlah_ulasan }} ulasan)
                            @else
                                <span class="font-normal text-slate-500">Belum ada ulasan</span>
                            @endif
                        </span>
                    </div>
                    <h3 class="text-xl font-bold text-slate-900">{{ $mitraUnggulan->nama }}</h3>
                    <p class="text-xs text-slate-600 leading-relaxed max-w-2xl">{{ $mitraUnggulan->bio }}</p>
                    <p class="text-[11px] font-medium text-slate-500">
                        @if ($mitraUnggulan->nama_klinik)<span class="text-slate-800 font-semibold">{{ $mitraUnggulan->nama_klinik }}</span> · @endif{{ collect([$mitraUnggulan->spesialis, $mitraUnggulan->dokumen_ref])->filter()->join(' · ') }}
                    </p>
                </div>
            </div>

            <div class="lg:col-span-4 lg:border-l lg:border-slate-200 lg:pl-6 flex flex-row lg:flex-col items-center lg:items-end justify-between gap-4">
                <div class="lg:text-right">
                    <span class="block text-[11px] text-slate-500">Tarif Kunjungan</span>
                    <span class="text-xl font-bold font-mono tabular-nums text-slate-900">@rupiah($mitraUnggulan->tarif)</span>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('chat', ['mitra' => $mitraUnggulan->id]) }}" @click.prevent="$dispatch('buka-chat', { lawan: {{ (int) ($mitraUnggulan->id) }} })" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        <x-icon name="message-square" class="w-3.5 h-3.5" />
                        <span>Chat</span>
                    </a>
                    <a href="{{ route('pesan.create', ['mitra' => $mitraUnggulan->id]) }}" class="px-4 py-2.5 rounded-xl bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E]">Pesan Kunjungan</a>
                </div>
            </div>
        </article>
    @endif

    <div x-show="jumlahCocok === 0" x-cloak class="bg-white border border-slate-200 rounded-2xl p-10 text-center text-sm font-semibold text-slate-700">
        Tidak ditemukan dokter atau sitter dengan kata kunci tersebut.
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5" data-muncul-grup>
        @foreach ($mitra as $m)
            @php $teks = strtolower($m->nama.' '.$m->spesialis.' '.$m->lokasi_base); @endphp
            <article x-show="cocok(@js($m->jenis), @js($teks)) && (sedangFilter || {{ $m->id === $mitraUnggulan?->id ? 'false' : 'true' }})"
                     class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col justify-between gap-4 hover:border-slate-300 hover:-translate-y-0.5 transition">
                <div class="flex items-start gap-4">
                    <div class="w-14 h-14 rounded-xl overflow-hidden border border-slate-200 bg-slate-100 shrink-0">
                        <img src="{{ $m->foto_url }}" alt="{{ $m->nama }}" class="w-full h-full object-cover">
                    </div>
                    <div class="min-w-0 flex-1 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-base font-bold text-slate-900 truncate">{{ $m->nama }}</h3>
                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-slate-900 tabular-nums shrink-0">
                                <x-icon name="star" class="w-3.5 h-3.5 fill-amber-400 text-amber-400" />
                                {{ number_format($m->rating_rata, 1) }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500">
                            <span class="font-semibold text-[#14533C]">{{ $m->jenis }}</span> ·
                            <span class="font-medium text-slate-700">{{ $m->nama_klinik }}</span> ·
                            <span class="tabular-nums">{{ $m->pengalaman_tahun }} thn</span>
                        </p>
                        <p class="text-xs text-slate-600 line-clamp-2 pt-0.5">{{ $m->bio }}</p>
                        <p class="text-[11px] text-slate-500 pt-1 truncate">
                            {{ $m->dokumen_ref }} ·
                            <span class="{{ $m->status_ketersediaan === 'Tersedia' ? 'text-emerald-700' : 'text-amber-700' }} font-semibold">{{ $m->status_ketersediaan }}</span>
                        </p>
                    </div>
                </div>

                <div class="pt-3.5 border-t border-slate-100 flex items-center justify-between gap-3">
                    <div>
                        <span class="block text-[11px] text-slate-500">Tarif Kunjungan</span>
                        <span class="text-base font-bold font-mono tabular-nums text-slate-900">@rupiah($m->tarif)</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('chat', ['mitra' => $m->id]) }}" @click.prevent="$dispatch('buka-chat', { lawan: {{ (int) ($m->id) }} })" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            <x-icon name="message-square" class="w-3.5 h-3.5" />
                            <span>Chat</span>
                        </a>
                        <a href="{{ route('pesan.create', ['mitra' => $m->id]) }}" class="px-3.5 py-2 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E]">Pesan</a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
</section>

{{-- ================= E. Cerita pemilik + form ulasan ================= --}}
@php
    $ulasanGagal = $errors->any() && old('form') === 'ulasan';
@endphp
<section id="cerita" x-data="{ bukaUlasan: @js((bool) (session('ulasan_terkirim') || $ulasanGagal)), rating: {{ (int) old('rating', 5) }} }"
         class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-14 pt-4 space-y-8 scroll-mt-20">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-t border-slate-200 pt-10">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#14533C]">Cerita Pemilik Anabul</p>
            <h2 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight mt-1">Pengalaman nyata dari rumah-rumah di Bandung</h2>
        </div>
        @if ($pemilikLogin)
            <button type="button" @click="bukaUlasan = !bukaUlasan"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-800 hover:bg-slate-50 cursor-pointer self-start sm:self-auto whitespace-nowrap">
                <span x-show="bukaUlasan" class="inline-flex items-center gap-2"><x-icon name="x" class="w-3.5 h-3.5" /> Tutup Form Ulasan</span>
                <span x-show="!bukaUlasan" class="inline-flex items-center gap-2"><x-icon name="plus" class="w-3.5 h-3.5 text-[#14533C]" /> Bagikan Pengalaman Anda</span>
            </button>
        @else
            <button type="button"
                    @click="$dispatch('buka-auth', { tab: @js($sudahLogin ? null : 'login'), notice: @js($sudahLogin ? 'Ulasan hanya bisa dikirim dari akun Pemilik Hewan.' : 'Masuk akun GoPet terlebih dahulu untuk membagikan ulasan pengalaman Anda.') })"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-800 hover:bg-slate-50 cursor-pointer self-start sm:self-auto whitespace-nowrap">
                <x-icon name="plus" class="w-3.5 h-3.5 text-[#14533C]" />
                <span>Bagikan Pengalaman Anda</span>
            </button>
        @endif
    </div>

    @if ($pemilikLogin)
        <div x-show="bukaUlasan" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2">
            <form method="POST" action="{{ route('ulasan.store') }}" class="bg-white border border-slate-200 rounded-2xl p-6 grid grid-cols-1 md:grid-cols-12 gap-5 items-end">
                @csrf
                <input type="hidden" name="form" value="ulasan">
                <input type="hidden" name="rating" :value="rating">

                @if (session('ulasan_terkirim'))
                    <div class="md:col-span-12 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-800">
                        Terima kasih! Ulasan Anda berhasil ditambahkan ke cerita Bandung.
                    </div>
                @endif
                @if ($ulasanGagal)
                    <div class="md:col-span-12 p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">{{ $errors->first() }}</div>
                @endif

                <div class="md:col-span-4">
                    <label for="ulasan-hewan" class="block text-xs font-semibold text-slate-700 mb-1">Nama &amp; Jenis Anabul</label>
                    <input id="ulasan-hewan" type="text" name="nama_hewan" value="{{ old('nama_hewan') }}" required placeholder="Contoh: Mochi (Kucing Persia)"
                           class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                </div>

                <div class="md:col-span-4">
                    <label for="ulasan-mitra" class="block text-xs font-semibold text-slate-700 mb-1">Dokter / Pet Sitter</label>
                    <select id="ulasan-mitra" name="penyedia_jasa_id" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg bg-white focus:outline-none focus:border-[#14533C]">
                        @foreach ($mitra as $m)
                            <option value="{{ $m->id }}" @selected((int) old('penyedia_jasa_id') === $m->id)>{{ $m->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-4">
                    <span class="block text-xs font-semibold text-slate-700 mb-1.5">Rating Kepuasan</span>
                    <div class="flex items-center gap-1 py-1">
                        @for ($n = 1; $n <= 5; $n++)
                            <button type="button" @click="rating = {{ $n }}" class="p-0.5 cursor-pointer" aria-label="{{ $n }} bintang">
                                <span :class="rating >= {{ $n }} ? 'text-amber-400 [&_svg]:fill-amber-400' : 'text-slate-300'">
                                    <x-icon name="star" class="w-5 h-5" />
                                </span>
                            </button>
                        @endfor
                    </div>
                </div>

                <div class="md:col-span-9">
                    <label for="ulasan-isi" class="block text-xs font-semibold text-slate-700 mb-1">Cerita Pengalaman</label>
                    <input id="ulasan-isi" type="text" name="pengalaman" value="{{ old('pengalaman') }}" required placeholder="Ceritakan kesan Anda saat dokter atau sitter datang ke rumah..."
                           class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                </div>

                <div class="md:col-span-3">
                    <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E] cursor-pointer">Kirim Ulasan</button>
                </div>
            </form>
        </div>
    @endif

    @php
        $ulasanUtama = $ulasan->first();
        $ulasanLain = $ulasan->slice(1, 2);
    @endphp
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch" data-muncul-grup>
        @if ($ulasanUtama)
            <article class="lg:col-span-7 bg-white border border-slate-200 rounded-2xl p-7 sm:p-8 flex flex-col justify-between gap-6">
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="font-display text-4xl leading-none text-[#14533C] font-bold select-none">“</span>
                        <div class="flex items-center gap-0.5">
                            @for ($i = 0; $i < $ulasanUtama->rating; $i++)
                                <x-icon name="star" class="w-4 h-4 fill-amber-400 text-amber-400" />
                            @endfor
                        </div>
                    </div>
                    <blockquote class="font-display text-lg sm:text-xl font-semibold text-slate-900 leading-relaxed">{{ $ulasanUtama->pengalaman }}</blockquote>
                </div>
                <div class="pt-5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div>
                        <span class="font-bold text-slate-900">{{ $ulasanUtama->nama_pemilik }}</span>
                        <span class="text-slate-400 mx-1.5">·</span>
                        <span class="text-slate-600">{{ $ulasanUtama->nama_hewan }}</span>
                    </div>
                    <span class="text-slate-500">Ditangani oleh {{ $ulasanUtama->penyediaJasa?->nama ?? "mitra GoPet" }} · {{ $ulasanUtama->created_at?->translatedFormat('d M Y') }}</span>
                </div>
            </article>
        @endif

        <div class="lg:col-span-5 flex flex-col gap-5">
            @foreach ($ulasanLain as $u)
                <article class="flex-1 bg-white border border-slate-200 rounded-2xl p-5 flex flex-col justify-between gap-3">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="text-xs">
                                <span class="font-bold text-slate-900">{{ $u->nama_pemilik }}</span>
                                <span class="text-slate-400 mx-1.5">·</span>
                                <span class="text-slate-600">{{ $u->nama_hewan }}</span>
                            </div>
                            <div class="flex items-center gap-0.5">
                                @for ($i = 0; $i < $u->rating; $i++)
                                    <x-icon name="star" class="w-3.5 h-3.5 fill-amber-400 text-amber-400" />
                                @endfor
                            </div>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">{{ $u->pengalaman }}</p>
                    </div>
                    <p class="text-[11px] text-slate-400 pt-2 border-t border-slate-100">Ditangani oleh {{ $u->penyediaJasa?->nama ?? "mitra GoPet" }} · {{ $u->created_at?->translatedFormat('d M Y') }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endsection
