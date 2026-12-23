{{-- Modal untuk: tolak pesanan, selesaikan kunjungan (+catatan), tulis catatan. Dipakai di dalam x-data="{ modal: ... }" --}}
@php $dokter = $mitra->isDokter(); @endphp
<div x-show="modal" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" role="dialog" aria-modal="true" @keydown.escape.window="modal = null">
    <form method="POST" :action="modal?.url" @click.outside="modal = null" class="bg-white border border-slate-200 rounded-2xl w-full max-w-lg p-6 space-y-4 max-h-[92vh] overflow-y-auto">
        @csrf
        <input type="hidden" name="_modal_jenis" :value="modal?.jenis">
        <input type="hidden" name="_modal_url" :value="modal?.url">
        <input type="hidden" name="_modal_judul" :value="modal?.judul">
        <input type="hidden" name="_modal_sub" :value="modal?.sub">

        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-900" x-text="modal?.judul"></h3>
                <p class="text-xs text-slate-500 mt-0.5" x-text="modal?.sub"></p>
            </div>
            <button type="button" @click="modal = null" aria-label="Tutup" class="p-1 text-slate-400 hover:text-slate-800 cursor-pointer">
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>

        {{-- Tolak --}}
        <template x-if="modal?.jenis === 'tolak'">
            <div class="space-y-4">
                <div>
                    <label for="tolak-alasan" class="block text-xs font-semibold text-slate-700 mb-1.5">Alasan penolakan (dibaca pemilik)</label>
                    <input id="tolak-alasan" type="text" name="alasan_batal" maxlength="255" placeholder="Contoh: Jadwal bentrok dengan operasi di klinik"
                           class="w-full px-3.5 py-2.5 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="modal = null" class="px-4 py-2 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-red-600 text-white text-xs font-semibold hover:bg-red-700 cursor-pointer">Ya, Tolak Pesanan</button>
                </div>
            </div>
        </template>

        {{-- Selesaikan / tulis catatan --}}
        <template x-if="modal?.jenis === 'selesai' || modal?.jenis === 'catatan'">
            <div class="space-y-4">
                <p x-show="modal?.jenis === 'selesai'" class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-900">
                    {{ $dokter ? 'Isi rekam medis' : 'Isi catatan harian' }} untuk menyelesaikan kunjungan. Pastikan pembayaran tunai sudah diterima sebelum menyelesaikan kunjungan tunai. Pembayaran online dicatat siap disalurkan oleh admin.
                </p>
                @if ($errors->catatan->any())
                    <div class="p-2.5 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">{{ $errors->catatan->first() }}</div>
                @endif
                <div>
                    <label for="cat-diagnosis" class="block text-xs font-semibold text-slate-700 mb-1">{{ $dokter ? 'Diagnosis / Temuan Klinis' : 'Kondisi & Aktivitas Hewan' }}</label>
                    <input id="cat-diagnosis" type="text" name="diagnosis" required maxlength="1000" value="{{ old('diagnosis') }}"
                           placeholder="{{ $dokter ? 'Contoh: Suhu normal 38.5°C, nafsu makan membaik' : 'Contoh: Aktif, lahap makan siang dan minum cukup' }}"
                           class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                </div>
                <div>
                    <label for="cat-tindakan" class="block text-xs font-semibold text-slate-700 mb-1">{{ $dokter ? 'Tindakan Medis / Resep' : 'Perawatan yang Dilakukan' }}</label>
                    <textarea id="cat-tindakan" name="tindakan" rows="2" required maxlength="1000"
                              placeholder="{{ $dokter ? 'Pemberian vitamin, vaksin booster, atau pembersihan telinga' : 'Pemberian makan 200gr, jalan sore 25 menit, pembersihan litter box' }}"
                              class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">{{ old('tindakan') }}</textarea>
                </div>
                <div>
                    <label for="cat-catatan" class="block text-xs font-semibold text-slate-700 mb-1">Catatan Lanjutan untuk Pemilik</label>
                    <textarea id="cat-catatan" name="catatan" rows="2" maxlength="1000" placeholder="Instruksi perawatan di rumah..."
                              class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">{{ old('catatan') }}</textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="modal = null" class="px-4 py-2 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E] cursor-pointer">
                        <x-icon name="plus" class="w-3.5 h-3.5" />
                        <span x-text="modal?.jenis === 'selesai' ? 'Simpan & Selesaikan Kunjungan' : 'Simpan {{ $dokter ? 'Rekam Medis' : 'Catatan Harian' }}'"></span>
                    </button>
                </div>
            </div>
        </template>
    </form>
</div>
