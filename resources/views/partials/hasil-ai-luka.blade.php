
@php
    $statusAi = $skrining->ai_status;
    $berhasil = $statusAi === 'success';
    $terdeteksi = $berhasil && $skrining->ai_wound_detected === true;
    $detections = $terdeteksi ? ($skrining->ai_detections ?? []) : [];

    $pesanAi = match ($statusAi) {
        'success' => $terdeteksi
            ? 'Model mendeteksi area yang diduga sebagai luka.'
            : 'Model tidak mendeteksi area luka pada foto.',
        'no_image' => 'Tidak ada foto yang dianalisis.',
        'model_not_ready' => 'Model AI belum tersedia.',
        'service_unavailable' => 'Layanan AI sedang tidak tersedia.',
        'invalid_image' => 'Foto tidak dapat dianalisis.',
        'disabled' => 'Fitur AI sedang dinonaktifkan.',
        null => 'Catatan belum memiliki hasil analisis AI.',
        default => 'Analisis AI belum berhasil dilakukan.',
    };
@endphp

<div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#14533C]">
                GoPet AI
            </p>
            <h3 class="text-base font-bold text-slate-900">
                Analisis Visual Luka
            </h3>
            <p class="text-xs text-slate-500 mt-1">
                YOLOv8n · Object Detection
            </p>
        </div>

        <span class="px-3 py-1.5 rounded-lg text-xs font-semibold
            {{ $berhasil
                ? 'bg-emerald-50 text-emerald-800'
                : 'bg-amber-50 text-amber-800' }}">
            {{ $berhasil ? 'Analisis selesai' : 'Belum dianalisis' }}
        </span>
    </div>

    @if ($skrining->foto)
        <div x-data="{ tampilKotak: true }"
             class="rounded-xl border border-slate-200 overflow-hidden">

            <div class="flex flex-wrap items-center justify-between gap-2 p-3 bg-slate-50">
                <span class="text-xs font-semibold text-slate-700">
                    Foto hasil skrining
                </span>

                @if ($terdeteksi)
                    <button type="button"
                            @click="tampilKotak = !tampilKotak"
                            :aria-pressed="tampilKotak"
                            class="text-xs font-semibold text-[#14533C]">
                        <span x-text="tampilKotak
                            ? 'Sembunyikan deteksi'
                            : 'Tampilkan deteksi'"></span>
                    </button>
                @endif
            </div>

            <div class="flex justify-center bg-slate-900 p-2">
                <div class="relative inline-block max-w-full"
                     style="line-height: 0;">

                    <img
                        src="{{ route('skrining.foto', $skrining) }}"
                        alt="Foto hasil skrining luka hewan"
                        class="block max-w-full w-auto h-auto"
                        style="max-height: 420px;"
                        loading="lazy"
                    >

                    @if ($terdeteksi)
                        <svg x-show="tampilKotak"
                             class="absolute inset-0 w-full h-full pointer-events-none"
                             viewBox="0 0 1000 1000"
                             preserveAspectRatio="none"
                             aria-label="Area deteksi model YOLO">

                            @foreach ($detections as $i => $deteksi)
                                @php
                                    $box = $deteksi['bbox_normalized'] ?? null;
                                @endphp

                                @if (is_array($box))
                                    @php
                                        $x1 = max(0, min(1, (float) ($box['x1'] ?? 0))) * 1000;
                                        $y1 = max(0, min(1, (float) ($box['y1'] ?? 0))) * 1000;
                                        $x2 = max(0, min(1, (float) ($box['x2'] ?? 0))) * 1000;
                                        $y2 = max(0, min(1, (float) ($box['y2'] ?? 0))) * 1000;
                                        $w = $x2 - $x1;
                                        $h = $y2 - $y1;
                                    @endphp

                                    @if ($w > 0 && $h > 0)
                                        <rect
                                            x="{{ $x1 }}"
                                            y="{{ $y1 }}"
                                            width="{{ $w }}"
                                            height="{{ $h }}"
                                            fill="#ef4444"
                                            fill-opacity="0.08"
                                            stroke="#ef4444"
                                            stroke-width="2.5"
                                            vector-effect="non-scaling-stroke"
                                        />
                                    @endif
                                @endif
                            @endforeach
                        </svg>
                    @endif
                </div>
            </div>

            @if ($terdeteksi)
                <div class="px-3 py-2 flex items-center gap-2 bg-slate-50">
                    <span class="inline-block w-3 h-3 border-2 border-red-500 rounded-sm"></span>
                    <span class="text-[11px] text-slate-600">
                        Area dugaan luka berdasarkan deteksi AI
                    </span>
                </div>
            @endif
        </div>
    @endif

    <div class="rounded-xl border p-3 text-xs leading-relaxed
        {{ $terdeteksi
            ? 'bg-amber-50 border-amber-200 text-amber-900'
            : 'bg-slate-50 border-slate-200 text-slate-700' }}">

        {{ $pesanAi }}

        @if ($berhasil && !$terdeteksi)
            <p class="mt-2 font-semibold">
                Tidak terdeteksi bukan berarti hewan bebas dari luka.
                Tetap perhatikan gejala dan konsultasikan dengan dokter.
            </p>
        @endif
    </div>

    @if ($berhasil)
        <div class="grid grid-cols-2 gap-3">
            <div class="rounded-xl border border-slate-200 p-4">
                <p class="text-[11px] text-slate-500">
                    Area terdeteksi
                </p>
                <p class="text-2xl font-bold text-slate-900 mt-1">
                    {{ $skrining->ai_detection_count ?? 0 }}
                </p>
            </div>

            <div class="rounded-xl border border-slate-200 p-4">
                <p class="text-[11px] text-slate-500">
                    Confidence tertinggi
                </p>
                <p class="text-2xl font-bold text-[#14533C] mt-1">
                    {{ $skrining->ai_confidence !== null
                        ? number_format((float) $skrining->ai_confidence * 100, 1).'%'
                        : '-' }}
                </p>
            </div>
        </div>

        @if ($terdeteksi)
            <div class="space-y-3">
                <p class="text-xs font-bold text-slate-900">
                    Detail area terdeteksi
                </p>

                @foreach ($detections as $i => $deteksi)
                    @php
                        $confidence = max(0, min(100,
                            (float) ($deteksi['confidence'] ?? 0) * 100
                        ));
                    @endphp

                    <div class="border border-slate-200 rounded-xl p-3 space-y-2">
                        <div class="flex justify-between items-center gap-3">
                            <span class="text-xs font-semibold text-slate-700">
                                Area {{ $i + 1 }} · Dugaan luka
                            </span>
                            <span class="text-xs font-mono font-bold text-[#14533C]">
                                {{ number_format($confidence, 1) }}%
                            </span>
                        </div>

                        <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full bg-[#14533C]"
                                 style="width: {{ $confidence }}%;">
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="border-t border-slate-100 pt-3 space-y-1 text-[11px] text-slate-500">
            <p>Model: {{ $skrining->ai_model_version ?? '-' }}</p>
            <p>
                Waktu analisis:
                {{ $skrining->ai_analyzed_at?->format('d/m/Y H:i') ?? '-' }}
            </p>
        </div>
    @endif

    <div class="rounded-xl bg-amber-50 border border-amber-200 p-3
                text-[11px] leading-relaxed text-amber-900">
        <strong>Batasan analisis:</strong>
        GoPet AI merupakan prototipe eksperimental.
        Confidence menunjukkan skor keyakinan model terhadap objek
        yang terdeteksi, bukan tingkat keparahan luka atau kepastian
        diagnosis. Hasil AI dan Certainty Factor harus dievaluasi
        secara terpisah oleh dokter hewan.
    </div>
</div>
