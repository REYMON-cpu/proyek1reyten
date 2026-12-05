<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Dashboard Admin') — Panel Admin GoPet</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $menuAdmin = [
        ['admin.dashboard', 'Dashboard Admin', 'layout-dashboard', null],
        ['admin.mitra', 'Data Dokter & Sitter', 'shield-check', $badge['mitra'] ?? 0],
        ['admin.layanan.index', 'Kelola Layanan', 'stethoscope', null],
        ['admin.pelanggan', 'Data Pelanggan', 'users', null],
        ['admin.pemesanan', 'Keuangan & Pemesanan', 'calendar-clock', $badge['pemesanan'] ?? 0],
        ['admin.pesan', 'Pesan Hubungi GoPet', 'mail', $badge['pesan'] ?? 0],
    ];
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
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                        <x-brand-mark class="w-7 h-7" />
                        <div>
                            <span class="font-display font-bold text-base text-slate-900 block leading-none">GoPet</span>
                            <span class="text-[11px] font-medium text-[#14533C]">Panel Administrator</span>
                        </div>
                    </a>
                    <button type="button" @click="menuHp = false" class="lg:hidden p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer" aria-label="Tutup menu">
                        <x-icon name="x" class="w-4 h-4" />
                    </button>
                </div>

                <nav class="space-y-1" aria-label="Navigasi Admin">
                    @foreach ($menuAdmin as [$rute, $label, $ikon, $jumlah])
                        @php $aktif = request()->routeIs($rute) || (str_ends_with($rute, '.index') && request()->routeIs(substr($rute, 0, -5).'*')); @endphp
                        <a href="{{ route($rute) }}"
                           class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-xs font-semibold transition-colors {{ $aktif ? 'bg-[#14533C] text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <span class="flex items-center gap-3 min-w-0">
                                <x-icon :name="$ikon" class="w-4 h-4 shrink-0" />
                                <span class="truncate">{{ $label }}</span>
                            </span>
                            @if ($jumlah)
                                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded tabular-nums {{ $aktif ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800' }}">{{ $jumlah }}</span>
                            @endif
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="pt-4 border-t border-slate-200 px-1 text-xs text-slate-500">
                <p class="font-semibold text-slate-900">{{ auth()->user()->name }}</p>
                <p class="mt-0.5">Escrow, Pajak Mitra {{ \App\Models\Pemesanan::PAJAK_PERSEN }}% &amp; Verifikasi</p>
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
                    <h1 class="text-sm sm:text-base font-bold text-slate-900 truncate">@yield('judul', 'Dashboard Admin')</h1>
                    <p class="text-[11px] text-slate-500 truncate">Rekening Escrow Admin, Pemotongan Pajak Mitra ({{ \App\Models\Pemesanan::PAJAK_PERSEN }}%) &amp; Validasi Surat Klinik</p>
                </div>
            </div>
            <button type="button" @click="$dispatch('buka-auth')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E] cursor-pointer whitespace-nowrap shrink-0">
                <x-icon name="user-check" class="w-3.5 h-3.5" />
                <span>{{ config('gopet.demo') ? 'Ganti Peran' : 'Akun' }}</span>
            </button>
        </header>

        @if (session('status'))
            <div x-data="{ tampil: true }" x-show="tampil" x-init="setTimeout(() => tampil = false, 7000)"
                 class="bg-emerald-50 border-b border-emerald-200 text-emerald-900 px-4 py-2.5 text-xs md:text-sm text-center">
                {{ session('status') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="bg-red-50 border-b border-red-200 text-red-800 px-4 py-2.5 text-xs md:text-sm text-center">
                {{ $errors->first() }}
            </div>
        @endif

        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto space-y-6">
            @yield('content')
        </main>
    </div>
</div>

@include('partials.auth-modal')
</body>
</html>
