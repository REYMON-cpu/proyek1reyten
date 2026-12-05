{{-- Jendela "Verifikasi Dokumen Persetujuan Klinik". Halaman induk harus punya x-data { dok: null, catatan: '', galat: '' } --}}
<div x-show="dok" x-cloak x-transition.opacity.duration.150ms @keydown.escape.window="dok = null"
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" role="dialog" aria-modal="true">
    <div x-show="dok" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95 translate-y-3" x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         @click.outside="dok = null" class="bg-white border border-slate-200 rounded-2xl w-full max-w-lg max-h-[92vh] overflow-y-auto">
        <template x-if="dok">
            <div>
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between sticky top-0 bg-white">
                    <div class="flex items-center gap-2">
                        <x-icon name="file-check" class="w-4 h-4 text-[#14533C]" />
                        <h3 class="text-sm font-bold text-slate-900">Verifikasi Dokumen Persetujuan Klinik</h3>
                    </div>
                    <button type="button" @click="dok = null" class="p-1.5 text-slate-500 hover:text-slate-900 cursor-pointer" aria-label="Tutup">
                        <x-icon name="x" class="w-4 h-4" />
                    </button>
                </div>

                <div class="p-6 space-y-4 text-xs">
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2">
                        <div class="flex justify-between gap-4"><span class="text-slate-500 shrink-0">Mitra Pengaju</span><span class="font-bold text-slate-900 text-right" x-text="`${dok.nama} · ${dok.jenis}`"></span></div>
                        <div class="flex justify-between gap-4"><span class="text-slate-500 shrink-0">Klinik / Instansi Pengampu</span><span class="font-bold text-slate-900 text-right" x-text="dok.klinik"></span></div>
                        <div class="flex justify-between gap-4"><span class="text-slate-500 shrink-0">Nomor Surat Resmi</span><span class="font-mono font-semibold text-slate-900 text-right" x-text="dok.nomor"></span></div>
                        <div class="flex justify-between gap-4"><span class="text-slate-500 shrink-0">Nama File Lampiran</span><span class="font-mono text-slate-800 text-right break-all" x-text="dok.file + (dok.ukuran ? ` (${dok.ukuran})` : '')"></span></div>
                        <div class="flex justify-between gap-4"><span class="text-slate-500 shrink-0">Usulan Perubahan Tarif</span><span class="font-mono font-bold text-[#14533C] tabular-nums text-right" x-text="`${rupiah(dok.lama)} → ${rupiah(dok.baru)}`"></span></div>
                    </div>

                    {{-- Pratinjau file asli (gambar / PDF). Data contoh seeder tidak punya file → tampil ringkasan surat. --}}
                    <template x-if="dok.jenisFile === 'gambar'">
                        <div class="rounded-xl border border-slate-200 overflow-hidden max-h-72 bg-slate-100">
                            <img :src="dok.urlLihat" :alt="dok.file" class="w-full h-full object-contain">
                        </div>
                    </template>
                    <template x-if="dok.jenisFile === 'pdf'">
                        <iframe :src="dok.urlLihat" class="w-full h-72 rounded-xl border border-slate-200 bg-slate-100" title="Pratinjau surat"></iframe>
                    </template>
                    <template x-if="!dok.jenisFile">
                        <div class="p-5 rounded-xl border border-slate-200 bg-white space-y-2">
                            <p class="font-bold text-slate-900 uppercase tracking-wide text-[11px]">Surat Persetujuan Penyesuaian Tarif Mitra</p>
                            <p class="text-slate-600 leading-relaxed">
                                Dengan ini <strong x-text="dok.klinik"></strong> (Nomor: <span class="font-mono" x-text="dok.nomor"></span>) menyetujui
                                pengajuan penyesuaian tarif layanan atas nama <strong x-text="dok.nama"></strong> dari
                                <span x-text="rupiah(dok.lama)"></span> menjadi <span x-text="rupiah(dok.baru)"></span> untuk operasional GoPet Bandung.
                            </p>
                            <p class="text-[11px] text-slate-500 pt-1">Alasan tercantum: <span x-text="dok.alasan"></span></p>
                            <p class="text-[11px] text-amber-700">File asli tidak tersedia (data contoh). Pengajuan baru dari mitra akan menampilkan file aslinya di sini.</p>
                        </div>
                    </template>

                    <template x-if="dok.jenisFile">
                        <a :href="dok.urlUnduh" class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#14533C] hover:underline">
                            <x-icon name="download" class="w-3.5 h-3.5" /> Unduh dokumen asli
                        </a>
                    </template>

                    <template x-if="dok.status === 'Menunggu'">
                        <form method="POST" :action="dok.urlPutuskan" class="space-y-3 pt-1"
                              @submit="if ($event.submitter?.value === 'Ditolak' && !catatan.trim()) { $event.preventDefault(); galat = 'Tuliskan alasan penolakan supaya mitra tahu apa yang perlu diperbaiki.'; $refs.catatan.focus(); }">
                            @csrf
                            <div>
                                <label for="catatan-admin" class="block text-[11px] font-semibold text-slate-600 mb-1">Catatan untuk mitra <span class="font-normal text-slate-400">(wajib jika menolak)</span></label>
                                <textarea id="catatan-admin" x-ref="catatan" name="catatan_admin" x-model="catatan" rows="2" maxlength="500"
                                          placeholder="Contoh: Nomor surat tidak terbaca, mohon unggah ulang dengan cap klinik."
                                          class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]"></textarea>
                                <p x-show="galat" x-text="galat" class="text-[11px] text-red-600 mt-1"></p>
                            </div>
                            <div class="flex justify-end gap-2">
                                <button type="submit" name="keputusan" value="Ditolak" class="px-4 py-2 rounded-lg border border-slate-200 text-slate-700 font-semibold hover:bg-slate-50 cursor-pointer">Tolak Pengajuan</button>
                                <button type="submit" name="keputusan" value="Disetujui" class="px-4 py-2 rounded-lg bg-[#14533C] text-white font-semibold hover:bg-[#0F3F2E] cursor-pointer">Dokumen Valid · Setujui Tarif</button>
                            </div>
                        </form>
                    </template>
                    <template x-if="dok.status !== 'Menunggu'">
                        <p class="text-slate-600">Status: <strong x-text="dok.status"></strong><span x-show="dok.catatan"> · Catatan: <span x-text="dok.catatan"></span></span></p>
                    </template>
                </div>
            </div>
        </template>
    </div>
</div>
