@extends('layouts.mitra')

@section('judul', 'Profil Mitra')

@section('content')
@php
    $terverifikasi = $mitra->verifikasi === 'Terverifikasi';
    // Cari titik lokasi yang paling dekat dengan koordinat mitra sekarang
    $lokasiTerpilih = 0;
    $jarakTerdekat = INF;
    foreach ($lokasi as $i => $l) {
        $d = abs(($mitra->lat ?? 0) - $l['lat']) + abs(($mitra->lng ?? 0) - $l['lng']);
        if ($d < $jarakTerdekat) { $jarakTerdekat = $d; $lokasiTerpilih = $i; }
    }
    $kelas = 'w-full px-3 py-2 text-xs border border-slate-200 rounded-lg bg-white focus:outline-none focus:border-[#14533C]';
@endphp
{{-- Form foto terpisah (form tidak boleh bersarang); tombolnya ditaruh di header lewat atribut form="..." --}}
<form id="form-foto" method="POST" action="{{ route('mitra.profil.foto') }}" enctype="multipart/form-data" class="hidden">@csrf</form>
<form id="form-hapus-foto" method="POST" action="{{ route('mitra.profil.foto.hapus') }}" class="hidden"
      onsubmit="return confirm('Hapus foto profil? Akan diganti inisial nama.')">@csrf @method('DELETE')</form>

<form method="POST" action="{{ route('mitra.profil.simpan') }}" class="max-w-3xl bg-white border border-slate-200 rounded-2xl p-6 space-y-5" data-muncul>
    @csrf
    @method('PUT')
    <div x-data="{ pratinjau: null, galat: '' }" class="pb-4 border-b border-slate-100 space-y-2">
        <div class="flex flex-wrap items-center gap-4">
            <div class="relative group shrink-0">
                <img :src="pratinjau ?? @js($mitra->foto_url)" src="{{ $mitra->foto_url }}" alt="{{ $mitra->nama }}" class="w-20 h-20 rounded-2xl object-cover border border-slate-200 bg-slate-100">
                <label for="input-foto" title="Ganti foto"
                       class="absolute inset-0 rounded-2xl bg-slate-950/45 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer">
                    <x-icon name="camera" class="w-5 h-5" />
                </label>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-base font-bold text-slate-900">{{ $mitra->nama }}</p>
                <p class="text-xs text-slate-500">{{ $mitra->jenis }} · {{ $mitra->user?->email }}</p>
                <p class="text-xs mt-0.5 font-semibold {{ $terverifikasi ? 'text-emerald-700' : 'text-amber-700' }}">{{ $mitra->verifikasi }}</p>
                <div class="flex flex-wrap items-center gap-3 mt-2">
                    {{-- Pilih file → langsung dikirim (dengan pengecekan ukuran di browser dulu) --}}
                    <input id="input-foto" type="file" name="foto" form="form-foto" accept="image/jpeg,image/png,image/webp" class="hidden"
                           @change="
                               galat = '';
                               const f = $event.target.files[0];
                               if (!f) return;
                               if (!f.type.startsWith('image/')) { galat = 'Berkas harus berupa gambar (JPG, PNG, atau WEBP).'; $event.target.value = ''; return; }
                               if (f.size > 2 * 1024 * 1024) { galat = 'Ukuran foto maksimal 2 MB.'; $event.target.value = ''; return; }
                               pratinjau = URL.createObjectURL(f);
                               $event.target.form.submit();">
                    <label for="input-foto" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                        <x-icon name="upload" class="w-3.5 h-3.5 text-[#14533C]" />
                        <span x-text="pratinjau ? 'Mengunggah…' : @js($mitra->punyaFotoUnggahan() ? 'Ganti Foto' : 'Unggah Foto Profil')"></span>
                    </label>
                    @if ($mitra->punyaFotoUnggahan())
                        <button type="submit" form="form-hapus-foto" class="text-xs font-semibold text-slate-500 hover:text-red-600 cursor-pointer">Hapus Foto</button>
                    @endif
                    <span class="text-[11px] text-slate-400">JPG/PNG/WEBP · maks. 2 MB · min. 150×150 px</span>
                </div>
            </div>
        </div>
        <p x-show="galat" x-text="galat" x-cloak class="text-xs text-red-600"></p>
        @if ($errors->foto->any())
            <p class="text-xs text-red-600">{{ $errors->foto->first() }}</p>
        @endif
        <p class="text-[11px] text-slate-500">Foto ini tampil di katalog, halaman pemesanan, chat, dan peta Lacak GPS pemilik hewan.</p>
    </div>

    @if ($errors->any())
        <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700 space-y-0.5">
            @foreach ($errors->all() as $e) <p>{{ $e }}</p> @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="pf-hp" class="block text-xs font-semibold text-slate-700 mb-1">No. HP / WhatsApp</label>
            <input id="pf-hp" type="text" name="no_hp" required maxlength="30" value="{{ old('no_hp', $mitra->no_hp !== '-' ? $mitra->no_hp : $mitra->user?->no_hp) }}" class="{{ $kelas }}">
        </div>
        <div>
            <label for="pf-pengalaman" class="block text-xs font-semibold text-slate-700 mb-1">Pengalaman (tahun)</label>
            <input id="pf-pengalaman" type="number" name="pengalaman_tahun" min="0" max="60" required value="{{ old('pengalaman_tahun', $mitra->pengalaman_tahun) }}" class="{{ $kelas }}">
        </div>
    </div>

    <div>
        <label for="pf-spesialis" class="block text-xs font-semibold text-slate-700 mb-1">{{ $mitra->isDokter() ? 'Spesialisasi' : 'Keahlian Pengasuhan' }}</label>
        <input id="pf-spesialis" type="text" name="spesialis" required maxlength="255" value="{{ old('spesialis', $mitra->spesialis === '-' ? '' : $mitra->spesialis) }}"
               placeholder="{{ $mitra->isDokter() ? 'Contoh: Kucing & Anjing · Pemeriksaan Umum & Vaksinasi' : 'Contoh: Dog Walking & Pendampingan Harian' }}" class="{{ $kelas }}">
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="pf-klinik" class="block text-xs font-semibold text-slate-700 mb-1">{{ $mitra->isDokter() ? 'Nama Klinik' : 'Nama Pusat Pet Care' }}</label>
            <input id="pf-klinik" type="text" name="nama_klinik" required maxlength="255" value="{{ old('nama_klinik', $mitra->nama_klinik) }}" class="{{ $kelas }}">
        </div>
        <div>
            <label for="pf-lokasi" class="block text-xs font-semibold text-slate-700 mb-1">Titik Berangkat (dipakai untuk hitung jarak)</label>
            <select id="pf-lokasi" name="lokasi" class="{{ $kelas }}">
                @foreach ($lokasi as $i => $l)
                    <option value="{{ $i }}" @selected((int) old('lokasi', $lokasiTerpilih) === $i)>{{ $l['label'] }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div>
        <label for="pf-alamat" class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap Klinik / Pet Care</label>
        <input id="pf-alamat" type="text" name="alamat_klinik" required maxlength="255" value="{{ old('alamat_klinik', $mitra->alamat_klinik) }}" class="{{ $kelas }}">
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="pf-dokumen" class="block text-xs font-semibold text-slate-700 mb-1">{{ $mitra->isDokter() ? 'Nomor SIP / STRV' : 'Dokumen (KTP, SKCK, Sertifikat)' }}</label>
            <input id="pf-dokumen" type="text" name="dokumen_ref" required maxlength="255" value="{{ old('dokumen_ref', $mitra->dokumen_ref) }}"
                   placeholder="{{ $mitra->isDokter() ? 'SIP-BDG/2026/0000 · STRV' : 'KTP · SKCK · Sertifikat Pet Care' }}" class="{{ $kelas }}">
        </div>
        <div>
            <label for="pf-tarif" class="block text-xs font-semibold text-slate-700 mb-1">Tarif Kunjungan (Rp)</label>
            @if ($terverifikasi)
                <div class="px-3 py-2 text-xs font-mono font-semibold text-slate-900 bg-slate-50 border border-slate-200 rounded-lg">@rupiah($mitra->tarif)</div>
                <p class="text-[11px] text-slate-500 mt-1">Ubah lewat menu <a href="{{ route('mitra.tarif') }}" class="font-semibold text-[#14533C] hover:underline">Ajukan Tarif Klinik</a>.</p>
            @else
                <input id="pf-tarif" type="number" name="tarif" min="50000" max="2000000" step="5000" required value="{{ old('tarif', $mitra->tarif ?: ($mitra->isDokter() ? 150000 : 85000)) }}" class="{{ $kelas }} font-mono">
                <p class="text-[11px] text-slate-500 mt-1">Tarif awal. Setelah diverifikasi, perubahan wajib lewat pengajuan + surat klinik.</p>
            @endif
        </div>
    </div>

    <div>
        <label for="pf-bio" class="block text-xs font-semibold text-slate-700 mb-1">Bio Singkat (tampil di katalog)</label>
        <textarea id="pf-bio" name="bio" rows="3" maxlength="1000" class="{{ $kelas }}">{{ old('bio', $mitra->bio) }}</textarea>
    </div>

    <div class="flex justify-end">
        <button type="submit" class="px-5 py-2.5 rounded-lg bg-[#14533C] text-white text-xs font-semibold hover:bg-[#0F3F2E] cursor-pointer">Simpan Profil</button>
    </div>
</form>
@endsection
