@extends('layouts.admin')

@section('judul', 'Data Pelanggan')

@section('content')
<div class="space-y-4">
    <form method="GET" action="{{ route('admin.pelanggan') }}" class="flex items-center gap-2 max-w-md" data-muncul>
        <div class="relative flex-1">
            <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
            <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama, email, atau no. HP"
                   class="w-full pl-9 pr-3 py-2 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
        </div>
        <button type="submit" class="px-3.5 py-2 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E]">Cari</button>
    </form>

    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden" data-muncul>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold text-slate-500">
                        <th class="py-3 px-4">Nama Pemilik</th>
                        <th class="py-3 px-4">Kontak</th>
                        <th class="py-3 px-4">Alamat Bandung</th>
                        <th class="py-3 px-4">Anabul Terdaftar</th>
                        <th class="py-3 px-4 text-right">Pesanan</th>
                        <th class="py-3 px-4 text-right">Total Transaksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/70 text-xs">
                    @forelse ($pelanggan as $u)
                        <tr class="hover:bg-slate-50/60">
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900">{{ $u->name }}</div>
                                <div class="text-slate-500 mt-0.5">{{ $u->created_at ? 'Bergabung '.$u->created_at->translatedFormat('M Y') : 'Pengguna Proyek 1' }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="text-slate-800">{{ $u->email }}</div>
                                <div class="text-slate-500 font-mono tabular-nums mt-0.5">{{ $u->no_hp ?: '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 max-w-xs">{{ $u->alamat ?: 'Belum diisi' }}</td>
                            <td class="py-3.5 px-4 text-slate-700">
                                @if ($u->hewan->isNotEmpty())
                                    {{ $u->hewan->map(fn ($h) => "{$h->nama_hewan} ({$h->jenis})")->join(', ') }}
                                @else
                                    <span class="text-slate-400">Belum ada</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono tabular-nums text-slate-800">{{ $u->pemesanan_count }}</td>
                            <td class="py-3.5 px-4 text-right font-mono font-semibold tabular-nums text-slate-900 whitespace-nowrap">@rupiah($u->total_belanja ?? 0)</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-slate-500">{{ $cari !== '' ? 'Tidak ada pelanggan yang cocok dengan pencarian.' : 'Belum ada pelanggan terdaftar.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.halaman', ['p' => $pelanggan])
    </div>
</div>
@endsection
