@extends('layouts.mitra')

@section('judul', 'Ajukan Tarif Klinik')

@section('content')
@php
    $terverifikasi = $mitra->verifikasi === 'Terverifikasi';
    $bisaAjukan = $terverifikasi && ! $adaYangMenunggu;
@endphp
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <form method="POST" action="{{ route('mitra.tarif.ajukan') }}" enctype="multipart/form-data" x-data="{ namaFile: '', ukuranFile: '' }"
          class="lg:col-span-6 bg-white border border-slate-200 rounded-2xl p-5 space-y-4" data-muncul>
        @csrf
        <div class="pb-3 border-b border-slate-100 flex items-center justify-between gap-4">
            <div>
                <p class="text-xs text-slate-500">Tarif Resmi Aktif Saat Ini</p>
                <p class="text-2xl font-bold font-mono tabular-nums text-[#14533C] mt-0.5">@rupiah($mitra->tarif)</p>
            </div>
            <div class="text-right text-[11px] text-slate-500">
                <p>Potongan pajak Admin: 5%</p>
                <p class="font-mono tabular-nums text-slate-800 font-semibold">Netto/layanan: @rupiah(round($mitra->tarif * 0.95))</p>
            </div>
        </div>

        <div>
            <h2 class="text-sm font-bold text-slate-900">Ajukan Perubahan Tarif (Wajib Persetujuan Klinik)</h2>
            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                Penyesuaian tarif tidak dapat dilakukan sepihak. Anda wajib melampirkan
                <strong class="text-slate-900">Surat Persetujuan Resmi dari Klinik / Asosiasi Mitra</strong>
                sebelum Admin GoPet dapat menyetujui perubahan tarif.
            </p>
        </div>

        @if (! $terverifikasi)
            <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900">Pengajuan tarif dibuka setelah akun diverifikasi admin. Sebelum itu, tarif awal bisa diatur di menu <a href="{{ route('mitra.profil') }}" class="font-semibold underline">Profil Mitra</a>.</div>
        @elseif ($adaYangMenunggu)
            <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900">Masih ada pengajuan yang menunggu keputusan admin. Pengajuan baru bisa dikirim setelah pengajuan itu diproses.</div>
        @endif

        @if ($errors->any())
            <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700 space-y-0.5">
                @foreach ($errors->all() as $e) <p>{{ $e }}</p> @endforeach
            </div>
        @endif

        <fieldset @disabled(! $bisaAjukan) class="space-y-4 disabled:opacity-60">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="tarif-baru" class="block text-xs font-semibold text-slate-700 mb-1">Usulan Tarif Baru (Rp)</label>
                    <input id="tarif-baru" type="number" name="tarif_baru" min="50000" max="2000000" step="5000" required value="{{ old('tarif_baru', $mitra->tarif + 15000) }}"
                           class="w-full px-3 py-2 text-xs font-mono tabular-nums border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                </div>
                <div>
                    <label for="no-surat" class="block text-xs font-semibold text-slate-700 mb-1">Nomor Surat Persetujuan Klinik</label>
                    <input id="no-surat" type="text" name="nomor_surat_klinik" required maxlength="100" value="{{ old('nomor_surat_klinik') }}" placeholder="Contoh: SK-VET/BDG/2026/204"
                           class="w-full px-3 py-2 text-xs font-mono border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                </div>
            </div>

            <div>
                <label for="asal-klinik" class="block text-xs font-semibold text-slate-700 mb-1">Nama Klinik / Instansi Pemberi Persetujuan</label>
                <div class="relative">
                    <span class="absolute left-3 top-2.5"><x-icon name="building" class="w-4 h-4 text-slate-400" /></span>
                    <input id="asal-klinik" type="text" name="asal_klinik" required maxlength="150" value="{{ old('asal_klinik', $mitra->nama_klinik) }}" placeholder="Contoh: Klinik Hewan Sukasari VetCare Bandung"
                           class="w-full pl-9 pr-3 py-2 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                </div>
            </div>

            <div>
                <span class="block text-xs font-semibold text-slate-700 mb-1">Unggah Surat Persetujuan Klinik (Wajib PDF / JPG / PNG, maks. 5 MB)</span>
                <label class="mt-1 flex flex-col items-center justify-center gap-1.5 border border-dashed border-slate-300 rounded-xl p-4 bg-slate-50/70 hover:bg-slate-50 hover:border-[#14533C] transition-colors cursor-pointer text-center">
                    <input type="file" name="dokumen" accept=".pdf,.jpg,.jpeg,.png" required class="sr-only"
                           @change="const f = $event.target.files[0]; namaFile = f ? f.name : ''; ukuranFile = f ? (f.size >= 1048576 ? (f.size / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(f.size / 1024)) + ' KB') : ''">
                    <template x-if="namaFile">
                        <div class="flex flex-col items-center gap-1">
                            <x-icon name="file-check" class="w-5 h-5 text-[#14533C]" />
                            <span class="text-xs font-semibold text-slate-900" x-text="namaFile"></span>
                            <span class="text-[11px] text-emerald-700" x-text="`Terlampir (${ukuranFile}) · Klik untuk mengganti file`"></span>
                        </div>
                    </template>
                    <template x-if="!namaFile">
                        <div class="flex flex-col items-center gap-1">
                            <x-icon name="upload" class="w-5 h-5 text-slate-400" />
                            <span class="text-xs font-semibold text-slate-700">Pilih file Surat Persetujuan Klinik bertanda tangan / cap resmi</span>
                            <span class="text-[11px] text-slate-500">Format PDF, JPG, atau PNG (wajib diunggah sebelum kirim)</span>
                        </div>
                    </template>
                </label>
            </div>

            <div>
                <label for="alasan-tarif" class="block text-xs font-semibold text-slate-700 mb-1">Alasan &amp; Dasar Penyesuaian Tarif</label>
                <textarea id="alasan-tarif" name="alasan" rows="3" required maxlength="1000" placeholder="Jelaskan dasar penyesuaian tarif sesuai ketentuan klinik pengampu..."
                          class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">{{ old('alasan') }}</textarea>
            </div>

            <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 py-2.5 px-4 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E] cursor-pointer disabled:cursor-not-allowed">
                <x-icon name="send" class="w-3.5 h-3.5" />
                <span>Kirim Pengajuan &amp; Dokumen Klinik ke Admin</span>
            </button>
        </fieldset>
    </form>

    <div class="lg:col-span-6 bg-white border border-slate-200 rounded-2xl overflow-hidden" data-muncul="0.08">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="text-sm font-bold text-slate-900">Riwayat Pengajuan Tarif Anda</h2>
        </div>
        @forelse ($riwayatPengajuan as $t)
            <div class="p-5 space-y-2 text-xs border-b border-slate-200/70 last:border-b-0">
                <div class="flex items-center justify-between gap-2">
                    <div class="font-mono tabular-nums font-bold text-slate-900">@rupiah($t->tarif_lama) → @rupiah($t->tarif_baru)</div>
                    <span class="font-semibold {{ $t->warnaStatus() }}">{{ $t->status }}</span>
                </div>
                <div class="text-slate-700 font-medium">{{ $t->asal_klinik ?: 'Pengajuan lama (Proyek 1)' }} · <span class="font-mono">{{ $t->nomor_surat_klinik ?: '-' }}</span></div>
                <p class="text-slate-600 leading-relaxed">{{ $t->alasan }}</p>
                @if ($t->catatan_admin)
                    <p class="text-slate-600"><span class="font-semibold">Catatan admin:</span> {{ $t->catatan_admin }}</p>
                @endif
                <p class="text-[11px] text-slate-400 flex flex-wrap items-center gap-1.5">
                    <a href="{{ route('mitra.tarif.dokumen', $t) }}" class="inline-flex items-center gap-1 text-[#14533C] font-semibold hover:underline">
                        <x-icon name="download" class="w-3 h-3" />
                        {{ $t->namaFileDokumen() ?: 'Dokumen klinik' }}
                    </a>
                    <span>{{ $t->dokumen_ukuran ? '('.$t->dokumen_ukuran.')' : '' }} · {{ $t->created_at?->translatedFormat('d M Y') }}</span>
                </p>
            </div>
        @empty
            <div class="p-8 text-center text-xs text-slate-500">Belum ada riwayat pengajuan penyesuaian tarif.</div>
        @endforelse
    </div>
</div>
@endsection
