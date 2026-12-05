@php
    $menu = [
        ['route' => 'beranda', 'label' => 'Beranda', 'kunci' => false],
        ['route' => 'layanan', 'label' => 'Layanan', 'kunci' => false],
        ['route' => 'skrining', 'label' => 'Cek Luka', 'kunci' => true],
        ['route' => 'gps', 'label' => 'Lacak GPS', 'kunci' => true],
        ['route' => 'riwayat', 'label' => 'Riwayat', 'kunci' => true],
        ['route' => 'tentang', 'label' => 'Tentang', 'kunci' => false],
    ];
    $tamu = ! auth()->check();
@endphp

<header x-data="{ menuHp: false }" class="sticky top-0 z-40 bg-white/95 backdrop-blur-sm border-b border-slate-200/80 no-print">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-8">
        {{-- Logo --}}
        <a href="{{ route('beranda') }}" class="flex items-center gap-2.5 text-xl font-bold tracking-tight text-slate-900 whitespace-nowrap shrink-0 rounded-md">
            <x-brand-mark class="w-7 h-7 shrink-0" />
            <span class="font-display">GoPet</span>
        </a>

        {{-- Menu desktop --}}
        <nav aria-label="Navigasi Utama" class="hidden md:flex items-center gap-7 text-sm font-medium text-slate-600">
            @foreach ($menu as $item)
                @php $aktif = request()->routeIs($item['route']); @endphp
                <a href="{{ route($item['route']) }}"
                   class="relative py-1 inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 transition-colors {{ $aktif ? 'text-[#14533C] font-semibold' : 'hover:text-slate-900' }}">
                    @if ($item['kunci'] && $tamu)
                        <x-icon name="lock" class="w-3.5 h-3.5 text-slate-400" />
                    @endif
                    <span>{{ $item['label'] }}</span>
                    @if ($aktif)
                        <span aria-hidden="true" class="absolute inset-x-0 -bottom-[21px] h-0.5 bg-[#14533C]"></span>
                    @endif
                </a>
            @endforeach
        </nav>

        {{-- Tombol akun --}}
        <div class="flex items-center gap-3 shrink-0">
            <button type="button" @click="$dispatch('buka-auth')"
                    class="hidden sm:inline-flex items-center px-4 py-2 text-xs font-semibold text-white bg-[#14533C] rounded-lg hover:bg-[#0F3F2E] transition-colors whitespace-nowrap shrink-0 cursor-pointer">
                @auth
                    {{ auth()->user()->namaDepan() }} · Akun &amp; Peran
                @else
                    Masuk / Daftar
                @endauth
            </button>

            <button type="button" @click="menuHp = !menuHp" :aria-label="menuHp ? 'Tutup menu' : 'Buka menu'"
                    class="md:hidden inline-flex items-center justify-center w-10 h-10 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50 cursor-pointer">
                <span x-show="!menuHp"><x-icon name="menu" class="w-5 h-5" /></span>
                <span x-show="menuHp" x-cloak><x-icon name="x" class="w-5 h-5" /></span>
            </button>
        </div>
    </div>

    {{-- Menu HP --}}
    <div x-show="menuHp" x-cloak class="md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1">
        @foreach ($menu as $item)
            <a href="{{ route($item['route']) }}"
               class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium transition-colors flex items-center justify-between {{ request()->routeIs($item['route']) ? 'bg-[#14533C]/10 text-[#14533C] font-semibold' : 'text-slate-700 hover:bg-slate-50' }}">
                <span>{{ $item['label'] }}</span>
                @if ($item['kunci'] && $tamu)
                    <x-icon name="lock" class="w-3.5 h-3.5 text-slate-400" />
                @endif
            </a>
        @endforeach
        <div class="pt-2 border-t border-slate-100">
            <button type="button" @click="menuHp = false; $dispatch('buka-auth')"
                    class="w-full py-2.5 px-4 text-sm font-semibold text-white bg-[#14533C] rounded-lg hover:bg-[#0F3F2E] cursor-pointer">
                @auth Akun &amp; Ganti Peran @else Masuk / Daftar Akun @endauth
            </button>
        </div>
    </div>
</header>
