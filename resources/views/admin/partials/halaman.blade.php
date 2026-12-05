{{-- Navigasi halaman sederhana untuk hasil paginate() --}}
@if ($p->hasPages())
    <div class="px-4 py-3 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500">
        <span class="tabular-nums">{{ $p->firstItem() }}–{{ $p->lastItem() }} dari {{ $p->total() }}</span>
        <div class="flex items-center gap-1.5">
            @if ($p->onFirstPage())
                <span class="px-2.5 py-1.5 rounded-md border border-slate-200 opacity-40"><x-icon name="chevron-left" class="w-3.5 h-3.5" /></span>
            @else
                <a href="{{ $p->previousPageUrl() }}" class="px-2.5 py-1.5 rounded-md border border-slate-200 hover:bg-slate-50" aria-label="Sebelumnya"><x-icon name="chevron-left" class="w-3.5 h-3.5" /></a>
            @endif
            <span class="px-2 tabular-nums font-semibold text-slate-700">{{ $p->currentPage() }} / {{ $p->lastPage() }}</span>
            @if ($p->hasMorePages())
                <a href="{{ $p->nextPageUrl() }}" class="px-2.5 py-1.5 rounded-md border border-slate-200 hover:bg-slate-50" aria-label="Berikutnya"><x-icon name="chevron-right" class="w-3.5 h-3.5" /></a>
            @else
                <span class="px-2.5 py-1.5 rounded-md border border-slate-200 opacity-40"><x-icon name="chevron-right" class="w-3.5 h-3.5" /></span>
            @endif
        </div>
    </div>
@endif
