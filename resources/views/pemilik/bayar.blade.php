@extends('layouts.app')

@section('title', 'Bayar '.$p->kode_booking.' — GoPet')

@section('content')
<section class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h1 class="text-lg font-bold text-slate-900">Selesaikan Pembayaran</h1>
            <p class="text-xs text-slate-500 mt-0.5 font-mono tabular-nums">{{ $p->kode_booking }}</p>
        </div>

        <div class="p-6 space-y-5">
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2 text-xs">
                <div class="flex justify-between text-slate-600"><span>Mitra</span><span class="font-semibold text-slate-900">{{ $p->penyediaJasa->nama }}</span></div>
                <div class="flex justify-between text-slate-600"><span>Layanan</span><span class="font-semibold text-slate-900">{{ $p->layanan->nama_layanan }}</span></div>
                <div class="flex justify-between text-slate-600"><span>Anabul</span><span class="font-semibold text-slate-900">{{ $p->hewan->nama_hewan }} ({{ $p->hewan->jenis }})</span></div>
                <div class="flex justify-between text-slate-600"><span>Jadwal</span><span class="font-semibold text-slate-900">{{ $p->tanggal->translatedFormat('d M Y') }} · {{ $p->jam }}</span></div>
                <div class="pt-2 border-t border-slate-200 flex justify-between font-bold text-slate-900">
                    <span>Total ({{ $p->metode_pembayaran }})</span>
                    <span class="font-mono tabular-nums text-[#14533C]">@rupiah($p->total_bayar)</span>
                </div>
            </div>

            @if ($galat)
                <div class="p-4 rounded-xl border border-red-200 bg-red-50 text-xs text-red-800">
                    <p class="font-semibold">Jendela pembayaran belum bisa dibuka.</p>
                    <p class="mt-1">{{ $galat }}</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('pesanan.bayar', $p) }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#14533C] text-white text-sm font-semibold hover:bg-[#0F3F2E]">Coba Lagi</a>
                    <a href="{{ route('riwayat') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-slate-200 text-sm font-semibold text-slate-700 hover:bg-slate-50">Ke Riwayat</a>
                </div>
            @else
                <div x-data="bayarMidtrans(@js($snapToken), @js(route('pesanan.bayar.cek', $p)))" x-init="buka()" class="space-y-4">
                    <p class="text-sm text-slate-600">
                        Jendela pembayaran Midtrans akan terbuka. Ikuti petunjuk {{ $p->metode_pembayaran }} di sana
                        (QR / nomor Virtual Account / aplikasi e-wallet). Selesaikan sebelum
                        <strong class="text-slate-900">{{ $p->pembayaran->kedaluwarsa_pada?->translatedFormat('d M Y, H:i') }} WIB</strong>,
                        lewat dari itu pesanan dibatalkan otomatis.
                    </p>

                    <p x-show="pesan" x-text="pesan" x-cloak class="text-xs text-red-700"></p>

                    <div class="flex flex-wrap gap-3">
                        <button type="button" @click="buka()" :disabled="!siap"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#14533C] text-white text-sm font-semibold hover:bg-[#0F3F2E] cursor-pointer disabled:opacity-60 disabled:cursor-wait">
                            <x-icon name="credit-card" class="w-4 h-4" />
                            <span x-text="siap ? 'Bayar @rupiah($p->total_bayar)' : 'Memuat Midtrans...'"></span>
                        </button>
                        <a href="{{ route('pesanan.bayar.cek', $p) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-slate-200 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Saya sudah bayar, cek status
                        </a>
                    </div>

                    <p class="text-[11px] text-slate-500 leading-relaxed">
                        Pembayaran diproses oleh Midtrans{{ config('midtrans.is_production') ? '' : ' (mode Sandbox: uji coba, tidak ada uang sungguhan yang terpotong)' }}.
                        Dana ditahan Admin GoPet dan baru disalurkan ke mitra setelah layanan selesai.
                    </p>
                </div>

                <script src="{{ config('midtrans.snap_js') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
                <script>
                    function bayarMidtrans(token, urlCek) {
                        return {
                            siap: false,
                            pesan: '',
                            buka() {
                                if (!window.snap) {
                                    // snap.js belum termuat (koneksi lambat) → coba lagi sebentar
                                    setTimeout(() => this.buka(), 500);
                                    return;
                                }
                                this.siap = true;
                                this.pesan = '';
                                window.snap.pay(token, {
                                    onSuccess: () => window.location = urlCek,
                                    onPending: () => window.location = urlCek,
                                    onError: () => { this.pesan = 'Pembayaran gagal diproses. Coba lagi atau pilih metode lain.'; },
                                    onClose: () => { this.pesan = 'Jendela pembayaran ditutup sebelum selesai. Tekan tombol Bayar untuk membuka lagi.'; },
                                });
                            },
                        };
                    }
                </script>
            @endif
        </div>
    </div>
</section>
@endsection
