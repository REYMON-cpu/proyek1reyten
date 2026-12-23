
{{-- Detail hasil Cek Luka yang dilampirkan pemilik pada pesanan ($p) --}}

@php
    $s = $p->skriningLuka;
@endphp

@if ($s)

    @php
        $warnaLabel = match ($s->urgensi) {
            'Darurat Klinik' => 'bg-red-50 border-red-200 text-red-800',
            'Perlu Home Visit Dokter' => 'bg-amber-50 border-amber-200 text-amber-800',
            default => 'bg-emerald-50 border-emerald-200 text-emerald-800',
        };

        $labelKeyakinan = collect(
            \App\Support\SistemPakar::OPSI_KEYAKINAN
        )->pluck('label', 'nilai')->mapWithKeys(
            fn ($l, $n) => [(string) (float) $n => $l]
        );
    @endphp

    <div
        x-data="{ buka: false }"
        class="inline-flex flex-wrap items-center gap-2"
    >

        {{-- LABEL HASIL SISTEM PAKAR --}}

        <span class="inline-flex items-center gap-1.5 px-2 py-1
            rounded-md border text-[11px] font-semibold {{ $warnaLabel }}">

            <x-icon
                name="stethoscope"
                class="w-3.5 h-3.5 shrink-0"
            />

            Hasil Cek Luka:
            {{ $s->label_hasil }}
            {{ $s->cf_persen }}%
            · {{ $s->urgensi }}

        </span>

        {{-- LABEL STATUS AI --}}

        @if ($s->ai_status === 'success')

            <span class="inline-flex items-center gap-1.5 px-2 py-1
                rounded-md border border-emerald-200 bg-emerald-50
                text-[11px] font-semibold text-emerald-800">

                GoPet AI:
                {{ $s->ai_detection_count ?? 0 }} area terdeteksi

            </span>

        @elseif ($s->foto)

            <span class="inline-flex items-center gap-1.5 px-2 py-1
                rounded-md border border-amber-200 bg-amber-50
                text-[11px] font-semibold text-amber-800">

                AI belum tersedia

            </span>

        @endif

        {{-- TOMBOL DETAIL --}}

        <button
            type="button"
            @click="buka = true"
            class="inline-flex items-center gap-1 text-[11px]
                font-semibold text-[#14533C] hover:underline cursor-pointer"
        >

            <x-icon
                name="{{ $s->foto ? 'image' : 'file-text' }}"
                class="w-3.5 h-3.5"
            />

            Lihat Hasil Skrining

        </button>

        {{-- MODAL DETAIL --}}

        <template x-teleport="body">

            <div
                x-show="buka"
                x-cloak
                x-transition.opacity.duration.150ms
                @keydown.escape.window="buka = false"
                class="fixed inset-0 z-[60] flex items-center justify-center
                    bg-slate-950/50 p-4"
                role="dialog"
                aria-modal="true"
                aria-label="Detail hasil skrining luka"
            >

                <div
                    @click.outside="buka = false"
                    class="bg-white border border-slate-200 rounded-2xl
                        w-full max-w-2xl max-h-[92vh] overflow-y-auto
                        text-xs shadow-xl"
                >

                    {{-- HEADER MODAL --}}

                    <div class="px-6 py-4 border-b border-slate-200
                        flex items-center justify-between gap-4
                        sticky top-0 z-10 bg-white">

                        <div>

                            <p class="text-[10px] font-semibold uppercase
                                tracking-wider text-[#14533C] mb-1">

                                GoPet · Hasil Skrining

                            </p>

                            <h3 class="text-sm font-bold text-slate-900">

                                {{ $s->nama_hewan }}
                                ({{ $s->jenis_hewan }})

                            </h3>

                            <p class="text-[11px] text-slate-500 mt-0.5">

                                {{ $p->kode_booking }}
                                · dikirim pemilik
                                {{ $s->created_at?->translatedFormat('d M Y, H:i') }}

                            </p>

                        </div>

                        <button
                            type="button"
                            @click="buka = false"
                            class="p-1.5 text-slate-500 hover:text-slate-900
                                cursor-pointer shrink-0"
                            aria-label="Tutup"
                        >

                            <x-icon name="x" class="w-4 h-4" />

                        </button>

                    </div>

                    {{-- KONTEN MODAL --}}

                    <div class="p-4 sm:p-6 space-y-5">

                        {{-- ================================= --}}
                        {{-- BAGIAN 1: ANALISIS VISUAL AI       --}}
                        {{-- ================================= --}}

                        <section class="space-y-3">

                            <div class="flex items-center gap-2">

                                <span class="flex items-center justify-center
                                    w-6 h-6 rounded-lg bg-[#14533C]
                                    text-white text-[11px] font-bold">

                                    01

                                </span>

                                <h4 class="text-sm font-bold text-slate-900">

                                    Analisis Visual AI

                                </h4>

                            </div>

                            {{-- Komponen AI yang digunakan bersama --}}

                            @include('partials.hasil-ai-luka', [
                                'skrining' => $s
                            ])

                            @if ($s->foto)

                                <a
                                    href="{{ route('skrining.foto', $s) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5
                                        text-[11px] font-semibold
                                        text-[#14533C] hover:underline"
                                >

                                    <x-icon
                                        name="image"
                                        class="w-3.5 h-3.5"
                                    />

                                    Buka foto asli ukuran penuh

                                </a>

                            @else

                                <p class="p-3 rounded-lg bg-slate-50
                                    border border-slate-200 text-slate-500">

                                    Pemilik tidak melampirkan foto luka.

                                </p>

                            @endif

                        </section>

                        {{-- ================================= --}}
                        {{-- BAGIAN 2: SISTEM PAKAR CF          --}}
                        {{-- ================================= --}}

                        <section class="space-y-3">

                            <div class="flex items-center gap-2">

                                <span class="flex items-center justify-center
                                    w-6 h-6 rounded-lg bg-[#14533C]
                                    text-white text-[11px] font-bold">

                                    02

                                </span>

                                <h4 class="text-sm font-bold text-slate-900">

                                    Analisis Sistem Pakar

                                </h4>

                            </div>

                            <div class="rounded-2xl border border-slate-200
                                bg-white p-4 space-y-4">

                                <div class="flex items-start
                                    justify-between gap-4">

                                    <div>

                                        <p class="text-[11px] text-slate-500">

                                            Prediksi sistem pakar

                                        </p>

                                        <p class="text-base font-bold
                                            text-slate-900 mt-1">

                                            {{ $s->label_hasil }}

                                        </p>

                                        <p class="font-mono text-[11px]
                                            text-slate-500">

                                            {{
                                                \App\Support\SistemPakar::KATEGORI[
                                                    $s->hasil_kategori
                                                ]['nama_medis'] ?? ''
                                            }}

                                        </p>

                                    </div>

                                    <div class="text-right shrink-0">

                                        <p class="text-[11px] text-slate-500">

                                            Keyakinan (CF)

                                        </p>

                                        <p class="text-2xl font-bold font-mono
                                            tabular-nums text-[#14533C]">

                                            {{ $s->cf_persen }}%

                                        </p>

                                    </div>

                                </div>

                                {{-- PROGRESS BAR CF --}}

                                <div class="h-2 w-full rounded-full
                                    bg-slate-100 overflow-hidden">

                                    <div
                                        class="h-full rounded-full bg-[#14533C]"
                                        style="width: {{ max(0, min(100, (float) $s->cf_persen)) }}%"
                                    ></div>

                                </div>

                                <p class="text-[11px] leading-relaxed
                                    text-slate-500">

                                    Nilai Certainty Factor dihitung berdasarkan
                                    pola visual dan gejala yang dilaporkan
                                    pemilik, bukan confidence model YOLO.

                                </p>

                                {{-- URGENSI --}}

                                <p class="px-3 py-2 rounded-lg border
                                    font-semibold {{ $warnaLabel }}">

                                    Tingkat urgensi: {{ $s->urgensi }}

                                </p>

                            </div>

                        </section>

                        {{-- ================================= --}}
                        {{-- BAGIAN 3: POLA VISUAL DAN GEJALA   --}}
                        {{-- ================================= --}}

                        <section class="space-y-3">

                            <div class="flex items-center gap-2">

                                <span class="flex items-center justify-center
                                    w-6 h-6 rounded-lg bg-[#14533C]
                                    text-white text-[11px] font-bold">

                                    03

                                </span>

                                <h4 class="text-sm font-bold text-slate-900">

                                    Informasi dari Pemilik

                                </h4>

                            </div>

                            <div class="rounded-2xl border border-slate-200
                                bg-white p-4 space-y-4">

                                {{-- POLA VISUAL --}}

                                <div class="space-y-1.5">

                                    <p class="font-bold text-slate-900">

                                        Pola visual dipilih pemilik

                                    </p>

                                    <p class="text-slate-700">

                                        {{
                                            \App\Support\SistemPakar::KATEGORI[
                                                $s->pola_visual
                                            ]['label'] ?? $s->pola_visual
                                        }}

                                    </p>

                                </div>

                                <div class="border-t border-slate-100"></div>

                                {{-- GEJALA --}}

                                <div class="space-y-2">

                                    <p class="font-bold text-slate-900">

                                        Gejala yang dilaporkan

                                    </p>

                                    @forelse ($s->jawaban ?? [] as $kode => $nilai)

                                        <div class="flex items-start
                                            justify-between gap-3
                                            rounded-lg bg-slate-50
                                            border border-slate-100 p-3">

                                            <span class="text-slate-700
                                                leading-relaxed">

                                                <span class="font-mono
                                                    font-semibold
                                                    text-[#14533C] mr-1">

                                                    {{ $kode }}

                                                </span>

                                                {{
                                                    \App\Support\SistemPakar::GEJALA[
                                                        $kode
                                                    ]['pertanyaan'] ?? ''
                                                }}

                                            </span>

                                            <span class="shrink-0 font-semibold
                                                text-slate-900">

                                                {{
                                                    $labelKeyakinan[
                                                        (string) (float) $nilai
                                                    ] ?? $nilai
                                                }}

                                            </span>

                                        </div>

                                    @empty

                                        <p class="text-slate-500">

                                            Tidak ada gejala tambahan
                                            (hanya pola visual).

                                        </p>

                                    @endforelse

                                </div>

                            </div>

                        </section>

                        {{-- ================================= --}}
                        {{-- BAGIAN 4: KEMUNGKINAN LAIN         --}}
                        {{-- ================================= --}}

                        <section class="space-y-3">

                            <div class="flex items-center gap-2">

                                <span class="flex items-center justify-center
                                    w-6 h-6 rounded-lg bg-[#14533C]
                                    text-white text-[11px] font-bold">

                                    04

                                </span>

                                <h4 class="text-sm font-bold text-slate-900">

                                    Kemungkinan Lain

                                </h4>

                            </div>

                            <div class="rounded-2xl border border-slate-200
                                bg-white p-4 space-y-3">

                                @forelse ($s->ranking ?? [] as $i => $r)

                                    <div class="space-y-2">

                                        <div class="flex items-center
                                            justify-between gap-3">

                                            <span class="text-slate-700">

                                                <span class="font-mono
                                                    text-slate-400 mr-1">

                                                    {{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}

                                                </span>

                                                {{ $r['label'] ?? '-' }}

                                            </span>

                                            <span class="font-mono font-semibold
                                                tabular-nums text-slate-900">

                                                {{ $r['persen'] ?? 0 }}%

                                            </span>

                                        </div>

                                        <div class="h-1.5 rounded-full
                                            bg-slate-100 overflow-hidden">

                                            <div
                                                class="h-full rounded-full
                                                    bg-emerald-600"
                                                style="width: {{ max(0, min(100, (float) ($r['persen'] ?? 0))) }}%"
                                            ></div>

                                        </div>

                                    </div>

                                @empty

                                    <p class="text-slate-500">

                                        Tidak ada data kemungkinan lain.

                                    </p>

                                @endforelse

                            </div>

                        </section>

                        {{-- ================================= --}}
                        {{-- DISCLAIMER MEDIS                  --}}
                        {{-- ================================= --}}

                        <div class="text-[11px] leading-relaxed text-amber-900
                            bg-amber-50 border border-amber-200
                            rounded-xl px-4 py-3 space-y-2">

                            <p class="font-bold">

                                Catatan untuk Dokter Hewan

                            </p>

                            <p>

                                Hasil deteksi AI dan sistem pakar merupakan
                                informasi skrining awal, bukan diagnosis medis.

                            </p>

                            <p>

                                Confidence YOLO tidak menunjukkan tingkat
                                keparahan luka. Tidak adanya deteksi juga
                                tidak memastikan hewan bebas dari luka.

                            </p>

                            <p>

                                Lakukan validasi melalui pemeriksaan langsung
                                sebelum menentukan diagnosis dan tindakan medis.

                            </p>

                        </div>

                    </div>

                    {{-- FOOTER MODAL --}}

                    <div class="px-6 py-4 border-t border-slate-200
                        bg-white flex justify-end">

                        <button
                            type="button"
                            @click="buka = false"
                            class="px-5 py-2.5 rounded-xl bg-[#14533C]
                                text-white text-xs font-semibold
                                hover:bg-emerald-800 transition cursor-pointer"
                        >

                            Tutup Detail

                        </button>

                    </div>

                </div>

            </div>

        </template>

    </div>

@endif
