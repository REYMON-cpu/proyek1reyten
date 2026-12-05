@extends('layouts.app')

@section('title', 'Tentang GoPet — Bandung')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-14">
    {{-- Tentang --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center" data-muncul-grup>
        <div class="lg:col-span-6 rounded-2xl overflow-hidden border border-slate-200 aspect-[4/3] bg-slate-100">
            <img src="{{ asset('images/about_bandung_care.jpg') }}" alt="Dua anjing bermain dengan riang di halaman rumput" class="w-full h-full object-cover">
        </div>

        <div class="lg:col-span-6 space-y-5">
            <p class="text-xs font-semibold text-[#14533C]">Tentang GoPet · Bandung</p>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight text-balance">Dedikasi untuk kesehatan dan kenyamanan anabul di rumah Anda</h1>
            <p class="text-sm text-slate-600 leading-relaxed">
                GoPet lahir dari keresahan pemilik hewan di Bandung yang kesulitan membagi waktu antara kesibukan pekerjaan dan kebutuhan pemeriksaan kesehatan rutin anabul. Kami menghubungkan pemilik kucing dan anjing dengan dokter hewan berlisensi serta pet sitter terverifikasi dalam satu platform terpadu.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div class="p-4 rounded-xl bg-white border border-slate-200 space-y-1.5">
                    <div class="flex items-center gap-2 text-xs font-bold text-slate-900">
                        <x-icon name="stethoscope" class="w-4 h-4 text-[#14533C]" />
                        <span>Visi Kami</span>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed">Menjadi mitra utama pemilik hewan dalam menghadirkan perawatan penuh kasih sayang lewat layanan medis dan pengasuhan profesional.</p>
                </div>
                <div class="p-4 rounded-xl bg-white border border-slate-200 space-y-1.5">
                    <div class="flex items-center gap-2 text-xs font-bold text-slate-900">
                        <x-icon name="shield-check" class="w-4 h-4 text-[#14533C]" />
                        <span>Misi Kami</span>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed">Menyediakan akses layanan hewan yang praktis, transparan, terpantau GPS, dan terpercaya langsung ke lokasi tempat tinggal pengguna.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- FAQ + Kontak --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 pt-8 border-t border-slate-200">
        <div class="lg:col-span-6 space-y-4" x-data="{ terbuka: 0 }">
            <div>
                <p class="text-xs font-semibold text-[#14533C]">Pertanyaan Umum</p>
                <h2 class="text-2xl font-bold text-slate-900 tracking-tight mt-1">Ada yang ingin ditanyakan?</h2>
            </div>

            <div class="space-y-2.5">
                @foreach ($faq as $i => $item)
                    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                        <button type="button" @click="terbuka = terbuka === {{ $i }} ? null : {{ $i }}"
                                class="w-full px-4 py-3.5 text-left flex items-center justify-between gap-4 cursor-pointer">
                            <span class="text-xs font-bold text-slate-900">{{ $item['q'] }}</span>
                            <span class="shrink-0 transition-transform" :class="terbuka === {{ $i }} ? 'rotate-180' : ''">
                                <x-icon name="chevron-down" class="w-4 h-4 text-slate-400" />
                            </span>
                        </button>
                        <div x-show="terbuka === {{ $i }}" @if ($i !== 0) x-cloak @endif x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0">
                            <div class="px-4 pb-4 text-xs text-slate-600 leading-relaxed border-t border-slate-100 pt-3">{{ $item['a'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="lg:col-span-6" id="kontak">
            <form method="POST" action="{{ route('kontak.store') }}" class="bg-white border border-slate-200 rounded-2xl p-6 space-y-4 scroll-mt-20">
                @csrf
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Hubungi Tim GoPet</h2>
                    <p class="text-xs text-slate-500 mt-1">Pesan Anda akan langsung masuk ke kotak masuk Admin GoPet untuk ditindaklanjuti.</p>
                </div>

                @if (session('kontak_terkirim'))
                    <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-800">
                        Pesan berhasil dikirim ke tim GoPet. Terima kasih atas masukan Anda!
                    </div>
                @endif
                @if ($errors->any() && ! old('auth_tab'))
                    <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">{{ $errors->first() }}</div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="kontak-nama" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                        <input id="kontak-nama" type="text" name="nama_lengkap" required value="{{ old('nama_lengkap', auth()->user()?->name) }}"
                               class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                    </div>
                    <div>
                        <label for="kontak-email" class="block text-xs font-semibold text-slate-700 mb-1">Alamat Email</label>
                        <input id="kontak-email" type="email" name="email" required value="{{ old('email', auth()->user()?->email) }}"
                               class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                    </div>
                </div>

                <div>
                    <label for="kontak-pesan" class="block text-xs font-semibold text-slate-700 mb-1">Pesan / Pertanyaan</label>
                    <textarea id="kontak-pesan" name="pesan" rows="4" required placeholder="Tulis pertanyaan seputar layanan, kemitraan, atau kendala..."
                              class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">{{ old('pesan') }}</textarea>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <span class="text-[11px] text-slate-500">WhatsApp {{ config('gopet.kontak.whatsapp') }} · {{ config('gopet.kontak.email') }}</span>
                    <button type="submit" class="px-5 py-2.5 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E] cursor-pointer">Kirim Pesan Sekarang</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
