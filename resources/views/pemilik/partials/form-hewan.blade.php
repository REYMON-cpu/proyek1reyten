{{-- Kolom form profil anabul. Dipakai untuk tambah ($h = null) dan ubah ($h = model) --}}
@php
    $nilai = fn ($kolom, $bawaan = '') => $pakaiOld ? old($kolom, $bawaan) : ($h?->{$kolom} ?? $bawaan);
    $ringkas = $ringkas ?? false;
    $idAwal = 'hewan-'.($h?->id ?? 'baru').'-';
    $kelasInput = 'w-full px-3 py-2 text-xs border border-slate-200 rounded-lg bg-white focus:outline-none focus:border-[#14533C]';
@endphp
<div class="grid grid-cols-1 {{ $ringkas ? 'sm:grid-cols-2' : 'sm:grid-cols-4' }} gap-3">
    <div>
        <label for="{{ $idAwal }}nama" class="block text-xs font-medium text-slate-700 mb-1">Nama</label>
        <input id="{{ $idAwal }}nama" type="text" name="nama_hewan" required maxlength="100" value="{{ $nilai('nama_hewan') }}" placeholder="Contoh: Cimol" class="{{ $kelasInput }}">
    </div>
    <div>
        <label for="{{ $idAwal }}jenis" class="block text-xs font-medium text-slate-700 mb-1">Jenis</label>
        <select id="{{ $idAwal }}jenis" name="jenis" class="{{ $kelasInput }}">
            @foreach (['Kucing', 'Anjing'] as $j)
                <option value="{{ $j }}" @selected($nilai('jenis', 'Kucing') === $j)>{{ $j }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="{{ $idAwal }}ras" class="block text-xs font-medium text-slate-700 mb-1">Ras</label>
        <input id="{{ $idAwal }}ras" type="text" name="ras" maxlength="120" value="{{ $nilai('ras') }}" placeholder="Persia / Golden" class="{{ $kelasInput }}">
    </div>
    <div>
        <label for="{{ $idAwal }}umur" class="block text-xs font-medium text-slate-700 mb-1">Umur</label>
        <input id="{{ $idAwal }}umur" type="text" name="umur" required maxlength="60" value="{{ $nilai('umur') }}" placeholder="1 Tahun 4 Bulan" class="{{ $kelasInput }}">
    </div>
</div>
<div class="grid grid-cols-1 {{ $ringkas ? '' : 'sm:grid-cols-4' }} gap-3">
    <div>
        <label for="{{ $idAwal }}berat" class="block text-xs font-medium text-slate-700 mb-1">Berat (kg)</label>
        <input id="{{ $idAwal }}berat" type="number" step="0.1" min="0.1" max="120" name="berat_kg" value="{{ $nilai('berat_kg') }}" placeholder="4.0" class="{{ $kelasInput }}">
    </div>
    <div class="{{ $ringkas ? '' : 'sm:col-span-3' }}">
        <label for="{{ $idAwal }}riwayat" class="block text-xs font-medium text-slate-700 mb-1">Catatan Kesehatan / Vaksinasi</label>
        <input id="{{ $idAwal }}riwayat" type="text" name="riwayat_penyakit" maxlength="500" value="{{ $nilai('riwayat_penyakit') }}" placeholder="Riwayat vaksin, alergi, atau kondisi khusus" class="{{ $kelasInput }}">
    </div>
</div>
