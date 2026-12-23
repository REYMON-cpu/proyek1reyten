<section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3">
<h2 class="font-bold text-[#14533C]">Review dokter</h2>
@forelse($reviews as $review)
<div class="rounded-xl bg-emerald-50 p-4 space-y-2"><p class="font-semibold">Sudah direview · {{ \Carbon\Carbon::parse($review->reviewed_at)->format('d/m/Y H:i') }}</p><p class="text-sm whitespace-pre-wrap break-words">{{ $review->catatan }}</p></div>
@empty<p class="text-sm text-slate-600">Belum ada review dokter. Untuk kondisi darurat, jangan menunggu review.</p>@endforelse
</section>