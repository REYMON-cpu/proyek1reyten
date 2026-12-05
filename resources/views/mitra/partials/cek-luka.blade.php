{{-- Label + jendela detail hasil Cek Luka yang dilampirkan pemilik pada pesanan ($p) --}}
@php
    $s = $p->skriningLuka;
    $warnaLabel = match ($s->urgensi) {
        'Darurat Klinik' => 'bg-red-50 border-red-200 text-red-800',
        'Perlu Home Visit Dokter' => 'bg-amber-50 border-amber-200 text-amber-800',
        default => 'bg-emerald-50 border-emerald-200 text-emerald-800',
    };
    $labelKeyakinan = collect(\App\Support\SistemPakar::OPSI_KEYAKINAN)->pluck('label', 'nilai')->mapWithKeys(fn ($l, $n) => [(string) (float) $n => $l]);
@endphp
<div x-data="{ buka: false }" class="inline-flex flex-wrap items-center gap-2">
    <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md border text-[11px] font-semibold {{ $warnaLabel }}">
        <x-icon name="stethoscope" class="w-3.5 h-3.5 shrink-0" />
        Hasil Cek Luka: {{ $s->label_hasil }} {{ $s->cf_persen }}% · {{ $s->urgensi }}
    </span>
    <button type="button" @click="buka = true" class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#14533C] hover:underline cursor-pointer">
        <x-icon name="{{ $s->foto ? 'image' : 'file-text' }}" class="w-3.5 h-3.5" /> {{ $s->foto ? 'Lihat Foto & Detail' : 'Lihat Detail' }}
    </button>

    <template x-teleport="body">
        <div x-show="buka" x-cloak x-transition.opacity.duration.150ms @keydown.escape.window="buka = false"
             class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/50 p-4" role="dialog" aria-modal="true">
            <div @click.outside="buka = false" class="bg-white border border-slate-200 rounded-2xl w-full max-w-lg max-h-[92vh] overflow-y-auto text-xs">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between sticky top-0 bg-white">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Hasil Cek Luka · {{ $s->nama_hewan }} ({{ $s->jenis_hewan }})</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $p->kode_booking }} · dikirim pemilik {{ $s->created_at?->translatedFormat('d M Y, H:i') }}</p>
                    </div>
                    <button type="button" @click="buka = false" class="p-1.5 text-slate-500 hover:text-slate-900 cursor-pointer" aria-label="Tutup"><x-icon name="x" class="w-4 h-4" /></button>
                </div>

                <div class="p-6 space-y-4">
                    @if ($s->foto)
                        <a href="{{ route('skrining.foto', $s) }}" target="_blank" rel="noopener" class="block rounded-xl border border-slate-200 overflow-hidden bg-slate-100">
                            <img src="{{ route('skrining.foto', $s) }}" alt="Foto luka {{ $s->nama_hewan }}" loading="lazy" class="w-full max-h-72 object-contain">
                        </a>
                        <p class="text-[11px] text-slate-500 -mt-2">Klik foto untuk membuka ukuran penuh.</p>
                    @else
                        <p class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-slate-500">Pemilik tidak melampirkan foto luka.</p>
                    @endif

                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-[11px] text-slate-500">Prediksi sistem pakar</p>
                            <p class="text-base font-bold text-slate-900">{{ $s->label_hasil }}</p>
                            <p class="font-mono text-[11px] text-slate-500">{{ \App\Support\SistemPakar::KATEGORI[$s->hasil_kategori]['nama_medis'] ?? '' }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[11px] text-slate-500">Keyakinan (CF)</p>
                            <p class="text-2xl font-bold font-mono tabular-nums text-[#14533C]">{{ $s->cf_persen }}%</p>
                        </div>
                    </div>

                    <p class="px-3 py-2 rounded-lg border font-semibold {{ $warnaLabel }}">Tingkat urgensi: {{ $s->urgensi }}</p>

                    <div class="space-y-1.5">
                        <p class="font-bold text-slate-900">Pola visual dipilih pemilik</p>
                        <p class="text-slate-700">{{ \App\Support\SistemPakar::KATEGORI[$s->pola_visual]['label'] ?? $s->pola_visual }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <p class="font-bold text-slate-900">Gejala yang dilaporkan</p>
                        @forelse ($s->jawaban as $kode => $nilai)
                            <div class="flex items-start justify-between gap-3">
                                <span class="text-slate-700"><span class="font-mono font-semibold text-[#14533C] mr-1">{{ $kode }}</span>{{ \App\Support\SistemPakar::GEJALA[$kode]['pertanyaan'] ?? '' }}</span>
                                <span class="shrink-0 font-semibold text-slate-900">{{ $labelKeyakinan[(string) (float) $nilai] ?? $nilai }}</span>
                            </div>
                        @empty
                            <p class="text-slate-500">Tidak ada gejala tambahan (hanya pola visual).</p>
                        @endforelse
                    </div>

                    <div class="space-y-1.5">
                        <p class="font-bold text-slate-900">Kemungkinan lain</p>
                        @foreach ($s->ranking as $i => $r)
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-slate-700"><span class="font-mono text-slate-400 mr-1">0{{ $i + 1 }}</span>{{ $r['label'] }}</span>
                                <span class="font-mono font-semibold tabular-nums text-slate-900">{{ $r['persen'] }}%</span>
                            </div>
                        @endforeach
                    </div>

                    <p class="text-[11px] text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">Ini skrining awal dari pemilik, bukan diagnosis. Pastikan dengan pemeriksaan langsung saat kunjungan.</p>
                </div>
            </div>
        </div>
    </template>
</div>
