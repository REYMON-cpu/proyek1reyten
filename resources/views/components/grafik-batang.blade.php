{{--
    Grafik batang gaya shadcn/ui (SVG murni, tanpa React).
    Pemakaian: <x-grafik-batang :data="[['label' => 'Mochi (841)', 'nilai' => 192500, 'ket' => 'GP-2026-0841'], ...]" />
    Batang dianimasikan anime.js saat terlihat di layar (lihat resources/js/app.js → grafikBatang).
--}}
@props(['data' => [], 'warna' => '#14533C', 'lebar' => 640, 'tinggi' => 220, 'nama' => 'Total Bayar'])
@php
    $data = array_values($data);
    $maks = max(1, ...array_map(fn ($d) => $d['nilai'], $data ?: [['nilai' => 1]]));
    // Skala sumbu Y dibulatkan ke angka "cantik" (1, 2, 2.5, 5 × 10^n) dengan ±4 garis bantu
    $kasar = $maks / 4;
    $pangkat = 10 ** floor(log10(max(1, $kasar)));
    $langkah = 10 * $pangkat;
    foreach ([1, 2, 2.5, 5] as $k) {
        if ($k * $pangkat >= $kasar) { $langkah = $k * $pangkat; break; }
    }
    $atas = $langkah * ceil($maks / $langkah);
    $jumlahGaris = (int) round($atas / $langkah);
    $formatSumbu = fn ($v) => $v >= 1000000 ? rtrim(rtrim(number_format($v / 1000000, 1, ',', ''), '0'), ',').'jt' : round($v / 1000).'rb';

    $W = $lebar; $H = $tinggi; $kiri = 48; $kanan = 8; $atasPad = 10; $bawah = 30;
    $lebarArea = $W - $kiri - $kanan;
    $tinggiArea = $H - $atasPad - $bawah;
    $slot = $lebarArea / max(1, count($data));
    $lebarBatang = min(96, $slot * 0.8);
    $yDari = fn ($nilai) => $atasPad + $tinggiArea - ($nilai / $atas * $tinggiArea);
@endphp
<div x-data="{ tip: null, mx: 0, my: 0 }" @mousemove="const r = $el.getBoundingClientRect(); mx = $event.clientX - r.left; my = $event.clientY - r.top"
     class="relative w-full" data-grafik-batang>
    <svg viewBox="0 0 {{ $W }} {{ $H }}" class="w-full h-auto overflow-visible" role="img" aria-label="Grafik batang">
        {{-- Garis bantu horizontal + label sumbu Y --}}
        @for ($i = 0; $i <= $jumlahGaris; $i++)
            @php $y = $yDari($i * $langkah); @endphp
            <line x1="{{ $kiri }}" x2="{{ $W - $kanan }}" y1="{{ $y }}" y2="{{ $y }}" stroke="#E2E8F0" stroke-dasharray="3 3" />
            <text x="{{ $kiri - 8 }}" y="{{ $y + 4 }}" text-anchor="end" class="fill-slate-500" style="font-size: 11px">{{ $formatSumbu($i * $langkah) }}</text>
        @endfor

        {{-- Pita abu-abu di belakang batang yang sedang disorot (seperti cursor shadcn/Recharts) --}}
        @foreach ($data as $i => $d)
            <rect x="{{ round($kiri + $i * $slot + 2, 2) }}" y="{{ $atasPad }}" width="{{ round($slot - 4, 2) }}" height="{{ $tinggiArea }}" rx="4"
                  class="transition-colors duration-150" :class="tip && tip.i === {{ $i }} ? 'fill-slate-100' : 'fill-transparent'" />
        @endforeach

        @foreach ($data as $i => $d)
            @php
                $x = $kiri + $i * $slot + ($slot - $lebarBatang) / 2;
                $y = $yDari($d['nilai']);
                $h = max(2, $atasPad + $tinggiArea - $y);
            @endphp
            <rect data-batang data-y="{{ round($y, 2) }}" data-h="{{ round($h, 2) }}" data-dasar="{{ $atasPad + $tinggiArea }}"
                  x="{{ round($x, 2) }}" y="{{ round($y, 2) }}" width="{{ round($lebarBatang, 2) }}" height="{{ round($h, 2) }}" rx="6"
                  fill="{{ $d['warna'] ?? $warna }}" class="pointer-events-none" />
            <text x="{{ round($x + $lebarBatang / 2, 2) }}" y="{{ $H - 8 }}" text-anchor="middle" class="fill-slate-600" style="font-size: 11px">{{ $d['label'] }}</text>
        @endforeach

        {{-- Area sentuh selebar slot, paling atas supaya hover selalu terdeteksi --}}
        @foreach ($data as $i => $d)
            <rect x="{{ round($kiri + $i * $slot, 2) }}" y="{{ $atasPad }}" width="{{ round($slot, 2) }}" height="{{ $tinggiArea + $bawah }}" fill="transparent"
                  @mouseenter="tip = { i: {{ $i }}, label: @js($d['label']), nilai: {{ $d['nilai'] }}, ket: @js($d['ket'] ?? '') }"
                  @mouseleave="tip = null" />
        @endforeach
    </svg>

    {{-- Tooltip ala shadcn --}}
    <div x-show="tip" x-cloak x-transition.opacity.duration.100ms
         :style="`left: ${Math.min(mx + 14, $el.parentElement.clientWidth - 190)}px; top: ${Math.max(0, my + 14)}px`"
         class="pointer-events-none absolute z-10 min-w-[8rem] rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs shadow-xl transition-[left,top] duration-75 ease-out">
        <p class="font-semibold text-slate-900" x-text="tip?.label"></p>
        <div class="mt-1 flex items-center justify-between gap-3">
            <span class="flex items-center gap-1.5 text-slate-500"><span class="h-2.5 w-2.5 rounded-[2px]" style="background: {{ $warna }}"></span>{{ $nama }}</span>
            <span class="font-mono font-semibold text-slate-900 tabular-nums" x-text="tip ? rupiah(tip.nilai) : ''"></span>
        </div>
        <p x-show="tip?.ket" class="mt-0.5 font-mono text-[10px] text-slate-400" x-text="tip?.ket"></p>
    </div>
</div>
