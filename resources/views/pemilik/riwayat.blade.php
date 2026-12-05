@extends('layouts.app')

@section('title', 'Riwayat & Anabul — GoPet')

@section('content')
@php
    // Buka ulang modal ulasan kalau validasinya gagal
    $modalAwal = null;
    if ($errors->ulasan->any() && old('_pemesanan_ulas')) {
        $pGagal = $pesanan->firstWhere('id', (int) old('_pemesanan_ulas'));
        if ($pGagal) {
            $modalAwal = ['jenis' => 'ulas', 'url' => route('pesanan.ulasan', $pGagal), 'id' => $pGagal->id, 'judul' => 'Beri Ulasan untuk '.$pGagal->penyediaJasa->nama, 'sub' => 'Layanan: '.$pGagal->layanan->nama_layanan.' untuk '.$pGagal->hewan->nama_hewan];
        }
    }
    $tabAktif = $errors->hewan->any() ? 'anabul' : $tab;
@endphp

<section x-data="riwayat(@js($tabAktif), @js($modalAwal))" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    {{-- Judul --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold text-[#14533C]">Arsip Layanan &amp; Kesehatan</p>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight mt-1">Riwayat, Rekam Medis &amp; Anabul</h1>
            <p class="text-sm text-slate-600 mt-1">Pantau seluruh transaksi pembayaran, catatan diagnosis dokter, dan profil hewan peliharaan Anda.</p>
        </div>
        <a href="{{ route('pesan.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E] whitespace-nowrap self-start sm:self-auto">
            <x-icon name="plus" class="w-4 h-4" />
            <span>Pesan Layanan Baru</span>
        </a>
    </div>

    {{-- Tab + pencarian --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-2 border-b border-slate-200">
        <div class="inline-flex items-center gap-1 p-1 bg-slate-100 rounded-lg self-start">
            @foreach (['pesanan' => 'Riwayat & Pembayaran ('.$pesanan->count().')', 'medis' => 'Rekam Medis ('.$rekamMedis->count().')', 'anabul' => 'Anabul Saya ('.$hewan->count().')'] as $kode => $label)
                <button type="button" @click="tab = '{{ $kode }}'; cari = ''"
                        :class="tab === '{{ $kode }}' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                        class="px-3.5 py-1.5 text-xs font-semibold rounded-md transition-colors whitespace-nowrap cursor-pointer">{{ $label }}</button>
            @endforeach
        </div>

        <div x-show="tab !== 'anabul'" class="flex flex-wrap items-center gap-2.5">
            <div class="relative">
                <span class="absolute left-3 top-2.5"><x-icon name="search" class="w-4 h-4 text-slate-400" /></span>
                <input type="text" x-model="cari" placeholder="Cari kode, anabul, atau dokter..."
                       class="pl-9 pr-3 py-2 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C] w-56">
            </div>
            <div x-show="tab === 'pesanan'" class="inline-flex items-center gap-1 p-1 bg-slate-100 rounded-lg">
                @foreach (['Semua', 'Aktif', 'Selesai', 'Dibatalkan'] as $st)
                    <button type="button" @click="filterStatus = '{{ $st }}'"
                            :class="filterStatus === '{{ $st }}' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-2.5 py-1 text-xs font-medium rounded-md cursor-pointer">{{ $st }}</button>
                @endforeach
            </div>
            <select x-show="tab === 'medis'" x-model="filterHewan"
                    class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                <option value="Semua">Semua Anabul</option>
                @foreach ($hewan as $h)
                    <option value="{{ $h->nama_hewan }}">{{ $h->nama_hewan }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- ===================== TAB 1: PESANAN ===================== --}}
    <div x-show="tab === 'pesanan'" data-tab-panel="pesanan" class="space-y-5">
        @if ($grafik->isNotEmpty())
            @php
                $dataBatang = $grafik->map(fn ($g) => [
                    'label' => $g->hewan->nama_hewan.' ('.substr($g->kode_booking, -3).')',
                    'nilai' => $g->total_bayar,
                    'ket' => $g->kode_booking.' · '.$g->penyediaJasa->nama,
                ])->values()->all();
                $dataDonat = [
                    ['label' => 'Dokter Hewan', 'nilai' => $totalDokter, 'warna' => '#14533C'],
                    ['label' => 'Pet Sitter', 'nilai' => $totalSitter, 'warna' => '#D97706'],
                ];
            @endphp
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5" data-muncul-grup>
                <div class="lg:col-span-7 bg-white border border-slate-200 rounded-2xl p-5">
                    <p class="text-sm font-bold text-slate-900">Riwayat Biaya Perawatan per Kunjungan</p>
                    <p class="text-xs text-slate-500 mt-0.5">Total pembayaran transaksi anabul yang tercatat di GoPet.</p>
                    <div class="mt-4">
                        <x-grafik-batang :data="$dataBatang" />
                    </div>
                </div>

                <div class="lg:col-span-5 bg-white border border-slate-200 rounded-2xl p-5 flex flex-col">
                    <p class="text-sm font-bold text-slate-900">Proporsi Layanan Anabul</p>
                    <p class="text-xs text-slate-500 mt-0.5">Perbandingan Dokter Hewan vs Pet Sitter.</p>
                    <div class="flex-1 flex items-center justify-center mt-4">
                        <x-grafik-donat :segmen="$dataDonat" judul-tengah="Total Biaya" />
                    </div>
                </div>
            </div>
        @endif

        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
            @if ($pesanan->isEmpty())
                <div class="p-10 text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada riwayat pemesanan.</p>
                    <p class="text-xs text-slate-500 mt-1">Buat pemesanan kunjungan pertama Anda lewat tombol "Pesan Layanan Baru".</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold text-slate-500">
                                <th class="py-3 px-4">Kode &amp; Tanggal</th>
                                <th class="py-3 px-4">Layanan &amp; Penyedia</th>
                                <th class="py-3 px-4">Anabul</th>
                                <th class="py-3 px-4">Pembayaran</th>
                                <th class="py-3 px-4 text-right">Total</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/70 text-xs">
                            @foreach ($pesanan as $p)
                                @php $teks = strtolower($p->kode_booking.' '.$p->hewan->nama_hewan.' '.$p->penyediaJasa->nama.' '.$p->layanan->nama_layanan); @endphp
                                <tr x-show="cocokPesanan(@js($p->status), @js($teks))" class="hover:bg-slate-50/60 transition-colors">
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <div class="font-mono font-semibold text-slate-900 tabular-nums">{{ $p->kode_booking }}</div>
                                        <div class="text-slate-500 mt-0.5 tabular-nums">{{ $p->tanggal->translatedFormat('d M Y') }} · {{ $p->jam }}</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-slate-900">{{ $p->penyediaJasa->nama }}</div>
                                        <div class="text-slate-500 mt-0.5">{{ $p->layanan->nama_layanan }}</div>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <div class="font-medium text-slate-900">{{ $p->hewan->nama_hewan }}</div>
                                        <div class="text-slate-500 mt-0.5">{{ $p->hewan->jenis }}</div>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <div class="font-medium text-slate-900">{{ $p->metode_pembayaran }}</div>
                                        <div class="mt-0.5 font-medium {{ $p->warnaPembayaran() }}">{{ $p->status_pembayaran }}</div>
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-mono font-semibold text-slate-900 tabular-nums whitespace-nowrap">@rupiah($p->total_bayar)</td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span class="font-semibold {{ $p->warnaStatus() }}">{{ $p->status }}</span>
                                        @if ($p->status === 'Dibatalkan' && $p->alasan_batal)
                                            <div class="text-[11px] text-slate-400 mt-0.5 max-w-[12rem] whitespace-normal">{{ $p->alasan_batal }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-1.5">
                                        @if ($p->isAktif() && $p->status !== 'Menunggu Konfirmasi')
                                            <a href="{{ route('gps') }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md bg-[#14533C] text-white font-semibold hover:bg-[#0F3F2E]">
                                                <x-icon name="navigation" class="w-3 h-3" />
                                                <span>Lacak</span>
                                            </a>
                                        @endif
                                        @if ($p->menungguBayarOnline())
                                            <a href="{{ route('pesanan.bayar', $p) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md bg-[#14533C] text-white font-semibold hover:bg-[#0F3F2E]">
                                                <x-icon name="credit-card" class="w-3 h-3" />
                                                <span>Bayar Sekarang</span>
                                            </a>
                                            <a href="{{ route('pesanan.bayar.cek', $p) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md border border-slate-200 text-slate-700 font-semibold hover:bg-slate-50">
                                                <span>Cek Status</span>
                                            </a>
                                        @endif
                                        <a href="{{ route('pesanan.invoice', $p) }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md border border-slate-200 text-slate-700 font-semibold hover:bg-slate-50">
                                            <x-icon name="file-text" class="w-3 h-3" />
                                            <span>Invoice</span>
                                        </a>
                                        @if ($p->bisaDiulas())
                                            <button type="button"
                                                    @click="bukaModal({ jenis: 'ulas', id: {{ $p->id }}, url: @js(route('pesanan.ulasan', $p)), judul: @js('Beri Ulasan untuk '.$p->penyediaJasa->nama), sub: @js('Layanan: '.$p->layanan->nama_layanan.' untuk '.$p->hewan->nama_hewan) })"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md border border-amber-300 bg-amber-50 text-amber-800 font-semibold hover:bg-amber-100 cursor-pointer">
                                                <x-icon name="star" class="w-3 h-3" />
                                                <span>Ulas</span>
                                            </button>
                                        @endif
                                        @if ($p->bisaDibatalkan())
                                            <button type="button"
                                                    @click="bukaModal({ jenis: 'batal', url: @js(route('pesanan.batal', $p)), judul: @js('Batalkan pesanan '.$p->kode_booking.'?'), sub: @js($p->status_pembayaran === 'Lunas' ? 'Dana Rp '.number_format($p->total_bayar, 0, ',', '.').' akan dikembalikan ke '.$p->metode_pembayaran.'.' : 'Pesanan ini belum dibayar, jadi tidak ada dana yang perlu dikembalikan.') })"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md border border-red-200 text-red-700 font-semibold hover:bg-red-50 cursor-pointer">
                                                <x-icon name="ban" class="w-3 h-3" />
                                                <span>Batal</span>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- ===================== TAB 2: REKAM MEDIS ===================== --}}
    <div x-show="tab === 'medis'" x-cloak data-tab-panel="medis" class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
        @if ($rekamMedis->isEmpty())
            <div class="p-10 text-center">
                <p class="text-sm font-semibold text-slate-700">Belum ada catatan rekam medis.</p>
                <p class="text-xs text-slate-500 mt-1">Catatan akan muncul setelah dokter atau sitter menyelesaikan kunjungan.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold text-slate-500">
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Anabul</th>
                            <th class="py-3 px-4">Pemeriksa / Pengasuh</th>
                            <th class="py-3 px-4">Diagnosis / Kondisi</th>
                            <th class="py-3 px-4">Tindakan &amp; Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/70 text-xs">
                        @foreach ($rekamMedis as $r)
                            @php $teks = strtolower($r->diagnosis.' '.$r->tindakan.' '.($r->penyediaJasa?->nama ?? '').' '.$r->nama_anabul); @endphp
                            <tr x-show="cocokMedis(@js($r->nama_anabul), @js($teks))" class="hover:bg-slate-50/60 align-top">
                                <td class="py-3.5 px-4 whitespace-nowrap font-mono tabular-nums text-slate-700">
                                    <div>{{ $r->tanggal?->translatedFormat('d M Y') ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-400 mt-0.5">{{ $r->tipe }}</div>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="font-semibold text-slate-900">{{ $r->nama_anabul }}</div>
                                    <div class="text-slate-500 mt-0.5">{{ $r->ras_anabul }}</div>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="font-semibold text-slate-900">{{ $r->penyediaJasa?->nama ?? '-' }}</div>
                                    <div class="text-slate-500 mt-0.5">{{ $r->jenis_layanan }}</div>
                                </td>
                                <td class="py-3.5 px-4 text-slate-800 max-w-xs">{{ $r->diagnosis }}</td>
                                <td class="py-3.5 px-4 max-w-sm">
                                    <div class="font-medium text-slate-900">{{ $r->tindakan }}</div>
                                    <div class="text-slate-500 mt-1 leading-relaxed">{{ $r->catatan }}</div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- ===================== TAB 3: ANABUL ===================== --}}
    @php
        $editGagal = $errors->hewan->any() ? (int) old('_edit_id') : 0;
        $tambahGagal = $errors->hewan->any() && ! old('_edit_id');
    @endphp
    <div x-show="tab === 'anabul'" x-cloak data-tab-panel="anabul" x-data="{ formTambah: @js($tambahGagal), edit: @js($editGagal ?: null) }" class="space-y-4">
        <div class="flex items-center justify-between gap-3">
            <p class="text-xs text-slate-600">Data hewan peliharaan tersimpan otomatis untuk mempercepat pemesanan layanan.</p>
            <button type="button" @click="formTambah = !formTambah"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-800 hover:bg-slate-50 cursor-pointer whitespace-nowrap">
                <x-icon name="plus" class="w-3.5 h-3.5" />
                <span x-text="formTambah ? 'Tutup Form' : 'Tambah Anabul'"></span>
            </button>
        </div>

        @if ($tambahGagal)
            <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">{{ $errors->hewan->first() }}</div>
        @endif

        <form x-show="formTambah" x-cloak method="POST" action="{{ route('hewan.store') }}" class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
            @csrf
            <h3 class="text-sm font-bold text-slate-900">Tambah Profil Anabul Baru</h3>
            @include('pemilik.partials.form-hewan', ['h' => null, 'pakaiOld' => $tambahGagal])
            <div class="flex justify-end">
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E] cursor-pointer">Simpan Data Anabul</button>
            </div>
        </form>

        @if ($hewan->isEmpty())
            <div class="bg-white border border-slate-200 rounded-2xl p-10 text-center text-sm font-semibold text-slate-700">
                Belum ada profil anabul. Klik "Tambah Anabul" untuk mulai.
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4" data-muncul-grup>
            @foreach ($hewan as $h)
                @php $adaRiwayat = $h->pemesanan_count > 0 || $h->rekam_medis_count > 0; @endphp
                <div class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col justify-between gap-4">
                    {{-- Tampilan kartu --}}
                    <div x-show="edit !== {{ $h->id }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-lg bg-[#14533C]/10 text-[#14533C] flex items-center justify-center shrink-0">
                                    <x-icon name="paw-print" class="w-4 h-4" />
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-slate-900">{{ $h->nama_hewan }}</h3>
                                    <p class="text-xs text-slate-500">{{ $h->jenis }} · {{ $h->ras }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-0.5">
                                <button type="button" @click="edit = {{ $h->id }}" aria-label="Ubah {{ $h->nama_hewan }}"
                                        class="p-1.5 text-slate-400 hover:text-[#14533C] rounded-md cursor-pointer">
                                    <x-icon name="pencil" class="w-4 h-4" />
                                </button>
                                @if ($adaRiwayat)
                                    <span title="Tidak bisa dihapus karena sudah punya riwayat pesanan / rekam medis" class="p-1.5 text-slate-200 cursor-not-allowed">
                                        <x-icon name="trash" class="w-4 h-4" />
                                    </span>
                                @else
                                    <form method="POST" action="{{ route('hewan.destroy', $h) }}" onsubmit="return confirm(@js('Hapus profil '.$h->nama_hewan.'?'))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Hapus {{ $h->nama_hewan }}" class="p-1.5 text-slate-400 hover:text-red-600 rounded-md cursor-pointer">
                                            <x-icon name="trash" class="w-4 h-4" />
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-t border-slate-100 space-y-1.5 text-xs">
                            <div class="flex justify-between">
                                <span class="text-slate-500">Usia</span>
                                <span class="font-medium text-slate-900 tabular-nums">{{ $h->umur }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Berat Badan</span>
                                <span class="font-mono font-medium text-slate-900 tabular-nums">{{ $h->berat_kg ? rtrim(rtrim(number_format($h->berat_kg, 2, '.', ''), '0'), '.').' kg' : '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Riwayat</span>
                                <span class="font-medium text-slate-900 tabular-nums">{{ $h->pemesanan_count }} kunjungan · {{ $h->rekam_medis_count }} catatan</span>
                            </div>
                            <p class="text-slate-600 pt-2 leading-relaxed">{{ $h->riwayat_penyakit }}</p>
                        </div>
                    </div>

                    {{-- Form ubah --}}
                    <form x-show="edit === {{ $h->id }}" x-cloak method="POST" action="{{ route('hewan.update', $h) }}" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_edit_id" value="{{ $h->id }}">
                        <h3 class="text-sm font-bold text-slate-900">Ubah Profil {{ $h->nama_hewan }}</h3>
                        @if ($editGagal === $h->id)
                            <div class="p-2.5 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">{{ $errors->hewan->first() }}</div>
                        @endif
                        @include('pemilik.partials.form-hewan', ['h' => $h, 'pakaiOld' => $editGagal === $h->id, 'ringkas' => true])
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="edit = null" class="px-3 py-2 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E] cursor-pointer">Simpan</button>
                        </div>
                    </form>

                    <a x-show="edit !== {{ $h->id }}" href="{{ route('pesan.create', ['hewan' => $h->id]) }}"
                       class="w-full text-center py-2 px-3 rounded-lg border border-slate-200 text-xs font-semibold text-slate-800 hover:border-[#14533C] hover:text-[#14533C] transition-colors">
                        Pesan Layanan untuk {{ $h->nama_hewan }}
                    </a>
                </div>
            @endforeach
        </div>
    </div>

    {{-- ===================== MODAL ULASAN / BATAL ===================== --}}
    <div x-show="modal" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" role="dialog" aria-modal="true" @keydown.escape.window="modal = null">
        <form method="POST" :action="modal?.url" @click.outside="modal = null" class="bg-white border border-slate-200 rounded-2xl w-full max-w-md p-6 space-y-4">
            @csrf
            <div class="flex items-center justify-between gap-3">
                <h3 class="text-base font-bold text-slate-900" x-text="modal?.judul"></h3>
                <button type="button" @click="modal = null" aria-label="Tutup" class="p-1 text-slate-400 hover:text-slate-800 cursor-pointer">
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            </div>
            <p class="text-xs text-slate-500" x-text="modal?.sub"></p>

            {{-- Isi modal ulasan --}}
            <template x-if="modal?.jenis === 'ulas'">
                <div class="space-y-4">
                    <input type="hidden" name="_pemesanan_ulas" :value="modal.id">
                    <input type="hidden" name="rating" :value="rating">
                    @if ($errors->ulasan->any())
                        <div class="p-2.5 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">{{ $errors->ulasan->first() }}</div>
                    @endif
                    <div>
                        <span class="block text-xs font-semibold text-slate-700 mb-2">Rating Kepuasan</span>
                        <div class="flex items-center gap-1.5">
                            @for ($n = 1; $n <= 5; $n++)
                                <button type="button" @click="rating = {{ $n }}" class="p-1 cursor-pointer" aria-label="{{ $n }} bintang">
                                    <span :class="rating >= {{ $n }} ? 'text-amber-400 [&_svg]:fill-amber-400' : 'text-slate-300'">
                                        <x-icon name="star" class="w-6 h-6" />
                                    </span>
                                </button>
                            @endfor
                        </div>
                    </div>
                    <div>
                        <label for="ulas-isi" class="block text-xs font-semibold text-slate-700 mb-1.5">Cerita Pengalaman Anda</label>
                        <textarea id="ulas-isi" name="pengalaman" rows="3" required maxlength="1000" placeholder="Bagaimana penanganan dokter atau pet sitter saat kunjungan?"
                                  class="w-full px-3.5 py-2.5 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">{{ old('pengalaman') }}</textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="modal = null" class="px-4 py-2 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E] cursor-pointer">Kirim Ulasan</button>
                    </div>
                </div>
            </template>

            {{-- Isi modal batal --}}
            <template x-if="modal?.jenis === 'batal'">
                <div class="space-y-4">
                    <div>
                        <label for="batal-alasan" class="block text-xs font-semibold text-slate-700 mb-1.5">Alasan Pembatalan (opsional)</label>
                        <input id="batal-alasan" type="text" name="alasan_batal" maxlength="255" placeholder="Contoh: Jadwal berubah"
                               class="w-full px-3.5 py-2.5 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="modal = null" class="px-4 py-2 text-xs font-semibold text-slate-600 cursor-pointer">Tidak Jadi</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-red-600 text-white text-xs font-semibold hover:bg-red-700 cursor-pointer">Ya, Batalkan Pesanan</button>
                    </div>
                </div>
            </template>
        </form>
    </div>
</section>
@endsection
