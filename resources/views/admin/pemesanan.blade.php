@extends('layouts.admin')

@section('judul', 'Keuangan & Pemesanan')

@section('content')
<div class="space-y-4">
    <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-wrap items-center justify-between gap-4 text-xs" data-muncul>
        <div class="flex items-center gap-2.5 text-slate-700 max-w-2xl">
            <x-icon name="wallet" class="w-4 h-4 text-[#14533C] shrink-0" />
            <span>
                Pembayaran online dicatat terpisah dari pembayaran tunai yang diterima langsung oleh mitra.
                Tombol penyaluran hanya mencatat status di sistem, tidak mengirim transfer otomatis.
                Nilai potongan {{ \App\Models\Pemesanan::PAJAK_PERSEN }}% merupakan asumsi simulasi proyek.
            </span>
        </div>
        <span class="font-mono font-bold text-[#14533C] tabular-nums">Estimasi Potongan Online: @rupiah($totalPajak)</span>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3" data-muncul>
        <div class="inline-flex flex-wrap items-center gap-1 p-1 bg-slate-100 rounded-lg">
            @foreach ($daftarFilter as $f)
                <a href="{{ route('admin.pemesanan', array_filter(['filter' => $f === 'Semua' ? null : $f, 'cari' => $cari ?: null])) }}"
                   class="px-3 py-1.5 text-xs font-semibold rounded-md {{ $filter === $f ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">{{ $f }}</a>
            @endforeach
        </div>
        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route('admin.pemesanan') }}" class="relative">
                @if ($filter !== 'Semua')<input type="hidden" name="filter" value="{{ $filter }}">@endif
                <x-icon name="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                <input type="search" name="cari" value="{{ $cari }}" placeholder="Kode, pelanggan, atau mitra"
                       class="w-56 pl-9 pr-3 py-2 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
            </form>
            @if ($jumlahSiapCair)
                <form method="POST" action="{{ route('admin.pemesanan.cairkan-semua') }}"
                      onsubmit="return confirm('Cairkan {{ $jumlahSiapCair }} pesanan sekaligus, total {{ 'Rp '.number_format($totalSiapCair, 0, ',', '.') }}?')">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E] whitespace-nowrap">
                        <x-icon name="banknote" class="w-3.5 h-3.5" /> Catat Penyaluran ({{ $jumlahSiapCair }})
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden" data-muncul>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold text-slate-500">
                        <th class="py-3 px-4">Kode Booking</th>
                        <th class="py-3 px-4">Pelanggan &amp; Mitra</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Masuk Admin</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Pajak ({{ \App\Models\Pemesanan::PAJAK_PERSEN }}%)</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Hak Bersih Mitra</th>
                        <th class="py-3 px-4">Status Layanan</th>
                        <th class="py-3 px-4 text-right">Penyaluran Dana</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/70 text-xs">
                    @forelse ($pesanan as $p)
                        <tr class="hover:bg-slate-50/60">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="font-mono font-bold text-slate-900 tabular-nums">{{ $p->kode_booking }}</div>
                                <div class="text-slate-500 mt-0.5">{{ $p->metode_pembayaran }}</div>
                                <div class="mt-0.5 {{ $p->warnaPembayaran() }}">{{ $p->status_pembayaran }}</div>
                                <div class="text-slate-400 mt-0.5 tabular-nums">{{ $p->tanggal->translatedFormat('d M Y') }}</div>
                            </td>
                            <td class="py-3.5 px-4 min-w-[190px]">
                                <div class="font-semibold text-slate-900">{{ $p->penyediaJasa->nama }}</div>
                                <div class="text-slate-500 mt-0.5">{{ $p->pemilik->name }} ({{ $p->hewan->nama_hewan }})</div>
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-semibold text-slate-900 tabular-nums whitespace-nowrap">{{ $p->metode_pembayaran === 'Tunai (Cash)' ? 'Tunai ke mitra' : 'Rp '.number_format($p->total_bayar, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-4 text-right font-mono font-semibold text-[#14533C] tabular-nums whitespace-nowrap">@rupiah($p->potongan_pajak)</td>
                            <td class="py-3.5 px-4 text-right font-mono font-semibold text-slate-800 tabular-nums whitespace-nowrap">@rupiah($p->pendapatan_bersih_mitra)</td>
                            <td class="py-3.5 px-4 whitespace-nowrap"><span class="font-semibold {{ $p->warnaStatus() }}">{{ $p->status }}</span></td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                @if ($p->bisaDicairkanAdmin())
                                    <form method="POST" action="{{ route('admin.pemesanan.cairkan', $p) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#14533C] text-white font-semibold hover:bg-[#0F3F2E] cursor-pointer">Catat Penyaluran</button>
                                    </form>
                                @else
                                    <span class="font-semibold {{ match ($p->status_pencairan) { 'Sudah Dicairkan' => 'text-emerald-700', 'Dibatalkan' => 'text-red-600', default => 'text-slate-500' } }}">{{ $p->status_pencairan }}</span>
                                    @if ($p->metode_pembayaran === 'Tunai (Cash)' && in_array($p->status_pencairan, ['Siap Dicairkan', 'Sudah Dicairkan'], true))
                                        <div class="text-[11px] text-amber-700">Catatan lama: periksa manual; tunai bukan escrow.</div>
                                    @endif
                                    @if ($p->waktu_pencairan)
                                        <div class="text-[11px] text-slate-400 mt-0.5 tabular-nums">{{ \Carbon\Carbon::parse($p->waktu_pencairan)->translatedFormat('d M Y H:i') }}</div>
                                    @elseif ($p->status_pembayaran === 'Dikembalikan')
                                        <div class="text-[11px] text-slate-400 mt-0.5">Dana dikembalikan ke pelanggan</div>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-slate-500">Tidak ada pemesanan pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.halaman', ['p' => $pesanan])
    </div>
</div>
@endsection
