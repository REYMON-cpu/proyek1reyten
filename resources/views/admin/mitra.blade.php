@extends('layouts.admin')

@section('judul', 'Data Dokter & Sitter')

@section('content')
<div x-data="{ dok: null, catatan: '', galat: '' }" class="space-y-6">
    <div class="inline-flex flex-wrap items-center gap-1 p-1 bg-slate-100 rounded-lg" data-muncul>
        @foreach (['Semua', 'Dokter Hewan', 'Pet Sitter', 'Menunggu'] as $kat)
            <a href="{{ route('admin.mitra', $kat === 'Semua' ? [] : ['filter' => $kat]) }}"
               class="px-3 py-1.5 text-xs font-semibold rounded-md {{ $filter === $kat ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">{{ $kat }}</a>
        @endforeach
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden" data-muncul>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold text-slate-500">
                        <th class="py-3 px-4">Nama Mitra</th>
                        <th class="py-3 px-4">Peran &amp; Lokasi</th>
                        <th class="py-3 px-4">Dokumen Legal</th>
                        <th class="py-3 px-4 text-right">Tarif</th>
                        <th class="py-3 px-4">Verifikasi</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/70 text-xs">
                    @forelse ($daftarMitra as $m)
                        <tr class="hover:bg-slate-50/60">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2.5">
                                    <img src="{{ $m->foto_url }}" alt="" class="w-8 h-8 rounded-lg object-cover border border-slate-200 shrink-0">
                                    <div>
                                        <div class="font-bold text-slate-900">{{ $m->nama }}</div>
                                        <div class="text-slate-500 mt-0.5 tabular-nums">{{ $m->no_hp ?: ($m->user?->no_hp ?: '-') }} · {{ $m->pengalaman_tahun }} thn</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-medium text-slate-800">{{ $m->jenis }}</div>
                                <div class="text-slate-500 mt-0.5">{{ $m->lokasi_base ?: '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-slate-600 max-w-[220px]">{{ $m->dokumen_ref ?: 'Belum diisi' }}</td>
                            <td class="py-3.5 px-4 text-right font-mono font-semibold text-slate-900 tabular-nums whitespace-nowrap">@rupiah($m->tarif)</td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-semibold {{ match ($m->verifikasi) { 'Terverifikasi' => 'text-emerald-700', 'Ditolak' => 'text-red-600', default => 'text-amber-700' } }}">{{ $m->verifikasi }}</span>
                                @if ($m->pesanan_berjalan)
                                    <div class="text-[11px] text-slate-500 mt-0.5">{{ $m->pesanan_berjalan }} kunjungan berjalan</div>
                                @endif
                                @unless ($m->tampil)
                                    <div class="text-[11px] text-slate-500 mt-0.5">Disembunyikan dari katalog</div>
                                @endunless
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    @if ($m->verifikasi !== 'Terverifikasi')
                                        <form method="POST" action="{{ route('admin.mitra.verifikasi', $m) }}">
                                            @csrf
                                            <input type="hidden" name="keputusan" value="Terverifikasi">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-md bg-[#14533C] text-white font-semibold hover:bg-[#0F3F2E] cursor-pointer">Verifikasi</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.mitra.tampil', $m) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1.5 rounded-md border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50 cursor-pointer">
                                            {{ $m->tampil ? 'Sembunyikan' : 'Tampilkan' }}
                                        </button>
                                    </form>
                                    @if ($m->verifikasi !== 'Ditolak')
                                        <form method="POST" action="{{ route('admin.mitra.verifikasi', $m) }}"
                                              onsubmit="return confirm('{{ $m->verifikasi === 'Terverifikasi' ? 'Nonaktifkan' : 'Tolak' }} {{ addslashes($m->nama) }}? Pesanan yang belum dikonfirmasi akan dibatalkan dan dananya dikembalikan.')">
                                            @csrf
                                            <input type="hidden" name="keputusan" value="Ditolak">
                                            <button type="submit" @disabled($m->pesanan_berjalan)
                                                    title="{{ $m->pesanan_berjalan ? 'Masih ada kunjungan berjalan' : '' }}"
                                                    class="px-2.5 py-1.5 rounded-md border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                                                {{ $m->verifikasi === 'Terverifikasi' ? 'Nonaktifkan' : 'Tolak' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-slate-500">Tidak ada mitra pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Riwayat lengkap pengajuan tarif --}}
    <div id="pengajuan-tarif" class="bg-white border border-slate-200 rounded-2xl overflow-hidden scroll-mt-24" data-muncul>
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <x-icon name="badge-dollar" class="w-4 h-4 text-[#14533C]" />
                <h2 class="text-sm font-bold text-slate-900">Semua Pengajuan Tarif</h2>
            </div>
            <span class="text-xs font-mono tabular-nums text-slate-500">{{ $pengajuanTarif->where('status', 'Menunggu')->count() }} menunggu</span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 divide-y md:divide-y-0 divide-slate-200/70">
            @forelse ($pengajuanTarif as $t)
                <div class="border-slate-200/70 md:border-b {{ $loop->odd ? 'md:border-r' : '' }}">
                    @include('admin.partials.kartu-tarif', ['t' => $t])
                </div>
            @empty
                <div class="p-8 text-center text-xs text-slate-500 md:col-span-2">Belum ada pengajuan perubahan tarif.</div>
            @endforelse
        </div>
    </div>

    @include('admin.partials.modal-dokumen')
</div>
@endsection
