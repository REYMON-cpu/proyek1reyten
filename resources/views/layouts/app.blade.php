<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'GoPet — Layanan Dokter Hewan & Pet Sitter Home Service Bandung')</title>
    <meta name="description" content="Platform layanan kesehatan dan pengasuhan hewan peliharaan berbasis kunjungan rumah di Bandung dengan pelacakan GPS langsung, konsultasi chat, pembayaran digital, dan rekam medis.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data class="min-h-screen bg-[#F8FAF9] text-slate-900 font-sans antialiased selection:bg-[#14533C]/15 selection:text-[#14533C]">

    @include('partials.navbar')

    @if (session('status'))
        <div x-data="{ tampil: true }" x-show="tampil" x-init="setTimeout(() => tampil = false, 5000)"
             class="bg-emerald-50 border-b border-emerald-200 text-emerald-900 px-4 py-2.5 text-xs md:text-sm text-center no-print">
            {{ session('status') }}
        </div>
    @endif

    <main>
        @yield('content')
    </main>

    @include('partials.footer')

    @include('partials.chat-widget')
    @include('partials.auth-modal')
</body>
</html>
