@extends('layouts.app')
@section('title', 'Detail Skrining — GoPet')
@section('content')
<section class="max-w-3xl mx-auto px-4 py-8 space-y-5">
    <div class="bg-white border rounded-2xl p-5 space-y-2">
        <h1 class="text-xl font-bold">Hasil Skrining #{{ $skrining->id }}</h1>
        <p>{{ $skrining->nama_hewan }} ({{ $skrining->jenis_hewan }})</p>
        <p>{{ $skrining->created_at?->format('d/m/Y H:i') }}</p>
        <p>Prediksi CF: {{ $skrining->label_hasil }} — {{ $skrining->cf_persen }}%</p>
        <p class="font-bold {{ $skrining->warnaUrgensi() }}">{{ $skrining->urgensi }}</p>
        @if ($skrining->urgensi === 'Darurat Klinik')
            <p class="text-red-700">Segera hubungi klinik hewan. Jangan menunggu balasan chat.</p>
        @endif
        <h2 class="font-bold">Gejala yang dilaporkan</h2>
        @foreach (($skrining->jawaban ?? []) as $kode => $nilai)
            <p class="text-sm">{{ \App\Support\SistemPakar::GEJALA[$kode]['pertanyaan'] ?? $kode }}: {{ round($nilai * 100) }}%</p>
        @endforeach
        <p class="text-xs text-slate-600">Skrining eksperimental, bukan diagnosis dokter hewan.</p>
    </div>
    @include('partials.hasil-ai-luka', ['skrining' => $skrining])
    @include('partials.review-skrining')
</section>
@endsection
