<?php

namespace App\Http\Controllers;

use App\Models\KontakPesan;
use App\Models\Pemesanan;
use App\Models\PengajuanTarif;
use App\Models\PenyediaJasa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Panel Administrator GoPet:
 * verifikasi mitra, persetujuan tarif (dengan surat klinik), escrow & pencairan dana, data pelanggan, dan pesan kontak.
 */
class AdminController extends Controller
{
    /** Status pesanan yang masih berjalan (mitra tidak boleh dinonaktifkan di tengah kunjungan). */
    private const SEDANG_BERJALAN = ['Diterima', 'Dalam Perjalanan', 'Sedang Dilayani'];

    /* =========================================================
     * Halaman
     * ========================================================= */

    public function dashboard(): View
    {
        $pesanan = Pemesanan::with(['penyediaJasa.user'])->get();

        // Dana yang benar-benar sudah masuk rekening admin = yang sudah lunas & tidak dibatalkan/dikembalikan
        $lunas = $pesanan->where('status_pembayaran', 'Lunas')->where('status', '!=', 'Dibatalkan')
            ->filter(fn ($p) => \App\Support\Midtrans::dukung($p->metode_pembayaran));
        $selesai = $lunas->where('status', 'Selesai');

        return view('admin.dashboard', $this->dataLayout() + [
            'ringkasan' => [
                'escrow' => $lunas->sum('total_bayar'),
                'jumlahTransaksi' => $lunas->count(),
                'pajak' => $selesai->sum('potongan_pajak'),
                'biayaPlatform' => $selesai->sum('biaya_platform'),
                'siapCair' => $pesanan->filter(fn ($p) => $p->bisaDicairkanAdmin())->sum('pendapatan_bersih_mitra'),
                'jumlahSiapCair' => $pesanan->filter(fn ($p) => $p->bisaDicairkanAdmin())->count(),
                'mitraTerverifikasi' => PenyediaJasa::terverifikasi()->count(),
                'totalMitra' => PenyediaJasa::count(),
                'tarifMenunggu' => PengajuanTarif::where('status', PengajuanTarif::kodeStatus('Menunggu'))->count(),
            ],
            'trenBulanan' => $this->trenBulanan($pesanan),
            'perMetode' => $this->perMetode($lunas),
            'antreanVerifikasi' => PenyediaJasa::with('user')->where('status', PenyediaJasa::STATUS_MENUNGGU)->orderBy('id_penyedia')->get(),
            'pengajuanTarif' => $this->denganInfoDokumen(
                PengajuanTarif::with('penyediaJasa.user')->orderByRaw("CASE status WHEN 'Pending' THEN 0 ELSE 1 END")->latest('id_pengajuan')->take(6)->get()
            ),
        ]);
    }

    public function mitra(Request $request): View
    {
        $filter = $request->query('filter', 'Semua');
        $filter = in_array($filter, ['Semua', 'Dokter Hewan', 'Pet Sitter', 'Menunggu'], true) ? $filter : 'Semua';

        $mitra = PenyediaJasa::with('user')
            ->withCount(['pemesanan as pesanan_berjalan' => fn ($q) => $q->whereIn('status', Pemesanan::kodeStatus(self::SEDANG_BERJALAN))])
            ->when($filter === 'Menunggu', fn ($q) => $q->where('status', PenyediaJasa::STATUS_MENUNGGU))
            ->when(in_array($filter, ['Dokter Hewan', 'Pet Sitter'], true), fn ($q) => $q->jenis($filter))
            ->orderByRaw("CASE status WHEN 'Pending' THEN 0 WHEN 'Disetujui' THEN 1 ELSE 2 END")
            ->orderBy('id_penyedia')
            ->get();

        return view('admin.mitra', $this->dataLayout() + [
            'daftarMitra' => $mitra,
            'filter' => $filter,
            'pengajuanTarif' => $this->denganInfoDokumen(PengajuanTarif::with('penyediaJasa.user')->latest('id_pengajuan')->get()),
        ]);
    }

    public function pelanggan(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));

        $pelanggan = User::where('role', User::ROLE_PEMILIK)
            ->with('hewan')
            ->withCount('pemesanan')
            ->withSum(['pemesanan as total_belanja' => fn ($q) => $q->whereHas('pembayaran', fn ($b) => $b->where('status', 'Lunas'))->where('status', '!=', 'Dibatalkan')], 'total_bayar')
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$cari}%")->orWhere('email', 'like', "%{$cari}%")->orWhere('no_hp', 'like', "%{$cari}%")))
            ->orderBy('nama')
            ->paginate(12)
            ->withQueryString();

        return view('admin.pelanggan', $this->dataLayout() + ['pelanggan' => $pelanggan, 'cari' => $cari]);
    }

    public function pemesanan(Request $request): View
    {
        $filter = $request->query('filter', 'Semua');
        $daftarFilter = ['Semua', 'Siap Dicairkan', 'Tertahan di Admin', 'Sudah Dicairkan', 'Tunai di Lokasi', 'Tunai Diterima Mitra', 'Dibatalkan'];
        $filter = in_array($filter, $daftarFilter, true) ? $filter : 'Semua';
        $cari = trim((string) $request->query('cari', ''));

        $pesanan = Pemesanan::with(['pemilik', 'hewan', 'penyediaJasa.user', 'layanan'])
            ->when($filter !== 'Semua', fn ($q) => $filter === 'Siap Dicairkan'
                ? $q->siapDicairkanAdmin() : $q->where('status_pencairan', $filter))
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('kode_booking', 'like', "%{$cari}%")
                ->orWhereHas('pemilik', fn ($u) => $u->where('nama', 'like', "%{$cari}%"))
                ->orWhereHas('penyediaJasa', fn ($m) => $m->where('nama', 'like', "%{$cari}%"))))
            ->orderByRaw("CASE status_pencairan WHEN 'Siap Dicairkan' THEN 0 ELSE 1 END")
            ->orderByDesc('tanggal')
            ->orderByDesc('id_pemesanan')
            ->paginate(12)
            ->withQueryString();

        $semua = Pemesanan::query();

        return view('admin.pemesanan', $this->dataLayout() + [
            'pesanan' => $pesanan,
            'filter' => $filter,
            'daftarFilter' => $daftarFilter,
            'cari' => $cari,
            'totalPajak' => (clone $semua)->where('status', 'Selesai')->whereHas('pembayaran', fn ($b) => $b->where('status', 'Lunas')->whereIn('metode', array_keys(config('midtrans.kanal', []))))->sum('potongan_pajak'),
            'totalSiapCair' => (clone $semua)->siapDicairkanAdmin()->sum('pendapatan_bersih_mitra'),
            'jumlahSiapCair' => (clone $semua)->siapDicairkanAdmin()->count(),
        ]);
    }

    public function pesan(): View
    {
        return view('admin.pesan', $this->dataLayout() + [
            'pesan' => KontakPesan::orderByRaw("CASE status WHEN 'Baru' THEN 0 ELSE 1 END")->latest('id')->get(),
        ]);
    }

    /* =========================================================
     * Aksi
     * ========================================================= */

    /** Tampilkan / sembunyikan mitra dari katalog pemesanan (data & riwayatnya tetap ada). */
    public function tampilMitra(PenyediaJasa $mitra): RedirectResponse
    {
        $mitra->update(['tampil' => ! $mitra->tampil]);

        return back()->with('status', $mitra->tampil
            ? "{$mitra->nama} ditampilkan lagi di katalog".($mitra->verifikasi === 'Terverifikasi' ? '.' : ' (muncul setelah diverifikasi).')
            : "{$mitra->nama} disembunyikan dari katalog. Riwayat pesanannya tetap tersimpan.");
    }

    /** Setujui / tolak / nonaktifkan mitra. */
    public function verifikasiMitra(Request $request, PenyediaJasa $mitra): RedirectResponse
    {
        $data = $request->validate([
            'keputusan' => ['required', Rule::in(['Terverifikasi', 'Ditolak'])],
        ]);

        if ($data['keputusan'] === $mitra->verifikasi) {
            return back()->with('status', "{$mitra->nama} sudah berstatus {$mitra->verifikasi}.");
        }

        if ($data['keputusan'] === 'Terverifikasi') {
            // Mitra baru tampil di katalog → data minimal harus lengkap
            if (blank($mitra->dokumen) || $mitra->tarif < 50000 || ($mitra->isDokter() && blank($mitra->nama_klinik))) {
                return back()->with('status', "Data {$mitra->nama} belum lengkap (dokumen legal, tarif minimal Rp50.000, atau nama klinik untuk dokter). Minta mitra melengkapi Profil Mitra dulu.");
            }

            $mitra->update(['status' => PenyediaJasa::STATUS_DISETUJUI]);

            return back()->with('status', "{$mitra->nama} berhasil diverifikasi dan sekarang tampil di katalog pemesanan.");
        }

        // Menolak / menonaktifkan: tidak boleh saat mitra sedang menjalankan kunjungan
        if ($mitra->pemesanan()->whereIn('status', Pemesanan::kodeStatus(self::SEDANG_BERJALAN))->exists()) {
            return back()->with('status', "{$mitra->nama} masih punya kunjungan yang sedang berjalan. Tunggu kunjungan selesai sebelum menonaktifkan.");
        }

        $dibatalkan = DB::transaction(function () use ($mitra) {
            // Pesanan yang belum dikonfirmasi otomatis dibatalkan & dana dikembalikan ke pelanggan
            $menunggu = $mitra->pemesanan()->where('status', Pemesanan::kodeStatus('Menunggu Konfirmasi'))->lockForUpdate()->get();
            $menunggu->each(fn (Pemesanan $p) => $p->batalkan('Mitra dinonaktifkan oleh Admin GoPet. Dana dikembalikan penuh.'));

            $mitra->update(['status' => PenyediaJasa::STATUS_DITOLAK, 'status_ketersediaan' => 'Tidak Tersedia']);

            return $menunggu->count();
        });

        $tambahan = $dibatalkan ? " {$dibatalkan} pesanan yang belum dikonfirmasi dibatalkan otomatis dan dananya dikembalikan." : '';

        return back()->with('status', "{$mitra->nama} dinonaktifkan dan disembunyikan dari katalog.".$tambahan);
    }

    /** Setujui / tolak pengajuan tarif. Kalau disetujui, tarif mitra langsung berubah untuk pesanan berikutnya. */
    public function putuskanTarif(Request $request, PengajuanTarif $pengajuan): RedirectResponse
    {
        $data = $request->validate([
            'keputusan' => ['required', Rule::in(['Disetujui', 'Ditolak'])],
            'catatan_admin' => ['nullable', 'string', 'max:500', Rule::requiredIf($request->input('keputusan') === 'Ditolak')],
        ], [
            'catatan_admin.required' => 'Tuliskan alasan penolakan supaya mitra tahu apa yang perlu diperbaiki.',
        ]);

        $hasil = DB::transaction(function () use ($pengajuan, $data) {
            // Kunci baris supaya pengajuan tidak diputuskan dua kali bersamaan
            $p = PengajuanTarif::whereKey($pengajuan->id)->lockForUpdate()->first();
            if ($p->status !== 'Menunggu') {
                return 'sudah';
            }

            $p->update(['status' => $data['keputusan'], 'catatan_admin' => $data['catatan_admin'] ?? null]);

            if ($data['keputusan'] === 'Disetujui') {
                // Pesanan yang sudah dibayar tetap memakai tarif lama
                $p->penyediaJasa()->update(['tarif' => $p->tarif_baru]);
            }

            return $data['keputusan'];
        });

        $nama = $pengajuan->penyediaJasa->nama;

        return back()->with('status', match ($hasil) {
            'sudah' => 'Pengajuan ini sudah diputuskan sebelumnya.',
            'Disetujui' => "Tarif {$nama} disetujui menjadi Rp".number_format($pengajuan->tarif_baru, 0, ',', '.').'. Berlaku untuk pesanan berikutnya.',
            default => "Pengajuan tarif {$nama} ditolak. Catatan sudah dikirim ke mitra.",
        });
    }

    /** Lihat (inline) atau unduh surat persetujuan klinik. File disimpan privat, hanya admin & pemiliknya yang bisa membuka. */
    public function dokumenTarif(Request $request, PengajuanTarif $pengajuan): Response|RedirectResponse
    {
        $berkas = $pengajuan->berkasDokumen();
        if (! $berkas) {
            return back()->with('status', 'File dokumen pengajuan ini tidak ditemukan.');
        }

        $nama = $pengajuan->namaFileDokumen();

        return $request->boolean('lihat')
            ? response()->file($berkas, ['Content-Disposition' => 'inline; filename="'.addslashes($nama).'"'])
            : response()->download($berkas, $nama);
    }

    /** Cairkan hak bersih 1 pesanan ke mitra. */
    public function cairkan(Pemesanan $pemesanan): RedirectResponse
    {
        $berhasil = DB::transaction(function () use ($pemesanan) {
            $p = Pemesanan::whereKey($pemesanan->id)->lockForUpdate()->first();

            return $this->bisaDicairkan($p) && $p->update(['status_pencairan' => 'Sudah Dicairkan', 'waktu_pencairan' => now()]);
        });

        return back()->with('status', $berhasil
            ? "Dana Rp".number_format($pemesanan->pendapatan_bersih_mitra, 0, ',', '.')." untuk {$pemesanan->kode_booking} dicatat sebagai disalurkan ke {$pemesanan->penyediaJasa->nama}. Tidak ada transfer otomatis."
            : "{$pemesanan->kode_booking} belum bisa dicairkan (bukan pembayaran online yang memenuhi syarat, belum selesai, belum lunas, atau sudah dicatat).");
    }

    /** Cairkan semua dana yang sudah siap. */
    public function cairkanSemua(): RedirectResponse
    {
        [$jumlah, $total] = DB::transaction(function () {
            $siap = Pemesanan::siapDicairkanAdmin()->lockForUpdate()->get()->filter(fn ($p) => $this->bisaDicairkan($p));
            $siap->each(fn ($p) => $p->update(['status_pencairan' => 'Sudah Dicairkan', 'waktu_pencairan' => now()]));

            return [$siap->count(), $siap->sum('pendapatan_bersih_mitra')];
        });

        return back()->with('status', $jumlah
            ? "{$jumlah} pencairan dicatat (tanpa transfer otomatis), total Rp".number_format($total, 0, ',', '.').'.'
            : 'Tidak ada dana yang siap dicairkan.');
    }

    public function tindakPesan(KontakPesan $kontak): RedirectResponse
    {
        $kontak->update(['status' => 'Ditindaklanjuti']);

        return back()->with('status', "Pesan dari {$kontak->nama_lengkap} ditandai sudah ditindaklanjuti.");
    }

    /* =========================================================
     * Bantuan
     * ========================================================= */

    /** Syarat pencairan: layanan selesai, pembayaran lunas, dan statusnya masih "Siap Dicairkan". */
    private function bisaDicairkan(?Pemesanan $p): bool
    {
        return $p?->bisaDicairkanAdmin() ?? false;
    }

    /** Angka kecil di menu samping (badge). */
    private function dataLayout(): array
    {
        return [
            'badge' => [
                'mitra' => PenyediaJasa::where('status', PenyediaJasa::STATUS_MENUNGGU)->count() + PengajuanTarif::where('status', PengajuanTarif::kodeStatus('Menunggu'))->count(),
                'pemesanan' => Pemesanan::siapDicairkanAdmin()->count(),
                'pesan' => KontakPesan::where('status', 'Baru')->count(),
            ],
        ];
    }

    /** Tambahkan info apakah file surat benar-benar ada & jenisnya (gambar/pdf) untuk pratinjau. */
    private function denganInfoDokumen(Collection $pengajuan): Collection
    {
        return $pengajuan->each(function (PengajuanTarif $p) {
            $ada = $p->berkasDokumen() !== null;
            $ext = strtolower(pathinfo($p->namaFileDokumen(), PATHINFO_EXTENSION));
            $p->setAttribute('dokumen_ada', $ada);
            $p->setAttribute('dokumen_jenis', ! $ada ? null : ($ext === 'pdf' ? 'pdf' : 'gambar'));
        });
    }

    /** Dana masuk, hak bersih mitra, dan pajak per bulan (6 bulan terakhir). */
    private function trenBulanan(Collection $pesanan): array
    {
        $hasil = [];
        for ($i = 5; $i >= 0; $i--) {
            $bulan = Carbon::now()->startOfMonth()->subMonths($i);
            $diBulan = $pesanan->filter(fn ($p) => $p->status_pembayaran === 'Lunas' && $p->status !== 'Dibatalkan'
                && \App\Support\Midtrans::dukung($p->metode_pembayaran)
                && Carbon::parse($p->tanggal)->isSameMonth($bulan));
            $selesai = $diBulan->where('status', 'Selesai');

            $hasil[] = [
                'label' => $bulan->translatedFormat('M'),
                'ket' => $bulan->translatedFormat('F Y'),
                'escrow' => (int) $diBulan->sum('total_bayar'),
                'bersihMitra' => (int) $selesai->sum('pendapatan_bersih_mitra'),
                'pajak' => (int) $selesai->sum('potongan_pajak'),
            ];
        }

        return $hasil;
    }

    /** Total pembayaran per metode (nama dipendekkan supaya muat di grafik). */
    private function perMetode(Collection $lunas): array
    {
        $singkat = ['BCA Virtual Account' => 'BCA VA', 'Mandiri Virtual Account' => 'Mandiri VA', 'Tunai (Cash)' => 'Tunai'];

        return $lunas->groupBy('metode_pembayaran')
            ->map(fn ($grup, $metode) => [
                'label' => $singkat[$metode] ?? $metode,
                'nilai' => (int) $grup->sum('total_bayar'),
                'ket' => $grup->count().' transaksi',
            ])
            ->sortByDesc('nilai')
            ->values()
            ->all();
    }
}
