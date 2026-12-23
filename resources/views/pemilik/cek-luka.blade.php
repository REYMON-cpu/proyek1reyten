@extends('layouts.app')

@section('title', 'Cek Luka — GoPet')

@section('content')
@php
    $cfgCek = [
        'pakar' => $pakar,
        'lokasi' => $lokasi,
        'dokter' => $dokterJs,
        'hewan' => $hewan->map(fn ($h) => ['id' => $h->id, 'nama' => $h->nama_hewan])->values()->all(),
        'awal' => $awal,
    ];
@endphp
<section x-data="cekLuka(@js($cfgCek))" @pageshow.window="sedangSkrining = false" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-7">
    {{-- Judul + alur 3 langkah --}}
    <div class="space-y-5 border-b border-slate-200 pb-6" data-muncul>
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="space-y-1.5 max-w-2xl">
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#14533C]">Skrining Hibrida · GoPet AI &amp; Sistem Pakar</p>
                <h1 class="font-display text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">Cek Luka &amp; Pilih Dokter Terdekat</h1>
                <p class="text-sm text-slate-600 leading-relaxed">Periksa kondisi anabul dalam 3 langkah ringkas: unggah foto luka, jawab gejala singkat, lalu pilih Dokter Hewan terdekat berdasarkan jarak peta Bandung.</p>
            </div>
            <div class="bg-amber-50/90 border border-amber-200 rounded-xl px-4 py-3 text-xs text-amber-950 max-w-md flex items-start gap-2.5">
                <x-icon name="alert" class="w-4 h-4 text-amber-700 shrink-0 mt-0.5" />
                <span><strong>Catatan Medis:</strong> Hasil AI dan Certainty Factor merupakan skrining awal, bukan diagnosis. Tidak adanya deteksi AI tidak memastikan hewan bebas luka.</span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs" data-muncul-grup>
            @foreach ([['01', 'Foto Luka & Lokasi Rumah', 'Tentukan anabul & area Bandung'], ['02', 'Jawab Gejala Sistem Pakar', 'Hitung keyakinan & urgensi otomatis'], ['03', 'Pilih Dokter Terdekat', 'Urut jarak Peta · langsung Chat / Pesan']] as [$no, $judul, $ket])
                <div class="bg-white border border-slate-200 rounded-xl px-4 py-3 flex items-center gap-3">
                    <span class="font-mono font-bold text-[#14533C] tabular-nums">{{ $no }}</span>
                    <div>
                        <p class="font-bold text-slate-900">{{ $judul }}</p>
                        <p class="text-[11px] text-slate-500">{{ $ket }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    @if ($errors->any())
        <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-800">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('skrining.simpan') }}" enctype="multipart/form-data" @submit="mulaiSkrining($event)" :aria-busy="sedangSkrining" class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
        @csrf
        @if ($dimuat)
            <input type="hidden" name="skrining_tersimpan_id" value="{{ $dimuat->id }}">
        @endif
        <input type="hidden" name="pola_visual" :value="visual">
        <input type="hidden" name="penyedia_jasa_id" :value="dokterId ?? ''">
        @foreach ($pakar['gejala'] as $kode => $g)
            <input type="hidden" name="jawaban[{{ $kode }}]" :value="jawaban['{{ $kode }}'] ?? 0">
        @endforeach

        {{-- ================= KIRI: langkah 1 & 2 ================= --}}
        <div class="lg:col-span-6 space-y-6">
            {{-- Kartu 1: anabul, lokasi, foto, pola visual --}}
            <div class="bg-white border border-slate-200 rounded-2xl p-6 space-y-5" data-muncul>
                <div>
                    <h2 class="text-base font-bold text-slate-900">1. Data Anabul, Lokasi &amp; Foto Luka</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Lokasi dipakai untuk mengurutkan Dokter Hewan terdekat dan ongkos kunjungan.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="cek-anabul" class="block text-[11px] font-semibold text-slate-700 mb-1">Profil Anabul</label>
                        <select id="cek-anabul" name="anabul" x-model="anabul"
                                class="w-full px-3 py-2 text-xs font-semibold bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none focus:border-[#14533C]">
                            @foreach ($hewan as $h)
                                <option value="{{ $h->id }}">{{ $h->nama_hewan }} ({{ $h->jenis }})</option>
                            @endforeach
                            <option value="manual-kucing">Kucing Lainnya</option>
                            <option value="manual-anjing">Anjing Lainnya</option>
                        </select>
                    </div>
                    <div>
                        <label for="cek-lokasi" class="block text-[11px] font-semibold text-slate-700 mb-1">Lokasi Rumah (Area Bandung)</label>
                        <div class="relative">
                            <x-icon name="map-pin" class="w-3.5 h-3.5 text-[#14533C] absolute left-3 top-2.5" />
                            <select id="cek-lokasi" name="lokasi" x-model.number="lokasiIdx"
                                    class="w-full pl-8 pr-3 py-2 text-xs font-semibold bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:outline-none focus:border-[#14533C]">
                                @foreach ($lokasi as $i => $l)
                                    <option value="{{ $i }}">{{ $l['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Unggah foto (disimpan privat saat hasil disimpan) --}}
                <input x-ref="foto" id="foto-luka" type="file" name="foto" accept="image/jpeg,image/png,image/webp" @change="pilihFoto($event)" class="hidden">

                <label x-show="!fotoUrl" for="foto-luka"
                       class="flex flex-col items-center justify-center gap-2.5 border-2 border-dashed border-slate-300 hover:border-[#14533C] bg-[#F8FAF9] rounded-xl p-6 text-center cursor-pointer transition-colors">
                    <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-[#14533C]">
                        <x-icon name="camera" class="w-5 h-5" />
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-900">Klik untuk unggah foto area luka anabul</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">Format JPG, PNG, WEBP maks. 5 MB · opsional</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700">
                        <x-icon name="upload" class="w-3.5 h-3.5 text-[#14533C]" /> <span>Pilih Berkas Foto</span>
                    </span>
                </label>

                <div x-show="fotoUrl" x-cloak class="border border-slate-200 rounded-xl overflow-hidden bg-slate-50">
                    <div class="relative aspect-[16/9] bg-slate-900/5 overflow-hidden">
                        <img :src="fotoUrl" alt="Pratinjau foto luka anabul" class="w-full h-full object-contain">
                        <button type="button" @click="hapusFoto()" aria-label="Hapus foto"
                                class="absolute top-3 right-3 w-8 h-8 rounded-lg bg-white/95 border border-slate-200 flex items-center justify-center text-slate-700 hover:text-red-600 cursor-pointer">
                            <x-icon name="x" class="w-4 h-4" />
                        </button>
                    </div>
                    <div class="px-4 py-2.5 bg-white border-t border-slate-200 flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2 min-w-0">
                            <x-icon name="image" class="w-4 h-4 text-[#14533C] shrink-0" />
                            <span class="font-semibold text-slate-800 truncate" x-text="fotoNama"></span>
                        </div>
                        <div class="flex items-center gap-3 shrink-0">
                            <span class="font-mono text-[11px] text-slate-500 tabular-nums" x-text="`${fotoKb} KB`"></span>
                            <label for="foto-luka" class="text-xs font-semibold text-[#14533C] hover:underline cursor-pointer">Ganti Foto</label>
                        </div>
                    </div>
                </div>
                <div x-show="fotoGalat" x-cloak class="text-xs text-red-600 font-medium" role="alert">
                    <p x-text="fotoGalat"></p>
                    <button type="button" @click="hapusFoto()" class="mt-1 underline">Lanjut tanpa foto</button>
                </div>

                {{-- Pola visual --}}
                <div class="space-y-2.5 pt-2 border-t border-slate-100">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-bold text-slate-900">Pola Visual yang Terlihat pada Foto</p>
                        <span class="text-[11px] text-slate-500">Pilih yang paling mirip dengan foto</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach ($pakar['kategori'] as $id => $kat)
                            <button type="button" @click="visual = '{{ $id }}'"
                                    class="text-left p-3 rounded-xl border transition-colors cursor-pointer"
                                    :class="visual === '{{ $id }}' ? 'border-[#14533C] bg-[#14533C]/[0.05]' : 'border-slate-200 bg-white hover:border-slate-300'">
                                <span class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-slate-900">{{ $kat['label'] }}</span>
                                    <span x-show="visual === '{{ $id }}'" class="text-[#14533C]"><x-icon name="circle-check" class="w-3.5 h-3.5 shrink-0" /></span>
                                </span>
                                <span class="block text-[11px] text-slate-500 mt-1 leading-snug">{{ $kat['visual_ciri'] }}</span>
                            </button>
                        @endforeach
                    </div>
                    <div class="pt-2 flex flex-wrap items-center gap-2">
                        <span class="text-[11px] font-medium text-slate-500 flex items-center gap-1"><x-icon name="sparkles" class="w-3 h-3 text-amber-600" /> Uji cepat:</span>
                        @foreach ($pakar['skenario'] as $sk)
                            <button type="button" @click="terapkan(@js($sk))"
                                    class="px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 hover:border-[#14533C] hover:text-[#14533C] text-[11px] font-medium text-slate-700 cursor-pointer transition-colors">{{ $sk['label'] }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Kartu 2: kuesioner gejala --}}
            <div class="bg-white border border-slate-200 rounded-2xl p-6 space-y-5" data-muncul>
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">2. Gejala Klinis Tambahan (Sistem Pakar CF)</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Pilih seberapa yakin Anda melihat gejala berikut pada anabul.</p>
                    </div>
                    <button type="button" @click="reset()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer shrink-0">
                        <x-icon name="rotate-ccw" class="w-3.5 h-3.5" /> <span>Reset</span>
                    </button>
                </div>

                <div class="divide-y divide-slate-100">
                    @foreach ($pakar['gejala'] as $kode => $g)
                        <div class="py-4 first:pt-0 last:pb-0 space-y-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-xs font-bold text-slate-900"><span class="font-mono text-[#14533C] mr-1.5">{{ $kode }}</span>{{ $g['pertanyaan'] }}</p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">{{ $g['penjelasan'] }}</p>
                                </div>
                                <span class="font-mono text-[11px] font-semibold text-slate-500 tabular-nums shrink-0" x-text="`CF ${Number(jawaban['{{ $kode }}'] ?? 0).toFixed(1)}`"></span>
                            </div>
                            <div class="grid grid-cols-5 gap-1.5 p-1 bg-slate-100 rounded-lg" role="radiogroup" aria-label="{{ $kode }}">
                                @foreach ($pakar['opsi'] as $o)
                                    <button type="button" role="radio" :aria-checked="Number(jawaban['{{ $kode }}'] ?? 0) === {{ $o['nilai'] }}"
                                            @click="jawaban['{{ $kode }}'] = {{ $o['nilai'] }}"
                                            class="py-1.5 px-1 text-[11px] font-semibold rounded-md transition-colors cursor-pointer truncate"
                                            :class="Number(jawaban['{{ $kode }}'] ?? 0) === {{ $o['nilai'] }} ? 'bg-white text-[#14533C] shadow-xs' : 'text-slate-600 hover:text-slate-900'">{{ $o['label'] }}</button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                    <span class="text-[11px] text-slate-500">Prediksi CF diperbarui otomatis. Simpan untuk mencatat hasil dan menganalisis foto jika model AI tersedia.</span>
                    <button type="submit" name="aksi" value="simpan" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-200 bg-white text-slate-800 text-xs font-semibold hover:bg-slate-50 cursor-pointer">
                        <x-icon name="file-text" class="w-4 h-4 text-[#14533C]" /> <span>Simpan Catatan Skrining</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- ================= KANAN: hasil, penanganan, dokter, jejak CF ================= --}}
        <div class="lg:col-span-6 space-y-6">


            {{-- Hasil analisis visual AI tersimpan --}}
            @if ($dimuat)
                <div id="hasil-ai-tersimpan" class="space-y-3">
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                        <p class="text-xs font-bold text-emerald-900">
                            Hasil Skrining Tersimpan #{{ $dimuat->id }}
                        </p>
                        <p class="text-[11px] text-emerald-800 mt-1">
                            {{ $dimuat->nama_hewan }} -
                            {{ $dimuat->created_at?->format('d/m/Y H:i') }}
                        </p>
                        <p class="text-[11px] text-emerald-800 mt-1">
                            Panel ini menampilkan hasil skrining sebelumnya. Perubahan foto atau jawaban saat ini tidak mengubah hasil tersimpan.
                        </p>
                        <p class="text-xs font-semibold text-emerald-900 mt-2">
                            Certainty Factor tersimpan: {{ $dimuat->cf_persen }}%
                            - {{ $dimuat->label_hasil }}
                        </p>

                    <p id="urgensi-tersimpan"
                       class="text-xs font-bold {{ $dimuat->warnaUrgensi() }}">
                        Tingkat Urgensi Tersimpan: {{ $dimuat->urgensi }}
                    </p>
                    @if ($dimuat->urgensi === 'Darurat Klinik')
                        <p class="text-xs font-semibold text-red-800">
                            Segera ke klinik hewan; jangan menunggu Home Visit.
                        </p>
                    @endif
                    </div>

                    @include('partials.hasil-ai-luka', [
                        'skrining' => $dimuat
                    ])
                    @include('partials.review-skrining')
                </div>
            @else
                <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#14533C]">
                        GoPet AI
                    </p>

                    <h3 class="text-base font-bold text-slate-900">
                        Analisis Visual Luka
                    </h3>

                    <p class="text-xs text-slate-600 leading-relaxed">
                        Unggah foto luka dan simpan skrining untuk menjalankan
                        analisis visual menggunakan YOLOv8n.
                    </p>

                    <div class="rounded-xl border-2 border-dashed border-slate-200
                        bg-slate-50 p-6 text-center space-y-2">

                        <x-icon name="camera"
                            class="w-8 h-8 mx-auto text-slate-400" />

                        <p class="text-xs font-semibold text-slate-700">
                            Menunggu analisis foto
                        </p>

                        <p class="text-[11px] text-slate-500">
                            Jika model AI tersedia, hasil deteksi, bounding box, dan confidence
                            ditampilkan setelah skrining disimpan.
                        </p>
                    </div>
                </div>
            @endif

            {{-- Hasil utama CF (bukan confidence AI) --}}
            <div class="bg-white border border-slate-200 rounded-2xl p-6 space-y-5" data-muncul>
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#14533C]">Prediksi CF saat ini · <span x-text="namaAnabul"></span></p>
                        <h2 class="font-display text-xl sm:text-2xl font-bold text-slate-900 mt-1" x-text="hasil.utama.label"></h2>
                        <p class="text-xs font-mono text-slate-500 mt-0.5" x-text="hasil.utama.nama_medis"></p>
                    </div>
                    <div class="text-right">
                        <span class="block text-[11px] text-slate-500">Keyakinan (CF)</span>
                        <span class="text-3xl font-bold font-mono tabular-nums text-[#14533C]" x-text="`${persenTampil}%`"></span>
                    </div>
                </div>

                <div class="border rounded-xl p-4 space-y-1 transition-colors" :class="gayaUrgensi">
                    <div class="flex items-center gap-2 text-xs font-bold">
                        <x-icon name="alert" class="w-4 h-4 shrink-0" />
                        <span x-text="`Tingkat Urgensi: ${hasil.urgensi}`"></span>
                    </div>
                    <p class="text-xs leading-relaxed opacity-90" x-text="hasil.alasan"></p>
                </div>

                <p class="text-xs text-slate-600 leading-relaxed" x-text="hasil.utama.deskripsi"></p>

                <div class="space-y-2.5 pt-2 border-t border-slate-100">
                    <p class="text-xs font-bold text-slate-900">3 Kemungkinan Teratas (Certainty Factor)</p>
                    <template x-for="(k, i) in hasil.ranking" :key="k.id">
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-slate-800"><span class="font-mono text-slate-400 mr-1.5" x-text="`0${i + 1}`"></span><span x-text="k.label"></span></span>
                                <span class="font-mono font-bold tabular-nums text-slate-900" x-text="`${k.persen}%`"></span>
                            </div>
                            <div class="h-2 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-[width] duration-500 ease-out" :class="['bg-[#14533C]', 'bg-amber-500', 'bg-slate-400'][i]" :style="`width: ${k.persen}%`"></div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Penanganan awal & yang dihindari --}}
            <div class="bg-white border border-slate-200 rounded-2xl p-6 grid grid-cols-1 sm:grid-cols-2 gap-6" data-muncul>
                <div class="space-y-2.5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#14533C]">Penanganan Awal Aman</h3>
                    <ul class="space-y-2 text-xs text-slate-700 leading-relaxed">
                        <template x-for="langkah in hasil.utama.pertolongan">
                            <li class="flex items-start gap-2"><span class="text-emerald-700 mt-0.5"><x-icon name="circle-check" class="w-3.5 h-3.5 shrink-0" /></span><span x-text="langkah"></span></li>
                        </template>
                    </ul>
                </div>
                <div class="space-y-2.5 sm:border-l sm:border-slate-200 sm:pl-6">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-amber-800">Sebaiknya Dihindari</h3>
                    <ul class="space-y-2 text-xs text-slate-700 leading-relaxed">
                        <template x-for="larangan in hasil.utama.hindari">
                            <li class="flex items-start gap-2"><span class="text-red-600 mt-0.5"><x-icon name="x" class="w-3.5 h-3.5 shrink-0" /></span><span x-text="larangan"></span></li>
                        </template>
                    </ul>
                </div>
                <p class="sm:col-span-2 text-[11px] text-slate-500 border-t border-slate-100 pt-3">Rekomendasi layanan: <strong class="text-slate-800" x-text="hasil.urgensi === 'Darurat Klinik' ? 'Segera ke klinik hewan; jangan menunggu Home Visit.' : hasil.utama.rekomendasi"></strong></p>
            </div>

            {{-- Langkah 3: pilih dokter terdekat --}}
            <div class="bg-white border-2 border-[#14533C] rounded-2xl p-6 space-y-4" data-muncul>
                <div class="border-b border-slate-100 pb-3">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#14533C] flex items-center gap-1.5">
                        <x-icon name="stethoscope" class="w-3.5 h-3.5" /> <span>3. Pilih Dokter &amp; Klinik Asal (Urut Terdekat di Peta)</span>
                    </p>
                    <p class="text-xs text-slate-500 mt-0.5">Jarak dihitung dari lokasi klinik tempat praktik ke area <strong x-text="areaTerpilih"></strong>. Klik untuk memilih.</p>
                </div>

                <div class="space-y-2.5">
                    <template x-for="(d, i) in dokterUrut" :key="d.id">
                        <button type="button" @click="dokterId = d.id"
                                class="w-full text-left p-3.5 rounded-xl border transition-colors cursor-pointer flex items-center justify-between gap-3"
                                :class="dokterId === d.id ? 'border-[#14533C] bg-[#14533C]/[0.05]' : 'border-slate-200 hover:border-slate-300 bg-white'">
                            <span class="flex items-center gap-3 min-w-0">
                                <img :src="d.foto" :alt="d.nama" class="w-11 h-11 rounded-lg object-cover border border-slate-200 shrink-0">
                                <span class="min-w-0">
                                    <span class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-xs font-bold text-slate-900 truncate" x-text="d.nama"></span>
                                        <span x-show="i === 0" class="text-[10px] font-bold text-[#14533C]">· Terdekat &amp; Disarankan</span>
                                    </span>
                                    <span class="block text-[11px] font-medium text-slate-700 mt-0.5 truncate" x-text="d.klinik"></span>
                                    <span class="block text-[11px] text-slate-500 mt-0.5">
                                        <span class="font-mono font-semibold text-slate-800 tabular-nums" x-text="`${d.km.toFixed(1)} km (~${d.eta} mnt)`"></span>
                                        · <span x-text="d.lokasiBase"></span> ·
                                        <span class="font-semibold" :class="d.status === 'Tersedia' ? 'text-emerald-700' : 'text-amber-700'" x-text="d.status"></span>
                                    </span>
                                </span>
                            </span>
                            <span class="text-right shrink-0">
                                <span class="block text-xs font-bold font-mono tabular-nums text-slate-900" x-text="rupiah(d.tarif)"></span>
                                <span class="block text-[10px] text-slate-500 font-mono tabular-nums" x-text="`+${rupiah(d.transport)} transport`"></span>
                                <span class="inline-flex items-center gap-0.5 text-[10px] text-slate-600 mt-0.5"><span class="text-amber-400"><x-icon name="star" class="w-3 h-3 fill-amber-400" /></span><span class="tabular-nums" x-text="d.rating.toFixed(1)"></span></span>
                            </span>
                        </button>
                    </template>
                    <p x-show="!dokterUrut.length" class="text-xs text-slate-500 text-center py-4">Belum ada dokter hewan terverifikasi.</p>
                </div>

                <div x-show="dokterAktif" class="pt-2 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200">
                    <div class="text-xs text-slate-600">Dokter dipilih: <strong class="text-slate-900" x-text="dokterAktif?.nama"></strong></div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        @if ($dimuat)
                            <p class="w-full text-xs text-slate-600">Teruskan hasil #{{ $dimuat->id }} ({{ $dimuat->nama_hewan }}), bukan perubahan formulir saat ini.</p>
                            <button type="submit" name="aksi" value="chat_tersimpan" class="px-4 py-2 rounded-xl bg-[#14533C] text-white text-xs font-bold">Chat hasil #{{ $dimuat->id }}</button>
                            @if ($dimuat->urgensi !== 'Darurat Klinik')
                                <button type="submit" name="aksi" value="pesan_tersimpan" :disabled="!dokterAktif?.bisaDipesan || hasil.urgensi === 'Darurat Klinik'" class="px-4 py-2 rounded-xl border text-xs font-bold disabled:opacity-40">Pesan dengan hasil #{{ $dimuat->id }}</button>
                            @endif
                        @endif
                        <button type="submit" name="aksi" value="chat"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-800 text-xs font-semibold hover:bg-slate-50 cursor-pointer">
                            <x-icon name="message-square" class="w-3.5 h-3.5 text-[#14533C]" /> <span>Chat dengan skrining baru</span>
                        </button>
                        <button type="submit" name="aksi" value="pesan" :disabled="!dokterAktif?.bisaDipesan || hasil.urgensi === 'Darurat Klinik'"
                                :title="dokterAktif?.bisaDipesan ? '' : 'Dokter ini sedang tidak menerima pesanan'"
                                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#14533C] text-white text-xs font-bold hover:bg-[#0F3F2E] cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                            <x-icon name="calendar" class="w-3.5 h-3.5" /> <span>Pesan dengan skrining baru</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Jejak perhitungan MYCIN --}}
            <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden" data-muncul>
                <button type="button" @click="tampilJejak = !tampilJejak" :aria-expanded="tampilJejak"
                        class="w-full px-6 py-4 flex items-center justify-between gap-4 text-left cursor-pointer hover:bg-slate-50/70 transition-colors">
                    <span>
                        <span class="block text-xs font-bold text-slate-900">Detail Perhitungan Sistem Pakar (Rumus MYCIN Certainty Factor)</span>
                        <span class="block text-[11px] text-slate-500 mt-0.5 font-mono">CF(H,E) = CF_pakar × CF_user · CF_gabungan = CF1 + CF2(1 − CF1)</span>
                    </span>
                    <span class="text-slate-500 transition-transform shrink-0" :class="tampilJejak && 'rotate-180'"><x-icon name="chevron-down" class="w-4 h-4" /></span>
                </button>
                <div x-show="tampilJejak" x-cloak x-transition.opacity.duration.200ms>
                    <div class="px-6 pb-5 pt-2 border-t border-slate-100 overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 text-[11px] text-slate-500">
                                    <th class="py-2 pr-3 font-semibold">Aturan</th>
                                    <th class="py-2 px-2 font-semibold text-right">CF Pakar</th>
                                    <th class="py-2 px-2 font-semibold text-right">CF User</th>
                                    <th class="py-2 px-2 font-semibold text-right">CF Rule</th>
                                    <th class="py-2 pl-2 font-semibold text-right">CF Gabungan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="j in hasil.utama.jejak" :key="j.kode">
                                    <tr>
                                        <td class="py-2 pr-3 text-slate-700"><span class="font-mono font-semibold text-[#14533C] mr-1.5" x-text="j.kode"></span><span class="line-clamp-1" x-text="j.label"></span></td>
                                        <td class="py-2 px-2 text-right font-mono tabular-nums text-slate-600" x-text="j.cfPakar.toFixed(2)"></td>
                                        <td class="py-2 px-2 text-right font-mono tabular-nums text-slate-600" x-text="j.cfUser.toFixed(2)"></td>
                                        <td class="py-2 px-2 text-right font-mono font-semibold tabular-nums text-slate-900" x-text="j.cfHasil.toFixed(3)"></td>
                                        <td class="py-2 pl-2 text-right font-mono tabular-nums text-slate-600" x-text="j.cfGabungan.toFixed(3)"></td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot>
                                <tr class="border-t border-slate-200 bg-slate-50/70 font-bold text-slate-900">
                                    <td colspan="4" class="py-2.5 pr-3">Hasil Akhir CF Gabungan (<span x-text="hasil.utama.label"></span>)</td>
                                    <td class="py-2.5 pl-2 text-right font-mono tabular-nums text-[#14533C]" x-text="`${(hasil.utama.cf * 100).toFixed(1)}%`"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </form>

    {{-- Indikator proses; tidak mengubah payload formulir native. --}}
    <template x-teleport="body">
        <div x-show="sedangSkrining" x-cloak class="fixed inset-0 z-[9999] bg-slate-900/60 flex items-center justify-center p-5" role="status" aria-live="polite">
            <div class="w-full max-w-sm rounded-2xl bg-white p-7 text-center shadow-xl space-y-4">
                <div class="mx-auto h-12 w-12 rounded-full border-4 border-emerald-100 border-t-[#14533C] motion-safe:animate-spin" aria-hidden="true"></div>
                <p class="text-[11px] font-bold tracking-widest text-[#14533C]">GOPET AI</p>
                <h2 class="text-lg font-bold text-slate-900" x-text="fotoUrl ? 'Menganalisis foto luka' : 'Memproses skrining'"></h2>
                <p class="text-sm text-slate-600" x-text="fotoUrl ? 'Sistem memproses foto dan menyimpan hasil skrining.' : 'Sistem menyimpan hasil skrining berdasarkan gejala.'"></p>
                <p class="text-xs text-slate-500">Mohon tunggu. Jangan muat ulang halaman atau kirim formulir kembali.</p>
            </div>
        </div>
    </template>

    {{-- Riwayat Cek Luka tersimpan --}}
    @if ($riwayat->isNotEmpty())
        <div class="pt-6 border-t border-slate-200 space-y-4" data-muncul>
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Riwayat Cek Luka Tersimpan ({{ $riwayat->count() }}{{ $riwayat->count() >= 6 ? ' terbaru' : '' }})</h2>
                <span class="text-xs text-slate-500">Tersimpan di akun Anda</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($riwayat as $r)
                    <div class="bg-white border rounded-2xl p-4 flex items-start gap-3.5 {{ $dimuat?->id === $r->id ? 'border-[#14533C]' : 'border-slate-200' }}">
                        @if ($r->foto)
                            <img src="{{ route('skrining.foto', $r) }}" alt="Foto luka {{ $r->nama_hewan }}" class="w-14 h-14 rounded-xl object-cover border border-slate-200 shrink-0">
                        @else
                            <div class="w-14 h-14 rounded-xl bg-[#F8FAF9] border border-slate-200 flex items-center justify-center text-[#14533C] shrink-0">
                                <x-icon name="file-text" class="w-5 h-5" />
                            </div>
                        @endif
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-900 truncate">{{ $r->nama_hewan }} ({{ $r->jenis_hewan }})</span>
                                <span class="font-mono text-xs font-bold text-[#14533C] tabular-nums shrink-0">CF {{ $r->cf_persen }}%</span>
                            </div>
                            <p class="text-xs font-semibold text-slate-700 truncate">{{ $r->label_hasil }}</p>
                            <p class="text-[11px] font-semibold {{ $r->warnaUrgensi() }} truncate">{{ $r->urgensi }}</p>
                            <p class="text-[10px] font-mono text-slate-400">{{ $r->created_at?->translatedFormat('d M Y, H:i') }}{{ $r->penyediaJasa ? ' · '.$r->penyediaJasa->nama : '' }}</p>
                            <div class="flex items-center gap-3 pt-1">
                                <a href="{{ route('skrining', ['muat' => $r->id]) }}" class="text-[11px] font-semibold text-[#14533C] hover:underline">Muat ulang</a>
                                <form method="POST" action="{{ route('skrining.hapus', $r) }}" onsubmit="return confirm('Hapus riwayat Cek Luka ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[11px] font-semibold text-slate-500 hover:text-red-600 cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</section>
@endsection
