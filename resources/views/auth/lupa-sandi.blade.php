@extends('layouts.app')

@section('title', 'Lupa Kata Sandi — GoPet')

@section('content')
<section class="max-w-md mx-auto px-4 py-16" data-muncul>
    <div class="bg-white border border-slate-200 rounded-2xl p-7 space-y-5">
        <div class="space-y-1.5">
            <div class="w-11 h-11 rounded-xl bg-[#14533C]/10 text-[#14533C] flex items-center justify-center">
                <x-icon name="mail" class="w-5 h-5" />
            </div>
            <h1 class="font-display text-xl font-bold text-slate-900 pt-2">Lupa Kata Sandi?</h1>
            <p class="text-sm text-slate-600 leading-relaxed">Masukkan email akun GoPet Anda. Kami akan mengirim link untuk membuat kata sandi baru.</p>
        </div>

        @if (session('status'))
            <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 leading-relaxed">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <div>
                <label for="lupa-email" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                <input id="lupa-email" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="nama@email.com"
                       class="w-full px-3.5 py-2.5 text-sm border rounded-lg focus:outline-none focus:border-[#14533C] {{ $errors->has('email') ? 'border-red-400' : 'border-slate-200' }}">
                @error('email') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="w-full px-5 py-2.5 text-sm font-semibold text-white bg-[#14533C] rounded-lg hover:bg-[#0F3F2E] transition-colors cursor-pointer">Kirim Link Atur Ulang</button>
        </form>

        <button type="button" @click="$dispatch('buka-auth', { tab: 'login' })" class="w-full text-center text-xs font-semibold text-slate-600 hover:text-[#14533C] cursor-pointer">← Kembali ke halaman masuk</button>
    </div>
</section>
@endsection
