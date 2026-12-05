@extends('layouts.app')

@section('title', 'Invoice '.$p->kode_booking.' — GoPet')

@section('content')
<section class="max-w-lg mx-auto px-4 py-10 print:py-0">
    <div class="flex items-center justify-between mb-4 no-print">
        <a href="{{ route('riwayat') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900">
            <x-icon name="arrow-left" class="w-3.5 h-3.5" />
            <span>Kembali ke Riwayat</span>
        </a>
        <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
            <x-icon name="printer" class="w-3.5 h-3.5" />
            <span>Cetak / Simpan PDF</span>
        </button>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <span class="text-sm font-bold text-slate-900">Bukti Pembayaran Digital</span>
        </div>

        <div class="p-6 space-y-5 text-xs">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-2">
                    <x-brand-mark class="w-6 h-6" />
                    <div>
                        <p class="font-display font-bold text-base text-slate-900">GoPet Bandung</p>
                        <p class="text-slate-500">Jl. Sari Asih No. 54, Sarijadi, Bandung</p>
                    </div>
                </div>
                <div class="text-right">
                    <p class="font-mono font-bold text-slate-900 tabular-nums">{{ $p->kode_booking }}</p>
                    <p class="{{ $p->warnaPembayaran() }} font-semibold mt-0.5">{{ $p->status_pembayaran }}</p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4 py-4 border-y border-slate-200">
                <div>
                    <p class="text-slate-500">Pemilik Hewan</p>
                    <p class="font-semibold text-slate-900 mt-0.5">{{ $p->pemilik->name }}</p>
                    <p class="text-slate-600 mt-0.5">Anabul: {{ $p->hewan->nama_hewan }} ({{ $p->hewan->jenis }})</p>
                </div>
                <div>
                    <p class="text-slate-500">Penyedia Jasa</p>
                    <p class="font-semibold text-slate-900 mt-0.5">{{ $p->penyediaJasa->nama }}</p>
                    <p class="text-slate-600 mt-0.5">{{ $p->tanggal->translatedFormat('d M Y') }} · {{ $p->jam }}</p>
                </div>
            </div>

            <div class="space-y-2">
                <div class="flex justify-between text-slate-600">
                    <span>{{ $p->layanan->nama_layanan }}</span>
                    <span class="font-mono tabular-nums text-slate-900">@rupiah($p->tarif_layanan)</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Transportasi Kunjungan Rumah ({{ number_format($p->jarak_km, 1) }} km)</span>
                    <span class="font-mono tabular-nums text-slate-900">@rupiah($p->biaya_transport)</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Biaya Platform</span>
                    <span class="font-mono tabular-nums text-slate-900">@rupiah($p->biaya_platform)</span>
                </div>
                <div class="pt-2 border-t border-slate-200 flex justify-between items-center text-sm font-bold text-slate-900">
                    <span>Total ({{ $p->metode_pembayaran }})</span>
                    <span class="font-mono tabular-nums text-[#14533C]">@rupiah($p->total_bayar)</span>
                </div>
            </div>

            <div class="pt-3 border-t border-dashed border-slate-200 space-y-1 text-[11px] text-slate-500">
                <p>Waktu bayar: {{ $p->waktu_bayar ? $p->waktu_bayar->translatedFormat('d M Y, H:i').' WIB' : 'Dibayar tunai di lokasi setelah layanan selesai' }}</p>
                <p>Status layanan: <span class="font-semibold {{ $p->warnaStatus() }}">{{ $p->status }}</span></p>
                @if ($p->status === 'Dibatalkan')
                    <p>Dibatalkan {{ $p->dibatalkan_pada?->translatedFormat('d M Y, H:i') }} WIB · {{ $p->alasan_batal }}</p>
                @endif
                <p>Pembayaran diterima Admin GoPet dan disalurkan ke mitra setelah layanan selesai.</p>
            </div>
        </div>
    </div>
</section>
@endsection
