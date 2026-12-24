{{-- Tombol aksi sesuai status pesanan. Butuh variabel: $p (Pemesanan), $kecil (bool) --}}
@php
    $kecil = $kecil ?? false;
    $ukuran = $kecil ? 'px-2.5 py-1.5 rounded-md' : 'px-3 py-1.5 rounded-lg';
    $belumHariH = $p->tanggal->toDateString() > today()->toDateString();
@endphp
<div class="flex flex-wrap items-center justify-end gap-1.5">
    @switch($p->status)
        @case('Menunggu Konfirmasi')
            @if ($p->siapDikonfirmasiMitra())
                <form method="POST" action="{{ route('mitra.pesanan.status', $p) }}">
                    @csrf
                    <input type="hidden" name="status" value="Diterima">
                    <button type="submit" class="{{ $ukuran }} bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E] cursor-pointer">Terima</button>
                </form>
            @else
                <span class="{{ $ukuran }} bg-amber-50 text-amber-800 text-xs font-semibold" title="Tombol Terima aktif setelah pemilik menyelesaikan pembayaran">Menunggu pembayaran</span>
            @endif
            <button type="button"
                    @click="modal = { jenis: 'tolak', url: @js(route('mitra.pesanan.tolak', $p)), judul: @js('Tolak pesanan '.$p->kode_booking.'?'), sub: @js($p->status_pembayaran === 'Lunas' ? 'Pembayaran pemilik akan dikembalikan.' : 'Belum ada pembayaran, tidak ada dana yang perlu dikembalikan.') }"
                    class="{{ $ukuran }} border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Tolak</button>
            @break

        @case('Diterima')
            <form method="POST" action="{{ route('mitra.pesanan.status', $p) }}">
                @csrf
                <input type="hidden" name="status" value="Dalam Perjalanan">
                <button type="submit" @if ($belumHariH) disabled title="Aktif di hari kunjungan ({{ $p->tanggal->translatedFormat('d M') }})" @endif
                        class="inline-flex items-center gap-1.5 {{ $ukuran }} bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E] cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                    <x-icon name="navigation" class="w-3.5 h-3.5" />
                    <span>{{ $kecil ? 'Berangkat (GPS)' : 'Berangkat (Aktifkan GPS)' }}</span>
                </button>
                @if ($belumHariH)
                    <p class="text-[10px] text-slate-500 mt-1 text-right">Aktif {{ $p->tanggal->translatedFormat('d M') }} (hari kunjungan)</p>
                @endif
            </form>
            @break

        @case('Dalam Perjalanan')
            {{-- Bagikan lokasi asli dari HP (opsional). Tanpa ini, peta pemilik memakai simulasi rute. --}}
            <div x-data="bagiGps(@js(route('mitra.pesanan.gps', $p, false)))" class="flex flex-col items-end gap-1.5">
                <button type="button" @click="aktif ? berhenti() : mulai()" :title="status"
                        :class="aktif ? 'bg-emerald-50 border-emerald-300 text-emerald-800' : 'border-slate-200 text-slate-700 hover:bg-slate-50'"
                        class="inline-flex items-center gap-1.5 {{ $ukuran }} border text-xs font-semibold cursor-pointer">
                    <span class="w-2 h-2 rounded-full" :class="aktif ? 'bg-emerald-500 animate-pulse' : 'bg-slate-300'"></span>
                    <span x-text="aktif ? 'GPS HP Aktif' : 'Bagikan GPS HP'"></span>
                </button>
                <p x-show="status" x-text="status" class="text-xs text-slate-600 max-w-xs break-words" role="status"></p>
            </div>
            <form method="POST" action="{{ route('mitra.pesanan.status', $p) }}">
                @csrf
                <input type="hidden" name="status" value="Sedang Dilayani">
                <button type="submit" class="inline-flex items-center gap-1.5 {{ $ukuran }} bg-amber-600 text-white text-xs font-semibold hover:bg-amber-700 cursor-pointer">
                    <x-icon name="play" class="w-3.5 h-3.5" />
                    <span>{{ $kecil ? 'Mulai Layanan' : 'Tiba & Mulai Layanan' }}</span>
                </button>
            </form>
            @break

        @case('Sedang Dilayani')
            <button type="button"
                    @click="modal = { jenis: 'selesai', url: @js(route('mitra.pesanan.selesai', $p)), judul: @js('Selesaikan kunjungan '.$p->kode_booking), sub: @js($p->hewan->nama_hewan.' ('.$p->hewan->jenis.') · '.$p->layanan->nama_layanan.' · Pemilik: '.$p->pemilik->name) }"
                    class="inline-flex items-center gap-1.5 {{ $ukuran }} bg-emerald-700 text-white text-xs font-semibold hover:bg-emerald-800 cursor-pointer">
                <x-icon name="circle-check" class="w-3.5 h-3.5" />
                <span>Selesaikan</span>
            </button>
            @break

        @case('Selesai')
            @if ($p->rekamMedis)
                <a href="{{ route('mitra.rekam-medis') }}" class="{{ $ukuran }} border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">Lihat Catatan</a>
            @else
                <button type="button"
                        @click="modal = { jenis: 'catatan', url: @js(route('mitra.pesanan.catatan', $p)), judul: @js('Tulis catatan '.$p->kode_booking), sub: @js($p->hewan->nama_hewan.' ('.$p->hewan->jenis.') · '.$p->layanan->nama_layanan) }"
                        class="{{ $ukuran }} border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                    {{ $mitra->isDokter() ? 'Tulis Rekam Medis' : 'Tulis Catatan' }}
                </button>
            @endif
            @break
    @endswitch
</div>
