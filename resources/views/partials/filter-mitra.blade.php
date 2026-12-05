{{-- Kotak cari + tombol kategori. Dipakai di dalam x-data="direktoriMitra(...)" --}}
<div class="flex flex-wrap items-center gap-3">
    <div class="relative">
        <span class="absolute left-3 top-2.5"><x-icon name="search" class="w-4 h-4 text-slate-400" /></span>
        <input type="text" x-model="cari" placeholder="{{ $placeholder ?? 'Cari nama atau keahlian...' }}"
               class="pl-9 pr-3 py-2 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C] {{ $lebar ?? 'w-56' }}">
    </div>
    <div class="inline-flex items-center gap-1 p-1 bg-slate-100 rounded-lg">
        @foreach (['Semua', 'Dokter Hewan', 'Pet Sitter'] as $kat)
            <button type="button" @click="kategori = '{{ $kat }}'"
                    :class="kategori === '{{ $kat }}' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                    class="px-3 py-1.5 text-xs font-semibold rounded-md transition-colors whitespace-nowrap cursor-pointer">{{ $kat }}</button>
        @endforeach
    </div>
</div>
