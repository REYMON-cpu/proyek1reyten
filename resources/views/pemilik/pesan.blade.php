@extends('layouts.app')

@section('title', 'Pesan Kunjungan Rumah — GoPet')

@section('content')
@php
    // Kembali ke langkah yang error kalau validasi server gagal
    $kunciLangkah2 = ['tanggal', 'jam', 'alamat', 'patokan', 'keluhan'];
    $stepAwal = 1;
    if ($errors->any()) {
        $stepAwal = collect($errors->keys())->contains(fn ($k) => in_array($k, $kunciLangkah2, true)) ? 2 : 1;
        if ($errors->has('metode_pembayaran')) {
            $stepAwal = 3;
        }
    }

    $cfg = [
        'mitra' => $mitraJs,
        'layanan' => $layananJs,
        'lokasi' => $lokasi,
        'hewan' => $hewan->map(fn ($h) => ['id' => $h->id, 'nama' => $h->nama_hewan, 'jenis' => $h->jenis])->values()->all(),
        'biayaPlatform' => \App\Models\Pemesanan::BIAYA_PLATFORM,
        'stepAwal' => $stepAwal,
        'nilai' => [
            'lokasi' => (int) old('lokasi', $awal['lokasi']),
            'kategori' => $awal['kategori'],
            'mitra' => old('penyedia_jasa_id') ? (int) old('penyedia_jasa_id') : $awal['mitra'],
            'layanan' => old('layanan_id') ? (int) old('layanan_id') : null,
            'hewanMode' => old('hewan_mode', $hewan->isEmpty() ? 'baru' : 'pilih'),
            'hewan' => old('hewan_id') ? (int) old('hewan_id') : $awal['hewan'],
            'baru' => [
                'nama_hewan' => old('hewan_baru.nama_hewan', ''),
                'jenis' => old('hewan_baru.jenis', 'Kucing'),
                'ras' => old('hewan_baru.ras', ''),
                'umur' => old('hewan_baru.umur', ''),
                'berat_kg' => old('hewan_baru.berat_kg', ''),
                'riwayat_penyakit' => old('hewan_baru.riwayat_penyakit', ''),
            ],
            'tanggal' => old('tanggal', now()->addDay()->toDateString()),
            'jam' => old('jam', '10:00 WIB'),
            'alamat' => old('alamat', ''),
            'patokan' => old('patokan', ''),
            'keluhan' => old('keluhan', $awal['keluhan'] ?? ''),
            'metode' => old('metode_pembayaran', 'QRIS'),
        ],
    ];
@endphp

<section class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <form method="POST" action="{{ route('pesan.store') }}" x-data="checkout(@js($cfg))" @submit="mengirim = true"
          class="bg-white border border-slate-200 rounded-2xl overflow-hidden scroll-mt-24">
        @csrf
        <input type="hidden" name="lokasi" :value="lokasiIdx">
        <input type="hidden" name="penyedia_jasa_id" :value="mitraId">
        <input type="hidden" name="layanan_id" :value="layananId">
        <input type="hidden" name="hewan_mode" :value="hewanMode">
        <input type="hidden" name="hewan_id" :value="hewanMode === 'pilih' ? hewanId : ''">
        <input type="hidden" name="metode_pembayaran" :value="metode">
        @php $idSkrining = old('skrining_luka_id', $skrining?->id ?? null); @endphp
        @if ($idSkrining)
            <input type="hidden" name="skrining_luka_id" value="{{ $idSkrining }}">
        @endif

        {{-- Judul --}}
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between gap-4">
            <div>
                <h1 class="text-lg font-bold text-slate-900">Pemesanan &amp; Pembayaran Layanan</h1>
                <p class="text-xs text-slate-500 mt-0.5" x-show="mitra" x-text="mitra ? `${mitra.nama} · ${mitra.jenis} · ${rupiah(mitra.tarif)}` : ''"></p>
            </div>
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('beranda') }}" aria-label="Tutup"
               class="w-9 h-9 rounded-lg flex items-center justify-center text-slate-500 hover:bg-slate-100">
                <x-icon name="x" class="w-5 h-5" />
            </a>
        </div>

        {{-- Indikator langkah --}}
        <div class="px-6 py-3 bg-slate-50 border-b border-slate-200 flex items-center gap-4 text-xs font-medium overflow-x-auto">
            @foreach ([1 => '01. Lokasi, Mitra & Anabul', 2 => '02. Jadwal & Keluhan', 3 => '03. Pembayaran'] as $n => $label)
                <div class="flex items-center gap-2 whitespace-nowrap"
                     :class="step === {{ $n }} ? 'text-[#14533C] font-semibold' : (step > {{ $n }} ? 'text-slate-700' : 'text-slate-400')">
                    <span>{{ $label }}</span>
                    @if ($n < 3) <span class="text-slate-300">/</span> @endif
                </div>
            @endforeach
        </div>

        <div class="p-6 space-y-5">
            {{-- Pesan error dari server --}}
            @if ($errors->any())
                <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700 space-y-1">
                    @foreach ($errors->all() as $pesanError)
                        <p>{{ $pesanError }}</p>
                    @endforeach
                </div>
            @endif
            {{-- Pesan error dari pengecekan di browser --}}
            <div x-show="galat" x-cloak class="p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700" x-text="galat"></div>

            {{-- ================= LANGKAH 1 ================= --}}
            <div x-show="step === 1" data-langkah="1" class="space-y-5">
                <div>
                    <label for="pesan-lokasi" class="block text-xs font-semibold text-slate-700 mb-1.5">Lokasi Rumah di Bandung (Penentu Jarak Peta)</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-3"><x-icon name="map-pin" class="w-4 h-4 text-[#14533C]" /></span>
                        <select id="pesan-lokasi" x-model.number="lokasiIdx" @change="gantiLokasi()"
                                class="w-full pl-10 pr-3.5 py-2.5 text-sm border border-slate-200 rounded-lg bg-white focus:outline-none focus:border-[#14533C]">
                            @foreach ($lokasi as $i => $l)
                                <option value="{{ $i }}">{{ $l['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-700">Pilih Dokter / Pet Sitter (Urut Terdekat dari Lokasi Anda)</span>
                        <div class="inline-flex p-0.5 bg-slate-100 rounded-lg text-[11px] font-semibold">
                            @foreach (['Dokter Hewan', 'Pet Sitter'] as $kat)
                                <button type="button" @click="gantiKategori('{{ $kat }}')"
                                        :class="kategori === '{{ $kat }}' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                        class="px-2.5 py-1 rounded-md cursor-pointer transition-colors">{{ $kat }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-2 max-h-56 overflow-y-auto pr-1">
                        <template x-for="(m, i) in urutanMitra" :key="m.id">
                            <button type="button" @click="pilihMitra(m)" :disabled="!m.bisaDipesan"
                                    :class="m.id === mitraId ? 'border-[#14533C] bg-[#14533C]/[0.05]' : (m.bisaDipesan ? 'border-slate-200 hover:border-slate-300 bg-white' : 'border-slate-200 bg-slate-50 opacity-60 cursor-not-allowed')"
                                    class="w-full text-left p-3 rounded-xl border transition-colors cursor-pointer flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-xs font-bold text-slate-900 truncate" x-text="m.nama"></span>
                                        <span x-show="i === 0 && m.bisaDipesan" class="text-[10px] font-bold text-[#14533C]"
                                              x-text="m.jenis === 'Pet Sitter' ? '· Pet Care Terdekat' : '· Klinik Terdekat'"></span>
                                    </div>
                                    <p class="text-[11px] font-medium text-slate-700 truncate mt-0.5" x-text="m.klinik"></p>
                                    <div class="text-[11px] text-slate-500 mt-0.5 flex flex-wrap items-center gap-1.5">
                                        <span class="font-mono font-semibold text-slate-700 tabular-nums" x-text="`${m.km.toFixed(1)} km (~${m.eta} mnt)`"></span>
                                        <span>·</span>
                                        <span class="inline-flex items-center gap-0.5">
                                            <x-icon name="star" class="w-3 h-3 fill-amber-400 text-amber-400" />
                                            <span x-text="Number(m.rating) > 0 ? Number(m.rating).toFixed(1) : 'Baru'"></span>
                                        </span>
                                        <span>·</span>
                                        <span :class="m.status === 'Tersedia' ? 'text-emerald-700 font-semibold' : 'text-amber-700 font-semibold'" x-text="m.status"></span>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="text-xs font-bold font-mono tabular-nums text-slate-900" x-text="rupiah(m.tarif)"></div>
                                    <div class="text-[10px] font-mono text-slate-500 tabular-nums" x-text="`+${rupiah(m.transport)} transport`"></div>
                                </div>
                            </button>
                        </template>
                        <p x-show="urutanMitra.length === 0" class="text-xs text-slate-500 p-3">Belum ada mitra terverifikasi untuk kategori ini.</p>
                    </div>
                </div>

                <div>
                    <span class="block text-xs font-semibold text-slate-700 mb-2">Pilih Jenis Layanan</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <template x-for="l in layananCocok" :key="l.id">
                            <button type="button" @click="layananId = l.id"
                                    :class="layananId === l.id ? 'border-[#14533C] bg-[#14533C]/[0.04]' : 'border-slate-200 hover:border-slate-300'"
                                    class="text-left p-3.5 rounded-xl border transition-colors cursor-pointer">
                                <div class="text-sm font-semibold text-slate-900" x-text="l.nama_layanan"></div>
                                <div class="text-xs text-slate-500 mt-1" x-text="`Durasi ${l.durasi_menit} menit`"></div>
                            </button>
                        </template>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold text-slate-700">Pilih Anabul (Hewan Peliharaan)</span>
                        @if ($hewan->isNotEmpty())
                            <button type="button" @click="hewanMode = hewanMode === 'baru' ? 'pilih' : 'baru'"
                                    class="text-xs font-semibold text-[#14533C] hover:underline cursor-pointer"
                                    x-text="hewanMode === 'baru' ? 'Pilih dari Anabul Tersimpan' : '+ Tambah Anabul Baru'"></button>
                        @endif
                    </div>

                    @if ($hewan->isNotEmpty())
                        <div x-show="hewanMode === 'pilih'" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($hewan as $h)
                                <button type="button" @click="hewanId = {{ $h->id }}"
                                        :class="hewanId === {{ $h->id }} ? 'border-[#14533C] bg-[#14533C]/[0.04]' : 'border-slate-200 hover:border-slate-300'"
                                        class="text-left p-3.5 rounded-xl border transition-colors cursor-pointer">
                                    <div class="text-sm font-semibold text-slate-900">{{ $h->nama_hewan }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5">{{ $h->jenis }} · {{ $h->ras }} · {{ $h->umur }}</div>
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <div x-show="hewanMode === 'baru'" x-cloak class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-3">
                        @if ($hewan->isEmpty())
                            <p class="text-xs text-slate-600">Anda belum punya profil anabul. Isi data singkat di bawah, nanti otomatis tersimpan.</p>
                        @endif
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="baru-nama" class="block text-xs font-medium text-slate-700 mb-1">Nama Hewan</label>
                                <input id="baru-nama" type="text" name="hewan_baru[nama_hewan]" x-model="baru.nama_hewan" maxlength="100" placeholder="Contoh: Milo"
                                       class="w-full px-3 py-2 text-sm bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                            </div>
                            <div>
                                <label for="baru-jenis" class="block text-xs font-medium text-slate-700 mb-1">Jenis Hewan</label>
                                <select id="baru-jenis" name="hewan_baru[jenis]" x-model="baru.jenis"
                                        class="w-full px-3 py-2 text-sm bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                                    <option value="Kucing">Kucing</option>
                                    <option value="Anjing">Anjing</option>
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label for="baru-ras" class="block text-xs font-medium text-slate-700 mb-1">Ras / Keturunan</label>
                                <input id="baru-ras" type="text" name="hewan_baru[ras]" x-model="baru.ras" maxlength="120" placeholder="Persia / Golden"
                                       class="w-full px-3 py-2 text-sm bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                            </div>
                            <div>
                                <label for="baru-umur" class="block text-xs font-medium text-slate-700 mb-1">Umur Hewan</label>
                                <input id="baru-umur" type="text" name="hewan_baru[umur]" x-model="baru.umur" maxlength="60" placeholder="1 Tahun 2 Bulan"
                                       class="w-full px-3 py-2 text-sm bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                            </div>
                            <div>
                                <label for="baru-berat" class="block text-xs font-medium text-slate-700 mb-1">Berat (kg)</label>
                                <input id="baru-berat" type="number" step="0.1" min="0.1" max="120" name="hewan_baru[berat_kg]" x-model="baru.berat_kg" placeholder="4.0"
                                       class="w-full px-3 py-2 text-sm bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                            </div>
                        </div>
                        <div>
                            <label for="baru-riwayat" class="block text-xs font-medium text-slate-700 mb-1">Riwayat Penyakit / Alergi (Opsional)</label>
                            <input id="baru-riwayat" type="text" name="hewan_baru[riwayat_penyakit]" x-model="baru.riwayat_penyakit" maxlength="500" placeholder="Vaksinasi terakhir, alergi obat, atau catatan penting"
                                   class="w-full px-3 py-2 text-sm bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                        </div>
                    </div>
                </div>
            </div>

            {{-- ================= LANGKAH 2 ================= --}}
            <div x-show="step === 2" x-cloak data-langkah="2" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="pesan-tanggal" class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Kunjungan</label>
                        <input id="pesan-tanggal" type="date" name="tanggal" x-model="tanggal" :min="hariIni()" max="{{ now()->addDays(60)->toDateString() }}"
                               class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C] tabular-nums">
                    </div>
                    <div>
                        <label for="pesan-jam" class="block text-xs font-semibold text-slate-700 mb-1.5">Jam Kunjungan</label>
                        <select id="pesan-jam" name="jam" x-model="jam"
                                class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-lg bg-white focus:outline-none focus:border-[#14533C]">
                            @foreach ($jamKunjungan as $j)
                                <option value="{{ $j }}">{{ $j }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div x-show="mitra" class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs flex flex-wrap items-center justify-between gap-2">
                    <span class="text-slate-600">
                        <span x-text="mitra?.jenis === 'Pet Sitter' ? 'Berangkat dari Pet Care:' : 'Berangkat dari Klinik:'"></span>
                        <strong class="text-slate-900" x-text="mitra?.klinik"></strong> →
                        <strong class="text-slate-900" x-text="titik.label.split('(')[0].trim()"></strong>
                    </span>
                    <span class="font-mono font-semibold text-[#14533C] tabular-nums" x-text="mitra ? `${mitra.km.toFixed(1)} km · est. ${mitra.eta} menit` : ''"></span>
                </div>

                <div>
                    <label for="pesan-alamat" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Lengkap Rumah</label>
                    <textarea id="pesan-alamat" name="alamat" rows="2" x-model="alamat" maxlength="500"
                              class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]"></textarea>
                </div>

                <div>
                    <label for="pesan-patokan" class="block text-xs font-semibold text-slate-700 mb-1.5">Patokan Lokasi</label>
                    <input id="pesan-patokan" type="text" name="patokan" x-model="patokan" maxlength="255" placeholder="Contoh: Pagar putih sebelah apotek"
                           class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]">
                </div>

                <div>
                    <label for="pesan-keluhan" class="block text-xs font-semibold text-slate-700 mb-1.5">Keluhan Utama / Catatan Kebutuhan</label>
                    <textarea id="pesan-keluhan" name="keluhan" rows="2" x-model="keluhan" maxlength="1000" placeholder="Contoh: Nafsu makan berkurang, perlu cek suhu dan vaksin tahunan"
                              class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:border-[#14533C]"></textarea>
                    @if ($skrining ?? null)
                        <p class="mt-1.5 flex items-start gap-1.5 text-[11px] text-[#14533C]">
                            <x-icon name="file-check" class="w-3.5 h-3.5 shrink-0 mt-px" />
                            <span>Hasil Cek Luka{{ $skrining->foto ? ' beserta foto luka' : '' }} ikut dilampirkan, jadi dokter bisa melihat detailnya. Tambahkan keluhan lain bila perlu.</span>
                        </p>
                    @endif
                </div>
            </div>

            {{-- ================= LANGKAH 3 ================= --}}
            <div x-show="step === 3" x-cloak data-langkah="3" class="space-y-5">
                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2">
                    <div class="flex justify-between text-xs text-slate-600">
                        <span x-text="`Tarif Layanan (${mitra?.nama ?? '-'})`"></span>
                        <span class="font-mono tabular-nums font-medium text-slate-900" x-text="rupiah(mitra?.tarif ?? 0)"></span>
                    </div>
                    <div class="flex justify-between text-xs text-slate-600">
                        <span x-text="`Biaya Kunjungan Home Service (${mitra?.km.toFixed(1) ?? 0} km · ~${mitra?.eta ?? 0} mnt)`"></span>
                        <span class="font-mono tabular-nums font-medium text-slate-900" x-text="rupiah(mitra?.transport ?? 0)"></span>
                    </div>
                    <div class="flex justify-between text-xs text-slate-600">
                        <span>Biaya Layanan Platform</span>
                        <span class="font-mono tabular-nums font-medium text-slate-900">@rupiah(\App\Models\Pemesanan::BIAYA_PLATFORM)</span>
                    </div>
                    <div class="pt-2 border-t border-slate-200 flex justify-between items-center">
                        <span class="text-sm font-bold text-slate-900">Total Pembayaran</span>
                        <span class="text-base font-bold font-mono tabular-nums text-[#14533C]" x-text="rupiah(total)"></span>
                    </div>
                    <p class="text-[11px] text-slate-500 pt-1 leading-relaxed">
                        Seluruh pembayaran diterima melalui rekening resmi Admin GoPet dan baru disalurkan ke mitra (setelah pemotongan pajak jasa 5%) apabila layanan telah selesai.
                    </p>
                </div>

                <div>
                    <span class="block text-xs font-semibold text-slate-700 mb-2">Pilih Metode Pembayaran</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach ($metodeBayar as $nama => $m)
                            <button type="button" @click="metode = '{{ $nama }}'"
                                    :class="metode === '{{ $nama }}' ? 'border-[#14533C] bg-[#14533C]/[0.04]' : 'border-slate-200 hover:border-slate-300'"
                                    class="text-left p-3 rounded-xl border transition-colors cursor-pointer flex items-start gap-3">
                                <div :class="metode === '{{ $nama }}' ? 'bg-[#14533C] text-white' : 'bg-slate-100 text-slate-600'"
                                     class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 mt-0.5">
                                    <x-icon :name="$m['ikon']" class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-slate-900">{{ $nama }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5 leading-snug">{{ $m['ket'] }}</div>
                                </div>
                            </button>
                        @endforeach
                    </div>
                </div>

                @if ($bayarOnline)
                    <div x-show="!tunai" class="p-4 rounded-xl border border-slate-200 flex items-start gap-3 text-xs text-slate-600">
                        <x-icon name="shield-check" class="w-4 h-4 text-[#14533C] shrink-0 mt-0.5" />
                        <p>
                            Setelah menekan <strong class="text-slate-900">Bayar</strong>, jendela pembayaran <strong class="text-slate-900">Midtrans</strong> terbuka
                            dengan <span x-text="metode === 'QRIS' ? 'kode QR' : (metode.includes('Virtual Account') ? 'nomor Virtual Account' : 'petunjuk ' + metode)"></span>
                            khusus pesanan ini. Status pesanan berubah otomatis setelah pembayaran diterima.
                        </p>
                    </div>
                @else
                    <div x-show="!tunai" class="px-3 py-2 rounded-lg border border-amber-200 bg-amber-50 text-[11px] text-amber-900">
                        <strong>Mode simulasi:</strong> kunci Midtrans belum diisi di <code>.env</code>, jadi pembayaran non-tunai langsung dianggap lunas tanpa transaksi sungguhan.
                    </div>
                <div x-show="metode === 'QRIS'" class="p-4 rounded-xl border border-slate-200 flex flex-col sm:flex-row items-center gap-4">
                    <div class="w-24 h-24 rounded-lg border border-slate-200 bg-white p-2 flex items-center justify-center shrink-0">
                        <svg viewBox="0 0 64 64" class="w-full h-full text-slate-900" aria-hidden="true">
                            <rect x="4" y="4" width="18" height="18" fill="none" stroke="currentColor" stroke-width="4" />
                            <rect x="10" y="10" width="6" height="6" fill="currentColor" />
                            <rect x="42" y="4" width="18" height="18" fill="none" stroke="currentColor" stroke-width="4" />
                            <rect x="48" y="10" width="6" height="6" fill="currentColor" />
                            <rect x="4" y="42" width="18" height="18" fill="none" stroke="currentColor" stroke-width="4" />
                            <rect x="10" y="48" width="6" height="6" fill="currentColor" />
                            <rect x="28" y="8" width="6" height="6" fill="currentColor" />
                            <rect x="28" y="20" width="8" height="6" fill="currentColor" />
                            <rect x="26" y="30" width="12" height="6" fill="currentColor" />
                            <rect x="44" y="28" width="14" height="6" fill="currentColor" />
                            <rect x="30" y="42" width="10" height="8" fill="currentColor" />
                            <rect x="46" y="42" width="12" height="16" fill="currentColor" />
                        </svg>
                    </div>
                    <div class="text-center sm:text-left">
                        <p class="text-xs font-bold text-slate-900">QRIS GoPet Bandung · NMID ID1026002499182</p>
                        <p class="text-xs text-slate-600 mt-1">QR contoh. Klik tombol bayar di bawah untuk menyelesaikan pembayaran.</p>
                    </div>
                </div>

                @foreach (['BCA Virtual Account' => '88012 0812 2345 8890', 'Mandiri Virtual Account' => '89022 0812 2345 8890'] as $bank => $va)
                    <div x-show="metode === '{{ $bank }}'" x-cloak class="p-4 rounded-xl border border-slate-200 flex items-center justify-between gap-4">
                        <div>
                            <p class="text-xs text-slate-500">Nomor Virtual Account ({{ $bank }})</p>
                            <p class="text-base font-mono font-bold text-slate-900 tabular-nums mt-0.5">{{ $va }}</p>
                        </div>
                        <button type="button" @click="salinVa('{{ $va }}')"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                            <x-icon name="copy" class="w-3.5 h-3.5" />
                            <span x-text="tersalin ? 'Tersalin' : 'Salin VA'"></span>
                        </button>
                    </div>
                @endforeach

                @endif

                <div x-show="tunai" x-cloak class="p-4 rounded-xl border border-amber-200 bg-amber-50 text-xs text-amber-900">
                    Pembayaran tunai diserahkan langsung ke mitra setelah layanan selesai. Siapkan uang pas sebesar <strong x-text="rupiah(total)"></strong>.
                </div>
            </div>
        </div>

        {{-- Tombol bawah --}}
        <div class="px-6 py-4 border-t border-slate-200 bg-slate-50/70 flex items-center justify-between gap-4">
            <button type="button" x-show="step > 1" @click="kembali()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-slate-700 hover:text-slate-900 cursor-pointer">
                <x-icon name="chevron-left" class="w-4 h-4" />
                <span>Kembali</span>
            </button>
            <span x-show="step === 1" class="text-xs text-slate-500 tabular-nums">
                Estimasi total: <strong class="text-slate-900" x-text="rupiah(total)"></strong>
            </span>

            <button type="button" x-show="step === 1" @click="lanjut1()"
                    class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-lg bg-[#14533C] text-white text-sm font-semibold hover:bg-[#0F3F2E] cursor-pointer">
                <span>Lanjut ke Jadwal</span>
                <x-icon name="chevron-right" class="w-4 h-4" />
            </button>
            <button type="button" x-show="step === 2" x-cloak @click="lanjut2()"
                    class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-lg bg-[#14533C] text-white text-sm font-semibold hover:bg-[#0F3F2E] cursor-pointer">
                <span>Lanjut ke Pembayaran</span>
                <x-icon name="chevron-right" class="w-4 h-4" />
            </button>
            <button type="submit" x-show="step === 3" x-cloak :disabled="mengirim || !mitraId"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#14533C] text-white text-sm font-semibold hover:bg-[#0F3F2E] cursor-pointer disabled:opacity-60 disabled:cursor-wait">
                <span x-text="mengirim ? 'Memproses...' : (tunai ? 'Konfirmasi Pesanan Tunai' : `Bayar ${rupiah(total)}`)"></span>
            </button>
        </div>
    </form>
</section>
@endsection
