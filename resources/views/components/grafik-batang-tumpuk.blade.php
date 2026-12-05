{{--
    Grafik batang bertumpuk gaya shadcn/ui (SVG murni).
    Pemakaian:
    <x-grafik-batang-tumpuk :data="[
        ['label' => '#0841', 'ket' => 'Mochi', 'bagian' => [
            ['nama' => 'Hak Bersih', 'nilai' => 181250, 'warna' => '#14533C'],
            ['nama' => 'Pajak', 'nilai' => 8750, 'warna' => '#D97706'],
        ]],
    ]" />
--}}
@props(['data' => [], 'lebar' => 1000, 'tinggi' => 250])
@php
    $data = array_values($data);
    $totalPer = array_map(fn ($d) => array_sum(array_column($d['bagian'], 'nilai')), $data);
    $maks = max(1, ...($totalPer ?: [1]));
    $langkah = $maks <= 100000 ? 25000 : ($maks <= 400000 ? 50000 : 100000);
    $atas = (int) ceil($maks / $langkah) * $langkah;
    $jumlahGaris = (int) ($atas / $langkah);

    $W = $lebar; $H = $tinggi; $kiri = 48; $kanan = 8; $atasPad = 10; $bawah = 30;
    $lebarArea = $W - $kiri - $kanan;
    $tinggiArea = $H - $atasPad - $bawah;
    $slot = $lebarArea / max(1, count($data));
    $lebarBatang = min(64, $slot * 0.6);
    $skala = fn ($nilai) => $nilai / $atas * $tinggiArea;
    $dasarGrafik = $atasPad + $tinggiArea;
    $legenda = $data[0]['bagian'] ?? [];
@endphp
<div x-data="{ tip: null, mx: 0, my: 0 }" @mousemove="const r = $el.getBoundingClientRect(); mx = $event.clientX - r.left; my = $event.clientY - r.top"
     class="relative w-full" data-grafik-batang>
    <svg viewBox="0 0 {{ $W }} {{ $H }}" class="w-full h-auto overflow-visible" role="img" aria-label="Grafik batang bertumpuk">
        @for ($i = 0; $i <= $jumlahGaris; $i++)
            @php $y = $dasarGrafik - $skala($i * $langkah); @endphp
            <line x1="{{ $kiri }}" x2="{{ $W - $kanan }}" y1="{{ $y }}" y2="{{ $y }}" stroke="#E2E8F0" stroke-dasharray="3 3" />
            <text x="{{ $kiri - 8 }}" y="{{ $y + 4 }}" text-anchor="end" class="fill-slate-500" style="font-size: 11px">{{ round($i * $langkah / 1000) }}rb</text>
        @endfor

        @foreach ($data as $i => $d)
            <rect x="{{ round($kiri + $i * $slot + 2, 2) }}" y="{{ $atasPad }}" width="{{ round($slot - 4, 2) }}" height="{{ $tinggiArea }}" rx="4"
                  class="transition-colors duration-150" :class="tip && tip.i === {{ $i }} ? 'fill-slate-100' : 'fill-transparent'" />
        @endforeach

        @foreach ($data as $i => $d)
            @php
                $x = $kiri + $i * $slot + ($slot - $lebarBatang) / 2;
                $dasar = $dasarGrafik;
                $jumlahBagian = count($d['bagian']);
            @endphp
            @foreach ($d['bagian'] as $j => $b)
                @php
                    $h = $skala($b['nilai']);
                    $y = $dasar - $h;
                    // Sudut bulat hanya di bagian paling atas
                    $rx = $j === $jumlahBagian - 1 ? 4 : 0;
                @endphp
                <rect data-batang data-y="{{ round($y, 2) }}" data-h="{{ round($h, 2) }}" data-dasar="{{ round($dasar, 2) }}"
                      x="{{ round($x, 2) }}" y="{{ round($y, 2) }}" width="{{ round($lebarBatang, 2) }}" height="{{ round($h, 2) }}" rx="{{ $rx }}"
                      fill="{{ $b['warna'] }}" class="pointer-events-none" />
                @php $dasar = $y; @endphp
            @endforeach
            <text x="{{ round($x + $lebarBatang / 2, 2) }}" y="{{ $H - 8 }}" text-anchor="middle" class="fill-slate-600 font-mono" style="font-size: 11px">{{ $d['label'] }}</text>
        @endforeach

        @foreach ($data as $i => $d)
            <rect x="{{ round($kiri + $i * $slot, 2) }}" y="{{ $atasPad }}" width="{{ round($slot, 2) }}" height="{{ $tinggiArea + $bawah }}" fill="transparent"
                  @mouseenter="tip = { i: {{ $i }}, label: @js($d['label']), ket: @js($d['ket'] ?? ''), bagian: @js($d['bagian']) }"
                  @mouseleave="tip = null" />
        @endforeach
    </svg>

    {{-- Legenda --}}
    <div class="mt-2 flex flex-wrap items-center justify-center gap-x-5 gap-y-1 text-xs text-slate-600">
        @foreach ($legenda as $b)
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-[2px]" style="background: {{ $b['warna'] }}"></span>{{ $b['nama'] }}</span>
        @endforeach
    </div>

    {{-- Tooltip --}}
    <div x-show="tip" x-cloak x-transition.opacity.duration.100ms
         :style="`left: ${Math.min(mx + 14, $el.parentElement.clientWidth - 220)}px; top: ${Math.max(0, my + 14)}px`"
         class="pointer-events-none absolute z-10 min-w-[12rem] rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs shadow-xl">
        <p class="font-semibold text-slate-900"><span class="font-mono" x-text="tip?.label"></span> <span class="font-normal text-slate-500" x-text="tip?.ket"></span></p>
        <template x-for="b in (tip?.bagian ?? [])" :key="b.nama">
            <div class="mt-1 flex items-center justify-between gap-4">
                <span class="flex items-center gap-1.5 text-slate-500"><span class="h-2.5 w-2.5 rounded-[2px]" :style="`background: ${b.warna}`"></span><span x-text="b.nama"></span></span>
                <span class="font-mono font-semibold text-slate-900 tabular-nums" x-text="rupiah(b.nilai)"></span>
            </div>
        </template>
    </div>
</div>
