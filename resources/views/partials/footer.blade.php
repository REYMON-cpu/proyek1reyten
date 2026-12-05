<footer class="border-t border-slate-200 bg-white mt-12 no-print">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 grid grid-cols-1 md:grid-cols-12 gap-8 text-xs">
        <div class="md:col-span-5 space-y-2.5">
            <div class="flex items-center gap-2 font-display font-bold text-base text-slate-900">
                <x-brand-mark class="w-6 h-6" />
                <span>GoPet</span>
            </div>
            <p class="text-slate-600 leading-relaxed max-w-sm">
                Platform layanan kesehatan dan pengasuhan hewan peliharaan berbasis kunjungan rumah di Kota Bandung.
            </p>
        </div>

        <div class="md:col-span-3 space-y-2">
            <p class="font-semibold text-slate-900">Eksplorasi</p>
            <div class="flex flex-col gap-1.5 text-slate-600">
                <a href="{{ route('layanan') }}" class="hover:text-slate-900">Layanan Dokter &amp; Pet Sitter</a>
                <a href="{{ route('skrining') }}" class="hover:text-slate-900">Skrining Luka &amp; Sistem Pakar</a>
                <a href="{{ route('gps') }}" class="hover:text-slate-900">Pelacakan GPS Langsung</a>
                <a href="{{ route('riwayat') }}" class="hover:text-slate-900">Riwayat &amp; Rekam Medis</a>
                <a href="{{ route('tentang') }}" class="hover:text-slate-900">Tentang Kami &amp; FAQ</a>
            </div>
        </div>

        <div class="md:col-span-4 space-y-2">
            <p class="font-semibold text-slate-900">Kantor Operasional Bandung</p>
            <p class="text-slate-600 leading-relaxed">{{ config('gopet.kontak.alamat') }}</p>
            <p class="text-slate-500 font-mono tabular-nums">{{ config('gopet.kontak.whatsapp') }} · {{ config('gopet.kontak.email') }}</p>
        </div>
    </div>
    <div class="border-t border-slate-100 py-4 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-slate-500">
        <span>© {{ date('Y') }} GoPet Bandung · Proyek 1 D4 Teknik Informatika ULBI (Kelompok 24)</span>
        <span>Layanan Kunjungan Dokter Hewan &amp; Pet Sitter Terverifikasi</span>
    </div>
</footer>
