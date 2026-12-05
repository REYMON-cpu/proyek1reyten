@extends('layouts.admin')

@section('judul', 'Dashboard Admin')

@section('content')
<div x-data="{ dok: null, catatan: '', galat: '' }" class="space-y-6">
    {{-- 4 KPI --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" data-muncul-grup>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs text-slate-500">Dana Masuk ke Admin (Escrow)</p>
            <p class="text-2xl font-bold font-mono tabular-nums text-slate-900 mt-1" x-data="angkaNaik({{ $ringkasan['escrow'] }}, '', true)" x-text="tampil">@rupiah($ringkasan['escrow'])</p>
            <p class="text-[11px] text-slate-500 mt-1 tabular-nums">Dari {{ $ringkasan['jumlahTransaksi'] }} transaksi lunas pelanggan</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs text-slate-500">Total Pajak Mitra Dipotong ({{ \App\Models\Pemesanan::PAJAK_PERSEN }}%)</p>
            <p class="text-2xl font-bold font-mono tabular-nums text-[#14533C] mt-1" x-data="angkaNaik({{ $ringkasan['pajak'] }}, '', true)" x-text="tampil">@rupiah($ringkasan['pajak'])</p>
            <p class="text-[11px] text-slate-500 mt-1 tabular-nums">+ Biaya platform: @rupiah($ringkasan['biayaPlatform'])</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs text-slate-500">Siap Dicairkan ke Mitra</p>
            <p class="text-2xl font-bold font-mono tabular-nums text-amber-700 mt-1" x-data="angkaNaik({{ $ringkasan['siapCair'] }}, '', true)" x-text="tampil">@rupiah($ringkasan['siapCair'])</p>
            <p class="text-[11px] text-slate-500 mt-1">
                @if ($ringkasan['jumlahSiapCair'])
                    <a href="{{ route('admin.pemesanan', ['filter' => 'Siap Dicairkan']) }}" class="font-semibold text-amber-700 hover:underline">{{ $ringkasan['jumlahSiapCair'] }} pesanan menunggu dicairkan →</a>
                @else
                    Setelah layanan berstatus Selesai
                @endif
            </p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-xs text-slate-500">Butuh Persetujuan Admin</p>
            <p class="text-2xl font-bold font-mono tabular-nums text-slate-900 mt-1" x-data="angkaNaik({{ $antreanVerifikasi->count() + $ringkasan['tarifMenunggu'] }})" x-text="tampil">{{ $antreanVerifikasi->count() + $ringkasan['tarifMenunggu'] }}</p>
            <p class="text-[11px] text-slate-500 mt-1 tabular-nums">{{ $ringkasan['mitraTerverifikasi'] }}/{{ $ringkasan['totalMitra'] }} mitra terverifikasi</p>
        </div>
    </div>

    {{-- Grafik gaya shadcn --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 bg-white border border-slate-200 rounded-2xl p-5" data-muncul>
            <p class="text-sm font-bold text-slate-900">Arus Dana Escrow Admin &amp; Pajak Mitra ({{ \App\Models\Pemesanan::PAJAK_PERSEN }}%)</p>
            <p class="text-xs text-slate-500 mt-0.5">Perbandingan total pembayaran masuk ke Admin, hak bersih mitra, dan akumulasi pajak 6 bulan terakhir.</p>
            <div class="mt-4">
                <x-grafik-area :data="$trenBulanan" :seri="[
                    ['kunci' => 'escrow', 'nama' => 'Dana Masuk Admin', 'warna' => '#14533C', 'isi' => true],
                    ['kunci' => 'bersihMitra', 'nama' => 'Hak Bersih Mitra', 'warna' => '#2A9D8F', 'isi' => true],
                    ['kunci' => 'pajak', 'nama' => 'Pajak Mitra (5%)', 'warna' => '#D97706', 'isi' => false],
                ]" />
            </div>
        </div>

        <div class="lg:col-span-5 bg-white border border-slate-200 rounded-2xl p-5" data-muncul>
            <p class="text-sm font-bold text-slate-900">Nominal per Metode Pembayaran</p>
            <p class="text-xs text-slate-500 mt-0.5">Distribusi transaksi pelanggan masuk ke rekening Admin GoPet.</p>
            <div class="mt-4">
                @if (count($perMetode))
                    <x-grafik-batang :data="$perMetode" warna="#14533C" nama="Nominal Masuk" :lebar="420" :tinggi="300" />
                @else
                    <p class="py-16 text-center text-xs text-slate-500">Belum ada transaksi lunas.</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Antrean verifikasi & pengajuan tarif --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden self-start" data-muncul>
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <x-icon name="shield-check" class="w-4 h-4 text-[#14533C]" />
                    <h2 class="text-sm font-bold text-slate-900">Persetujuan Dokumen Mitra Baru</h2>
                </div>
                <span class="text-xs font-mono tabular-nums text-slate-500">{{ $antreanVerifikasi->count() }} menunggu</span>
            </div>

            @forelse ($antreanVerifikasi as $m)
                <div class="p-5 space-y-3 text-xs border-b border-slate-200/70 last:border-0">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <img src="{{ $m->foto_url }}" alt="{{ $m->nama }}" class="w-10 h-10 rounded-lg object-cover border border-slate-200 shrink-0">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900">{{ $m->nama }}</p>
                                <p class="text-slate-500 mt-0.5">{{ $m->jenis }} · {{ $m->lokasi_base ?: 'Lokasi belum diisi' }}</p>
                                <p class="text-slate-600 mt-1 font-mono">Berkas: {{ $m->dokumen_ref ?: '—' }}</p>
                            </div>
                        </div>
                        <span class="font-mono font-semibold text-slate-900 tabular-nums whitespace-nowrap">@rupiah($m->tarif)</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route('admin.mitra.verifikasi', $m) }}">
                            @csrf
                            <input type="hidden" name="keputusan" value="Terverifikasi">
                            <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#14533C] text-white font-semibold hover:bg-[#0F3F2E] cursor-pointer">
                                <x-icon name="check" class="w-3.5 h-3.5" /> <span>Setujui &amp; Verifikasi</span>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.mitra.verifikasi', $m) }}" onsubmit="return confirm('Tolak pendaftaran {{ addslashes($m->nama) }}?')">
                            @csrf
                            <input type="hidden" name="keputusan" value="Ditolak">
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50 cursor-pointer">Tolak</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-slate-500">Seluruh dokumen mitra saat ini telah ditinjau.</div>
            @endforelse
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden self-start" data-muncul>
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <x-icon name="badge-dollar" class="w-4 h-4 text-[#14533C]" />
                    <h2 class="text-sm font-bold text-slate-900">Pengajuan Tarif (Verifikasi Surat Klinik)</h2>
                </div>
                <span class="text-xs font-mono tabular-nums text-slate-500">{{ $ringkasan['tarifMenunggu'] }} menunggu</span>
            </div>

            <div class="divide-y divide-slate-200/70">
                @forelse ($pengajuanTarif as $t)
                    @include('admin.partials.kartu-tarif', ['t' => $t])
                @empty
                    <div class="p-8 text-center text-xs text-slate-500">Belum ada pengajuan perubahan tarif.</div>
                @endforelse
            </div>
            @if ($pengajuanTarif->count())
                <a href="{{ route('admin.mitra') }}#pengajuan-tarif" class="block px-5 py-3 border-t border-slate-200 text-center text-xs font-semibold text-[#14533C] hover:bg-slate-50">Lihat semua riwayat pengajuan →</a>
            @endif
        </div>
    </div>

    @include('admin.partials.modal-dokumen')
</div>
@endsection
