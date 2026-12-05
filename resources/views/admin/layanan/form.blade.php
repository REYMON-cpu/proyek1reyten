@extends('layouts.admin')

@php
    $baru = ! $layanan->exists;
    $kelas = 'w-full px-3 py-2 text-xs border border-slate-200 rounded-lg bg-white focus:outline-none focus:border-[#14533C]';
@endphp

@section('judul', $baru ? 'Tambah Layanan' : 'Ubah Layanan')

@section('content')
<div class="max-w-2xl" data-muncul>
    <a href="{{ route('admin.layanan.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-600 hover:text-slate-900 mb-4">
        <x-icon name="chevron-left" class="w-3.5 h-3.5" />
        <span>Kembali ke daftar layanan</span>
    </a>

    <form method="POST" action="{{ $baru ? route('admin.layanan.store') : route('admin.layanan.update', $layanan) }}"
          class="bg-white border border-slate-200 rounded-2xl p-6 space-y-5">
        @csrf
        @unless ($baru) @method('PUT') @endunless

        @if ($errors->any())
            <div class="p-3 rounded-lg border border-red-200 bg-red-50 text-xs text-red-800 space-y-0.5">
                @foreach ($errors->all() as $galat)
                    <p>{{ $galat }}</p>
                @endforeach
            </div>
        @endif

        <div>
            <label for="ly-nama" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Layanan</label>
            <input id="ly-nama" type="text" name="nama_layanan" required maxlength="100" value="{{ old('nama_layanan', $layanan->nama_layanan) }}"
                   placeholder="Contoh: Grooming & Mandi Kucing" class="{{ $kelas }}">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label for="ly-kategori" class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori</label>
                <select id="ly-kategori" name="kategori" required class="{{ $kelas }}">
                    @foreach (\App\Models\Layanan::KATEGORI as $k)
                        <option value="{{ $k }}" @selected(old('kategori', $layanan->kategori) === $k)>{{ $k }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="ly-durasi" class="block text-xs font-semibold text-slate-700 mb-1.5">Durasi (menit)</label>
                <input id="ly-durasi" type="number" name="durasi_menit" required min="15" max="480" step="5" value="{{ old('durasi_menit', $layanan->durasi_menit) }}" class="{{ $kelas }} tabular-nums">
            </div>
            <div>
                <label for="ly-harga" class="block text-xs font-semibold text-slate-700 mb-1.5">Harga Mulai (Rp)</label>
                <input id="ly-harga" type="number" name="harga" required min="10000" max="5000000" step="1000" value="{{ old('harga', $layanan->harga) }}" class="{{ $kelas }} font-mono">
            </div>
        </div>

        <div>
            <label for="ly-deskripsi" class="block text-xs font-semibold text-slate-700 mb-1.5">Deskripsi</label>
            <textarea id="ly-deskripsi" name="deskripsi" required rows="3" maxlength="500" class="{{ $kelas }}"
                      placeholder="Apa saja yang dilakukan dalam layanan ini?">{{ old('deskripsi', $layanan->deskripsi) }}</textarea>
            <p class="text-[11px] text-slate-500 mt-1">Tampil di kartu layanan halaman Layanan & Beranda.</p>
        </div>

        <label class="flex items-start gap-2.5 text-xs text-slate-700 cursor-pointer">
            <input type="hidden" name="tampil" value="0">
            <input type="checkbox" name="tampil" value="1" @checked(old('tampil', $layanan->tampil)) class="mt-0.5 rounded border-slate-300 text-[#14533C] focus:ring-[#14533C]">
            <span>
                <span class="font-semibold text-slate-900">Tampilkan di katalog</span><br>
                <span class="text-slate-500">Kalau tidak dicentang, layanan disimpan tapi tidak muncul di halaman Layanan & form Pesan.</span>
            </span>
        </label>

        @if (! $baru && $layanan->pemesanan_count)
            <p class="text-[11px] text-slate-500">Layanan ini sudah dipakai {{ $layanan->pemesanan_count }} pesanan. Perubahan harga tidak mengubah total pesanan yang sudah ada.</p>
        @endif

        <div class="pt-2 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-[#14533C] text-white text-sm font-semibold hover:bg-[#0F3F2E] cursor-pointer">
                {{ $baru ? 'Simpan Layanan' : 'Simpan Perubahan' }}
            </button>
            <a href="{{ route('admin.layanan.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-200 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
        </div>
    </form>
</div>
@endsection
