{{--
    Grafik donat gaya shadcn/ui (SVG murni).
    Pemakaian: <x-grafik-donat :segmen="[['label' => 'Dokter Hewan', 'nilai' => 755000, 'warna' => '#14533C'], ...]" />
    Lingkaran digambar pelan oleh anime.js (lihat resources/js/app.js → grafikDonat).
--}}
@props(['segmen' => [], 'judulTengah' => 'Total'])
@php
    $segmen = array_values(array_filter($segmen, fn ($s) => $s['nilai'] > 0));
    $total = array_sum(array_column($segmen, 'nilai'));
    $r = 58; $keliling = 2 * M_PI * $r; $celah = count($segmen) > 1 ? 3 : 0;
    $mulai = 0;
@endphp
<div x-data="{ tip: null, mx: 0, my: 0 }" class="flex flex-col items-center gap-4" data-grafik-donat>
    <div class="relative w-[190px] h-[190px]" @mousemove="const r = $el.getBoundingClientRect(); mx = $event.clientX - r.left; my = $event.clientY - r.top">
        <svg viewBox="0 0 160 160" class="w-full h-full -rotate-90" role="img" aria-label="Grafik donat">
            <circle cx="80" cy="80" r="{{ $r }}" fill="none" stroke="#F1F5F9" stroke-width="26" />
            @foreach ($segmen as $i => $s)
                @php
                    $panjang = $total > 0 ? $s['nilai'] / $total * $keliling : 0;
                    $tampil = max(0, $panjang - $celah);
                @endphp
                <circle data-donat-segmen data-panjang="{{ round($tampil, 3) }}" data-keliling="{{ round($keliling, 3) }}"
                        cx="80" cy="80" r="{{ $r }}" fill="none" stroke="{{ $s['warna'] }}" stroke-width="26"
                        stroke-dasharray="{{ round($tampil, 3) }} {{ round($keliling, 3) }}" stroke-dashoffset="{{ round(-$mulai, 3) }}"
                        class="cursor-pointer transition-[opacity,stroke-width] duration-150" :class="tip && tip.i !== {{ $i }} ? 'opacity-50' : ''"
                        :stroke-width="tip && tip.i === {{ $i }} ? 30 : 26"
                        @mouseenter="tip = { i: {{ $i }}, label: @js($s['label']), warna: @js($s['warna']), nilai: {{ $s['nilai'] }}, persen: {{ $total ? round($s['nilai'] / $total * 100) : 0 }} }"
                        @mouseleave="tip = null" />
                @php $mulai += $panjang; @endphp
            @endforeach
        </svg>
        {{-- Tooltip mengikuti kursor --}}
        <div x-show="tip" x-cloak x-transition.opacity.duration.100ms :style="`left: ${mx + 14}px; top: ${my + 14}px`"
             class="pointer-events-none absolute z-10 whitespace-nowrap rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs shadow-xl">
            <div class="flex items-center gap-3">
                <span class="flex items-center gap-1.5 text-slate-500"><span class="h-2.5 w-2.5 rounded-[2px]" :style="`background: ${tip?.warna}`"></span><span x-text="tip?.label"></span></span>
                <span class="font-mono font-semibold text-slate-900 tabular-nums" x-text="tip ? rupiah(tip.nilai) : ''"></span>
            </div>
        </div>

        <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none text-center">
            <template x-if="!tip">
                <div>
                    <p class="text-[11px] text-slate-500">{{ $judulTengah }}</p>
                    <p class="font-mono text-sm font-bold text-slate-900 tabular-nums">@rupiah($total)</p>
                </div>
            </template>
            <template x-if="tip">
                <div>
                    <p class="text-[11px] text-slate-500" x-text="tip.label"></p>
                    <p class="font-mono text-sm font-bold text-slate-900 tabular-nums" x-text="rupiah(tip.nilai)"></p>
                    <p class="text-[11px] font-semibold text-slate-600" x-text="tip.persen + '%'"></p>
                </div>
            </template>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-center gap-x-5 gap-y-1.5 text-xs">
        @foreach ($segmen as $s)
            <span class="flex items-center gap-1.5 text-slate-600">
                <span class="h-2.5 w-2.5 rounded-[2px]" style="background: {{ $s['warna'] }}"></span>
                {{ $s['label'] }} · {{ $total ? round($s['nilai'] / $total * 100) : 0 }}%
            </span>
        @endforeach
    </div>
</div>
