@extends('layouts.admin')

@section('judul', 'Pesan Hubungi GoPet')

@section('content')
<div class="bg-white border border-slate-200 rounded-2xl overflow-hidden" data-muncul>
    <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
        <h2 class="text-sm font-bold text-slate-900">Kotak Masuk Hubungi GoPet</h2>
        <span class="text-xs font-mono tabular-nums text-slate-500">{{ $pesan->where('status', 'Baru')->count() }} baru</span>
    </div>

    @forelse ($pesan as $k)
        <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-xs border-b border-slate-200/70 last:border-0 {{ $k->status === 'Baru' ? 'bg-amber-50/40' : '' }}">
            <div class="space-y-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    @if ($k->status === 'Baru')<span class="w-2 h-2 rounded-full bg-amber-500 shrink-0" aria-label="Baru"></span>@endif
                    <span class="font-bold text-slate-900">{{ $k->nama_lengkap }}</span>
                    <span class="text-slate-300">·</span>
                    <a href="mailto:{{ $k->email }}" class="text-slate-600 hover:text-[#14533C] hover:underline">{{ $k->email }}</a>
                    <span class="text-slate-300">·</span>
                    <span class="text-slate-400 tabular-nums">{{ $k->created_at?->translatedFormat('d M Y, H:i') }}</span>
                </div>
                <p class="text-slate-700 leading-relaxed whitespace-pre-line">{{ $k->pesan }}</p>
            </div>

            <div class="shrink-0 flex items-center gap-2">
                <a href="mailto:{{ $k->email }}?subject={{ rawurlencode('Balasan dari GoPet Bandung') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 text-slate-700 font-semibold hover:bg-slate-50 whitespace-nowrap">
                    <x-icon name="mail" class="w-3.5 h-3.5" /> Balas
                </a>
                @if ($k->status === 'Baru')
                    <form method="POST" action="{{ route('admin.pesan.tindak', $k) }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#14533C] text-white font-semibold hover:bg-[#0F3F2E] cursor-pointer whitespace-nowrap">Tandai Ditindaklanjuti</button>
                    </form>
                @else
                    <span class="font-semibold text-emerald-700 whitespace-nowrap">Ditindaklanjuti</span>
                @endif
            </div>
        </div>
    @empty
        <div class="p-8 text-center text-xs text-slate-500">Belum ada pesan masuk dari halaman Tentang Kami.</div>
    @endforelse
</div>
@endsection
