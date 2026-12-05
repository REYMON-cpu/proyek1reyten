@extends('layouts.admin')

@section('judul', 'Kelola Layanan')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3" data-muncul>
        <div class="inline-flex flex-wrap items-center gap-1 p-1 bg-slate-100 rounded-lg">
            @foreach (['Semua', ...\App\Models\Layanan::KATEGORI] as $kat)
                <a href="{{ route('admin.layanan.index', array_filter(['kategori' => $kat === 'Semua' ? null : $kat, 'cari' => $cari ?: null])) }}"
                   class="px-3 py-1.5 text-xs font-semibold rounded-md {{ $filter === $kat ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">{{ $kat }}</a>
            @endforeach
        </div>
        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('admin.layanan.index') }}" class="relative">
                @if ($filter !== 'Semua')<input type="hidden" name="kategori" value="{{ $filter }}">@endif
                <x-icon name="search" class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2" />
                <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama layanan..."
                       class="pl-8 pr-3 py-2 text-xs border border-slate-200 rounded-lg bg-white w-52 focus:outline-none focus:border-[#14533C]">
            </form>
            <a href="{{ route('admin.layanan.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E]">
                <x-icon name="plus" class="w-3.5 h-3.5" />
                <span>Tambah Layanan</span>
            </a>
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden" data-muncul>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold text-slate-500">
                        <th class="py-3 px-4">Layanan</th>
                        <th class="py-3 px-4">Kategori</th>
                        <th class="py-3 px-4 text-right">Durasi</th>
                        <th class="py-3 px-4 text-right">Harga Mulai</th>
                        <th class="py-3 px-4 text-right">Dipakai</th>
                        <th class="py-3 px-4">Katalog</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/70 text-xs">
                    @forelse ($layanan as $l)
                        <tr class="hover:bg-slate-50/60 {{ $l->tampil ? '' : 'opacity-60' }}">
                            <td class="py-3.5 px-4 max-w-sm">
                                <div class="font-semibold text-slate-900">{{ $l->nama_layanan }}</div>
                                <div class="text-slate-500 mt-0.5 line-clamp-2">{{ $l->deskripsi }}</div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap font-medium text-[#14533C]">{{ $l->kategori ?? '—' }}</td>
                            <td class="py-3.5 px-4 text-right tabular-nums whitespace-nowrap">{{ $l->durasi_menit ? $l->durasi_menit.' mnt' : '—' }}</td>
                            <td class="py-3.5 px-4 text-right font-mono font-semibold text-slate-900 tabular-nums whitespace-nowrap">@rupiah($l->harga)</td>
                            <td class="py-3.5 px-4 text-right tabular-nums whitespace-nowrap text-slate-600">{{ $l->pemesanan_count }} pesanan</td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-semibold {{ $l->tampil ? 'text-emerald-700' : 'text-slate-500' }}">{{ $l->tampil ? 'Tampil' : 'Disembunyikan' }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.layanan.edit', $l) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md border border-slate-200 text-slate-700 font-semibold hover:bg-slate-50">
                                        <x-icon name="pencil" class="w-3 h-3" />
                                        <span>Ubah</span>
                                    </a>
                                    <form method="POST" action="{{ route('admin.layanan.tampil', $l) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1.5 rounded-md border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50 cursor-pointer">
                                            {{ $l->tampil ? 'Sembunyikan' : 'Tampilkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.layanan.destroy', $l) }}"
                                          onsubmit="return confirm('Hapus layanan {{ addslashes($l->nama_layanan) }}? Tindakan ini tidak bisa dibatalkan.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" @disabled($l->pemesanan_count > 0)
                                                title="{{ $l->pemesanan_count > 0 ? 'Sudah dipakai pesanan, tidak bisa dihapus. Gunakan Sembunyikan.' : 'Hapus layanan' }}"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md border border-red-200 text-red-700 font-semibold hover:bg-red-50 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                                            <x-icon name="trash" class="w-3 h-3" />
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-slate-500">Tidak ada layanan{{ $cari ? ' dengan nama "'.$cari.'"' : '' }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="text-[11px] text-slate-500" data-muncul>
        Harga di sini adalah harga "Mulai dari" yang tampil di katalog. Biaya akhir pesanan memakai tarif kunjungan masing-masing mitra + transport + biaya platform.
        Layanan yang sudah dipakai pesanan tidak bisa dihapus, hanya disembunyikan.
    </p>
</div>
@endsection
