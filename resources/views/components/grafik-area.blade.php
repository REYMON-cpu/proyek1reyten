{{--
    Grafik area bertumpuk-garis gaya shadcn/ui (pengganti Recharts AreaChart), SVG murni.
    Pemakaian:
    <x-grafik-area
        :data="[['label' => 'Jun', 'ket' => 'Juni 2026', 'escrow' => 420000, 'pajak' => 19000], ...]"
        :seri="[['kunci' => 'escrow', 'nama' => 'Dana Masuk Admin', 'warna' => '#14533C', 'isi' => true], ...]" />
    Garis tergambar pelan & area memudar masuk lewat anime.js (lihat resources/js/app.js).
    Arahkan kursor → garis bantu vertikal, titik di tiap garis, dan tooltip berisi semua nilai (seperti shadcn ChartTooltip).
--}}
@props(['data' => [], 'seri' => [], 'lebar' => 560, 'tinggi' => 260])
@php
    $data = array_values($data);
    $n = count($data);
    $semuaNilai = [1];
    foreach ($data as $d) {
        foreach ($seri as $s) {
            $semuaNilai[] = $d[$s['kunci']] ?? 0;
        }
    }
    $maks = max($semuaNilai);

    // Sumbu Y dibulatkan ke angka "cantik" (1, 2, 2.5, 5 × 10^n) dengan ±4 garis bantu
    $kasar = $maks / 4;
    $pangkat = 10 ** floor(log10(max(1, $kasar)));
    $langkah = 10 * $pangkat;
    foreach ([1, 2, 2.5, 5] as $k) {
        if ($k * $pangkat >= $kasar) { $langkah = $k * $pangkat; break; }
    }
    $atasY = $langkah * ceil($maks / $langkah);
    $jumlahGaris = (int) round($atasY / $langkah);
    $formatSumbu = fn ($v) => $v >= 1000000 ? rtrim(rtrim(number_format($v / 1000000, 1, ',', ''), '0'), ',').'jt' : round($v / 1000).'rb';

    $W = $lebar; $H = $tinggi; $kiri = 56; $kanan = 12; $atasPad = 10; $bawah = 28;
    $lebarArea = $W - $kiri - $kanan;
    $tinggiArea = $H - $atasPad - $bawah;
    $dasar = $atasPad + $tinggiArea;
    $xDari = fn ($i) => $kiri + ($n <= 1 ? $lebarArea / 2 : $i * $lebarArea / ($n - 1));
    $yDari = fn ($v) => $atasPad + $tinggiArea - ($v / $atasY * $tinggiArea);

    // Kurva "monotone" (Fritsch–Carlson) seperti type="monotone" di Recharts: halus tapi tidak melewati titik data
    $kurva = function (array $titik): string {
        $n = count($titik);
        if ($n === 0) return '';
        if ($n === 1) return 'M'.$titik[0][0].','.$titik[0][1];
        $dx = []; $kemiringan = [];
        for ($i = 0; $i < $n - 1; $i++) {
            $dx[$i] = $titik[$i + 1][0] - $titik[$i][0];
            $kemiringan[$i] = ($titik[$i + 1][1] - $titik[$i][1]) / $dx[$i];
        }
        $m = [$kemiringan[0]];
        for ($i = 1; $i < $n - 1; $i++) {
            $m[$i] = $kemiringan[$i - 1] * $kemiringan[$i] <= 0 ? 0 : ($kemiringan[$i - 1] + $kemiringan[$i]) / 2;
        }
        $m[$n - 1] = $kemiringan[$n - 2];
        for ($i = 0; $i < $n - 1; $i++) {
            if ($kemiringan[$i] == 0) { $m[$i] = $m[$i + 1] = 0; continue; }
            $a = $m[$i] / $kemiringan[$i]; $b = $m[$i + 1] / $kemiringan[$i];
            $h = $a * $a + $b * $b;
            if ($h > 9) { $t = 3 / sqrt($h); $m[$i] = $t * $a * $kemiringan[$i]; $m[$i + 1] = $t * $b * $kemiringan[$i]; }
        }
        $d = 'M'.round($titik[0][0], 2).','.round($titik[0][1], 2);
        for ($i = 0; $i < $n - 1; $i++) {
            $c1x = $titik[$i][0] + $dx[$i] / 3; $c1y = $titik[$i][1] + $m[$i] * $dx[$i] / 3;
            $c2x = $titik[$i + 1][0] - $dx[$i] / 3; $c2y = $titik[$i + 1][1] - $m[$i + 1] * $dx[$i] / 3;
            $d .= ' C'.round($c1x, 2).','.round($c1y, 2).' '.round($c2x, 2).','.round($c2y, 2).' '.round($titik[$i + 1][0], 2).','.round($titik[$i + 1][1], 2);
        }
        return $d;
    };

    $idUnik = 'ga'.substr(md5(json_encode($data).json_encode($seri)), 0, 6);
    $titikTooltip = array_map(fn ($d, $i) => [
        'x' => round($xDari($i), 2),
        'label' => $d['ket'] ?? $d['label'],
        'nilai' => array_map(fn ($s) => ['nama' => $s['nama'], 'warna' => $s['warna'], 'v' => (int) ($d[$s['kunci']] ?? 0), 'y' => round($yDari($d[$s['kunci']] ?? 0), 2)], $seri),
    ], $data, array_keys($data));
@endphp
<div x-data="{ i: null, titik: @js($titikTooltip), mx: 0, my: 0 }"
     @mousemove="
        const r = $refs.svg.getBoundingClientRect();
        mx = $event.clientX - $el.getBoundingClientRect().left; my = $event.clientY - $el.getBoundingClientRect().top;
        const x = ($event.clientX - r.left) / r.width * {{ $W }};
        if (x < {{ $kiri - 20 }} || x > {{ $W - $kanan + 20 }}) { i = null; return; }
        let dekat = 0; titik.forEach((t, k) => { if (Math.abs(t.x - x) < Math.abs(titik[dekat].x - x)) dekat = k; }); i = dekat;"
     @mouseleave="i = null" class="relative w-full select-none" data-grafik-area>
    <svg x-ref="svg" viewBox="0 0 {{ $W }} {{ $H }}" class="w-full h-auto overflow-visible" role="img" aria-label="Grafik area">
        <defs>
            @foreach ($seri as $k => $s)
                <linearGradient id="{{ $idUnik }}-{{ $k }}" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="5%" stop-color="{{ $s['warna'] }}" stop-opacity="0.28" />
                    <stop offset="95%" stop-color="{{ $s['warna'] }}" stop-opacity="0.02" />
                </linearGradient>
            @endforeach
        </defs>

        {{-- Garis bantu & label sumbu Y --}}
        @for ($g = 0; $g <= $jumlahGaris; $g++)
            @php $y = round($yDari($g * $langkah), 2); @endphp
            <line x1="{{ $kiri }}" x2="{{ $W - $kanan }}" y1="{{ $y }}" y2="{{ $y }}" stroke="#E2E8F0" stroke-dasharray="3 3" />
            <text x="{{ $kiri - 8 }}" y="{{ $y + 4 }}" text-anchor="end" class="fill-slate-500" style="font-size: 11px">{{ $formatSumbu($g * $langkah) }}</text>
        @endfor

        {{-- Label sumbu X --}}
        @foreach ($data as $i => $d)
            <text x="{{ round($xDari($i), 2) }}" y="{{ $H - 6 }}" text-anchor="middle" class="fill-slate-600" style="font-size: 11px">{{ $d['label'] }}</text>
        @endforeach

        {{-- Area (isi gradasi) lalu garis --}}
        @foreach ($seri as $k => $s)
            @php
                $titik = array_map(fn ($d, $i) => [$xDari($i), $yDari($d[$s['kunci']] ?? 0)], $data, array_keys($data));
                $garis = $kurva($titik);
            @endphp
            @if ($s['isi'] ?? true)
                <path data-isi d="{{ $garis }} L{{ round($xDari($n - 1), 2) }},{{ $dasar }} L{{ round($xDari(0), 2) }},{{ $dasar }} Z" fill="url(#{{ $idUnik }}-{{ $k }})" />
            @endif
            <path data-garis pathLength="1" d="{{ $garis }}" fill="none" stroke="{{ $s['warna'] }}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
        @endforeach

        {{-- Garis bantu vertikal + titik aktif saat disorot --}}
        {{-- (Tidak pakai <template> karena tidak didukung di dalam SVG) --}}
        <g x-show="i !== null" class="pointer-events-none" style="display: none">
            <line :x1="i !== null ? titik[i].x : 0" :x2="i !== null ? titik[i].x : 0" y1="{{ $atasPad }}" y2="{{ $dasar }}" stroke="#94A3B8" stroke-width="1" />
            @foreach ($seri as $k => $s)
                <circle :cx="i !== null ? titik[i].x : 0" :cy="i !== null ? titik[i].nilai[{{ $k }}].y : 0" r="4" fill="{{ $s['warna'] }}" stroke="#fff" stroke-width="2" />
            @endforeach
        </g>
    </svg>

    {{-- Legenda (seperti ChartLegendContent) --}}
    <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 pt-3 text-xs text-slate-600">
        @foreach ($seri as $s)
            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-[2px]" style="background: {{ $s['warna'] }}"></span>{{ $s['nama'] }}</span>
        @endforeach
    </div>

    {{-- Tooltip ala shadcn --}}
    <div x-show="i !== null" x-cloak x-transition.opacity.duration.100ms
         :style="`left: ${Math.min(mx + 14, $el.parentElement.clientWidth - 250)}px; top: ${Math.max(0, my - 20)}px`"
         class="pointer-events-none absolute z-10 min-w-[15rem] rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs shadow-xl transition-[left,top] duration-75 ease-out">
        <p class="font-semibold text-slate-900" x-text="i !== null ? titik[i].label : ''"></p>
        <template x-for="v in (i !== null ? titik[i].nilai : [])">
            <div class="mt-1 flex items-center justify-between gap-4">
                <span class="flex items-center gap-1.5 text-slate-600 whitespace-nowrap"><span class="h-2.5 w-2.5 rounded-[2px]" :style="`background: ${v.warna}`"></span><span x-text="v.nama"></span></span>
                <span class="font-mono font-semibold text-slate-900 tabular-nums whitespace-nowrap" x-text="rupiah(v.v)"></span>
            </div>
        </template>
    </div>
</div>
