@extends('layouts.mitra')
@section('judul', 'Skrining Pasien')
@section('content')
<div class="space-y-5 pb-24" x-data="{ filter: 'semua' }">
<h2 class="text-2xl font-bold">Skrining Pasien</h2>
<p class="text-sm text-slate-600">Review hasil skrining awal yang dibagikan kepada Anda. AI dan CF bukan diagnosis klinis.</p>
@if(session('status'))<p class="text-emerald-700">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="text-red-700">{{ $error }}</p>@endforeach
<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
@foreach(['semua'=>'Semua (halaman ini)', 'pending'=>'Menunggu review', 'reviewed'=>'Sudah direview'] as $key=>$label)
<button type="button" @click="filter = @js($key)" :class="filter === @js($key) ? 'border-emerald-700 bg-emerald-50' : 'bg-white border-slate-200'" class="border rounded-xl p-4 text-left"><span class="text-sm">{{ $label }}</span><strong class="block text-2xl">{{ $key === 'semua' ? $daftar->count() : ($key === 'pending' ? $daftar->count()-$reviews->count() : $reviews->count()) }}</strong></button>
@endforeach
</div>
@forelse($daftar as $skrining)
@php($review = $reviews->get($skrining->id))
<article x-show="filter === 'semua' || filter === @js($review ? 'reviewed' : 'pending')" class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
<div class="flex flex-wrap justify-between gap-2"><div><h3 class="font-bold">#{{ $skrining->id }} — {{ $skrining->nama_hewan }}</h3><p class="text-sm text-slate-600">{{ $skrining->pemilik?->nama }} · {{ $skrining->created_at }}</p></div><span class="text-sm font-semibold">{{ $review ? 'Sudah direview' : 'Menunggu review' }}</span></div>
<p class="font-semibold {{ $skrining->warnaUrgensi() }}">{{ $skrining->urgensi }}</p>
<p>Hasil CF: {{ $skrining->label_hasil }} ({{ $skrining->cf_persen }}%)</p>
<details class="space-y-4"><summary class="cursor-pointer font-semibold text-[#14533C]">Periksa detail skrining</summary>
@foreach(($skrining->jawaban ?? []) as $kode => $nilai)<p class="text-sm">{{ \App\Support\SistemPakar::GEJALA[$kode]['pertanyaan'] ?? $kode }}: {{ round($nilai*100) }}%</p>@endforeach
@include('partials.hasil-ai-luka', ['skrining' => $skrining])
<form method="POST" action="{{ route('mitra.skrining-pasien.review', $skrining) }}" class="space-y-3">@csrf
<label for="review-{{ $skrining->id }}" class="block font-semibold">Catatan dokter</label>
<textarea id="review-{{ $skrining->id }}" name="catatan" required maxlength="3000" rows="4" class="w-full rounded-xl border border-slate-300 p-3">{{ $review?->catatan }}</textarea>
<button class="bg-[#14533C] text-white rounded-xl px-4 py-2 font-semibold">Simpan review</button>
</form></details></article>
@empty<p class="bg-white rounded-xl p-6">Belum ada skrining yang dibagikan kepada Anda.</p>@endforelse
{{ $daftar->links() }}
</div>
@endsection
