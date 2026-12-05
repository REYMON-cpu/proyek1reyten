{{-- Satu kartu pengajuan tarif. Butuh Alpine "dok" dari halaman (modal-dokumen). --}}
@php
    $m = $t->penyediaJasa;
    $infoDok = [
        'id' => $t->id,
        'nama' => $m->nama,
        'jenis' => $m->jenis,
        'klinik' => $t->asal_klinik ?: 'Pengajuan lama (Proyek 1)',
        'nomor' => $t->nomor_surat_klinik ?: '-',
        'file' => $t->namaFileDokumen() ?: '-',
        'ukuran' => $t->dokumen_ukuran,
        'lama' => $t->tarif_lama,
        'baru' => $t->tarif_baru,
        'alasan' => $t->alasan,
        'status' => $t->status,
        'catatan' => $t->catatan_admin,
        'tanggal' => $t->created_at?->translatedFormat('d M Y'),
        'jenisFile' => $t->dokumen_jenis,
        'urlLihat' => route('admin.tarif.dokumen', [$t, 'lihat' => 1]),
        'urlUnduh' => route('admin.tarif.dokumen', $t),
        'urlPutuskan' => route('admin.tarif.putuskan', $t),
    ];
@endphp
<div class="p-5 space-y-2.5 text-xs">
    <div class="flex items-start justify-between gap-2">
        <div>
            <p class="font-bold text-slate-900">{{ $m->nama }}</p>
            <p class="text-slate-500">{{ $m->jenis }} · {{ $t->created_at?->translatedFormat('d M Y') }}</p>
        </div>
        <div class="text-right font-mono tabular-nums whitespace-nowrap">
            <span class="text-slate-400 line-through mr-1.5">@rupiah($t->tarif_lama)</span>
            <span class="font-bold text-[#14533C]">@rupiah($t->tarif_baru)</span>
        </div>
    </div>

    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200/80 space-y-1">
        <div class="flex items-center gap-1.5 font-semibold text-slate-800">
            <x-icon name="building" class="w-3.5 h-3.5 text-[#14533C] shrink-0" />
            <span>{{ $t->asal_klinik ?: 'Pengajuan lama (Proyek 1)' }}</span>
        </div>
        <div class="text-[11px] text-slate-500 font-mono">No. Surat: {{ $t->nomor_surat_klinik ?: '-' }}</div>
    </div>

    <p class="text-slate-600 leading-relaxed">{{ $t->alasan }}</p>

    @if ($t->catatan_admin)
        <p class="text-slate-600"><span class="font-semibold">Catatan admin:</span> {{ $t->catatan_admin }}</p>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
        <button type="button" @click="dok = @js($infoDok); catatan = ''; galat = ''"
                class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#14533C] hover:underline cursor-pointer">
            <x-icon name="file-text" class="w-3.5 h-3.5" />
            <span>Periksa Surat ({{ $infoDok['file'] }}{{ $t->dokumen_ukuran ? ' · '.$t->dokumen_ukuran : '' }})</span>
        </button>

        @if ($t->status === 'Menunggu')
            <div class="flex items-center gap-2">
                <form method="POST" action="{{ route('admin.tarif.putuskan', $t) }}">
                    @csrf
                    <input type="hidden" name="keputusan" value="Disetujui">
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#14533C] text-white font-semibold hover:bg-[#0F3F2E] cursor-pointer">Setujui Tarif</button>
                </form>
                {{-- Menolak wajib menulis alasan → lewat jendela periksa surat --}}
                <button type="button" @click="dok = @js($infoDok); catatan = ''; galat = ''; $nextTick(() => $refs.catatan?.focus())"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50 cursor-pointer">Tolak</button>
            </div>
        @else
            <span class="font-semibold {{ $t->warnaStatus() }}">{{ $t->status }}</span>
        @endif
    </div>
</div>
