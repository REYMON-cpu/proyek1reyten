<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Dashboard') — Portal Mitra GoPet</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $dokter = $mitra->isDokter();
    $menuMitra = [
        ['mitra.dashboard', 'Dashboard', 'layout-dashboard'],
        ['mitra.jadwal', $dokter ? 'Jadwal Konsultasi' : 'Jadwal Penitipan', 'calendar'],
        ['mitra.rekam-medis', $dokter ? 'Rekam Medis' : 'Catatan Harian', 'clipboard'],
        ['mitra.keuangan', 'Penghasilan & Pajak', 'wallet'],
        ['mitra.tarif', 'Ajukan Tarif Klinik', 'badge-dollar'],
        ['mitra.profil', 'Profil Mitra', 'user'],
    ];
    if ($dokter) { array_splice($menuMitra, 2, 0, [['mitra.skrining-pasien', 'Skrining Pasien', 'clipboard']]); }
    $sedangBertugas = in_array($mitra->status_ketersediaan, ['Dalam Perjalanan', 'Sedang Memeriksa'], true);
@endphp
<body x-data="{ menuHp: false }" class="min-h-screen bg-[#F8FAF9] text-slate-900 font-sans antialiased">
<div class="min-h-screen flex">
    {{-- ============ Sidebar ============ --}}
    <div x-show="menuHp" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-slate-950/40 lg:hidden" @click="menuHp = false"></div>
    <aside :class="menuHp ? 'translate-x-0' : '-translate-x-full'"
           class="fixed lg:sticky top-0 left-0 z-50 h-screen w-64 shrink-0 bg-white border-r border-slate-200 transition-transform duration-200 lg:translate-x-0">
        <div class="flex flex-col h-full justify-between p-4">
            <div class="space-y-6">
                <div class="flex items-center justify-between px-2 pt-1">
                    <a href="{{ route('mitra.dashboard') }}" class="flex items-center gap-2.5">
                        <x-brand-mark class="w-7 h-7" />
                        <div>
                            <span class="font-display font-bold text-base text-slate-900 block leading-none">GoPet</span>
                            <span class="text-[11px] font-medium text-[#14533C]">Portal {{ $mitra->jenis }}</span>
                        </div>
                    </a>
                    <button type="button" @click="menuHp = false" class="lg:hidden p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer" aria-label="Tutup menu">
                        <x-icon name="x" class="w-4 h-4" />
                    </button>
                </div>

                <nav class="space-y-1" aria-label="Menu Mitra">
                    @foreach ($menuMitra as [$rute, $label, $ikon])
                        <a href="{{ route($rute) }}"
                           class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-xs font-semibold transition-colors {{ request()->routeIs($rute) ? 'bg-[#14533C] text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <x-icon :name="$ikon" class="w-4 h-4 shrink-0" />
                            <span>{{ $label }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="pt-4 border-t border-slate-200 space-y-3">
                <div class="flex items-center gap-2.5 px-1">
                    <img src="{{ $mitra->foto_url }}" alt="{{ $mitra->nama }}" class="w-9 h-9 rounded-lg object-cover border border-slate-200 shrink-0">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-900 truncate">{{ $mitra->nama }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ $mitra->nama_klinik ?: 'Lengkapi profil klinik' }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('mitra.ketersediaan') }}">
                    @csrf
                    <label for="status-mitra" class="block text-[11px] font-semibold text-slate-500 mb-1">Status Ketersediaan</label>
                    @if ($sedangBertugas)
                        <div class="w-full px-2.5 py-2 text-xs font-semibold bg-amber-50 border border-amber-200 text-amber-800 rounded-lg">
                            {{ $mitra->status_ketersediaan }} <span class="font-normal">(otomatis)</span>
                        </div>
                    @else
                        <select id="status-mitra" name="status" onchange="this.form.submit()"
                                class="w-full px-2.5 py-2 text-xs font-medium bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                            @foreach (['Tersedia', 'Tidak Tersedia'] as $st)
                                <option value="{{ $st }}" @selected($mitra->status_ketersediaan === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    @endif
                </form>
            </div>
        </div>
    </aside>

    {{-- ============ Konten ============ --}}
    <div class="flex-1 min-w-0 flex flex-col">
        <header class="sticky top-0 z-30 h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" @click="menuHp = true" aria-label="Buka menu samping"
                        class="lg:hidden p-2 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50 cursor-pointer">
                    <x-icon name="menu" class="w-4 h-4" />
                </button>
                <div class="min-w-0">
                    <h1 class="text-sm sm:text-base font-bold text-slate-900 truncate">@yield('judul', 'Dashboard')</h1>
                    <p class="text-[11px] text-slate-500 truncate">{{ $mitra->nama }} · {{ $mitra->dokumen_ref ?: 'Dokumen belum diisi' }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2.5 shrink-0">
                <a href="{{ route('mitra.chat') }}" @click.prevent="$dispatch('buka-chat')"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap">
                    <x-icon name="message-square" class="w-3.5 h-3.5 text-[#14533C]" />
                    <span class="hidden sm:inline">Chat Pemilik</span>
                </a>
                <button type="button" @click="$dispatch('buka-auth')"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E] cursor-pointer whitespace-nowrap">
                    <x-icon name="user-check" class="w-3.5 h-3.5" />
                    <span>{{ config('gopet.demo') ? 'Ganti Peran' : 'Akun' }}</span>
                </button>
            </div>
        </header>

        @if (session('status'))
            <div x-data="{ tampil: true }" x-show="tampil" x-init="setTimeout(() => tampil = false, 6000)"
                 class="bg-emerald-50 border-b border-emerald-200 text-emerald-900 px-4 py-2.5 text-xs md:text-sm text-center">
                {{ session('status') }}
            </div>
        @endif

        @if ($mitra->verifikasi !== 'Terverifikasi')
            <div class="bg-amber-50 border-b border-amber-200 text-amber-900 px-4 py-2.5 text-xs md:text-sm text-center">
                Akun Anda <strong>{{ strtolower($mitra->verifikasi) }}</strong> oleh Admin GoPet. Lengkapi
                <a href="{{ route('mitra.profil') }}" class="font-semibold underline">Profil Mitra</a> supaya cepat diverifikasi dan tampil di katalog.
            </div>
        @endif

        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-6xl w-full mx-auto space-y-6">
            @yield('content')
        </main>
    </div>
</div>

@include('partials.chat-widget')

@include('partials.auth-modal')
</body>
</html>
