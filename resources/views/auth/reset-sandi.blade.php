@extends('layouts.app')

@section('title', 'Buat Kata Sandi Baru — GoPet')

@section('content')
<section class="max-w-md mx-auto px-4 py-16" data-muncul>
    <div x-data="{ lihat: false }" class="bg-white border border-slate-200 rounded-2xl p-7 space-y-5">
        <div class="space-y-1.5">
            <div class="w-11 h-11 rounded-xl bg-[#14533C]/10 text-[#14533C] flex items-center justify-center">
                <x-icon name="shield-check" class="w-5 h-5" />
            </div>
            <h1 class="font-display text-xl font-bold text-slate-900 pt-2">Buat Kata Sandi Baru</h1>
            <p class="text-sm text-slate-600">Untuk akun <span class="font-semibold text-slate-900">{{ old('email', $email) }}</span></p>
        </div>

        @if (session('mode_lokal'))
            <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900 leading-relaxed">
                <span class="font-semibold">Mode lokal:</span> email belum disetel, jadi Anda langsung diarahkan ke sini. Setelah email (SMTP) disetel di <span class="font-mono">.env</span>, link ini dikirim ke email pemilik akun.
            </div>
        @endif

        @if ($errors->any())
            <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700 space-y-0.5">
                @foreach ($errors->all() as $e) <p>{{ $e }}</p> @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ old('email', $email) }}">
            <div>
                <label for="sandi-baru" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi Baru</label>
                <input id="sandi-baru" :type="lihat ? 'text' : 'password'" name="password" required minlength="6" autofocus placeholder="Minimal 6 karakter"
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
            </div>
            <div>
                <label for="sandi-ulang" class="block text-xs font-semibold text-slate-700 mb-1.5">Ulangi Kata Sandi Baru</label>
                <input id="sandi-ulang" :type="lihat ? 'text' : 'password'" name="password_confirmation" required minlength="6"
                       class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                <input type="checkbox" x-model="lihat" class="rounded border-slate-300 accent-[#14533C]"> Tampilkan kata sandi
            </label>
            <button type="submit" class="w-full px-5 py-2.5 text-sm font-semibold text-white bg-[#14533C] rounded-lg hover:bg-[#0F3F2E] transition-colors cursor-pointer">Simpan Kata Sandi Baru</button>
        </form>

        <a href="{{ route('password.request') }}" class="block text-center text-xs font-semibold text-slate-600 hover:text-[#14533C]">Minta link baru</a>
    </div>
</section>
@endsection
