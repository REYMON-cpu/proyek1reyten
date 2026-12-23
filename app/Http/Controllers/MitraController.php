<?php

namespace App\Http\Controllers;

use App\Models\Pemesanan;
use App\Models\PengajuanTarif;
use App\Models\PenyediaJasa;
use App\Models\RekamMedis;
use App\Support\GeoJarak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Dashboard mitra (dokter hewan & pet sitter).
 * Semua data selalu dibatasi ke milik mitra yang sedang login.
 */
class MitraController extends Controller
{
    // =====================================================================
    // HALAMAN
    // =====================================================================

    public function dashboard(Request $request): View
    {
        Pemesanan::batalkanYangKedaluwarsa();

        $mitra = $this->mitra($request);
        $pesanan = $this->pesananSaya($mitra);

        return view('mitra.dashboard', [
            'mitra' => $mitra,
            'ringkasan' => $this->ringkasanKeuangan($pesanan),
            'jumlahMenunggu' => $pesanan->where('status', 'Menunggu Konfirmasi')->count(),
            'jumlahAktif' => $pesanan->whereIn('status', ['Diterima', 'Dalam Perjalanan', 'Sedang Dilayani'])->count(),
            'jumlahSelesai' => $pesanan->where('status', 'Selesai')->count(),
            // Antrian: yang masih berjalan dulu (urut jadwal terdekat)
            'antrian' => $pesanan->filter(fn ($p) => $p->isAktif())
                ->sortBy(fn ($p) => $p->tanggal->format('Y-m-d').' '.$p->jam)
                ->take(5)
                ->values(),
            'grafik' => $this->dataGrafik($pesanan),
        ]);
    }

    public function jadwal(Request $request): View
    {
        Pemesanan::batalkanYangKedaluwarsa();

        $mitra = $this->mitra($request);

        return view('mitra.jadwal', [
            'mitra' => $mitra,
            'pesanan' => $this->pesananSaya($mitra),
        ]);
    }

    public function rekamMedis(Request $request): View
    {
        $mitra = $this->mitra($request);

        return view('mitra.rekam-medis', [
            'mitra' => $mitra,
            // Pesanan selesai yang belum punya catatan (misal data lama)
            'perluCatatan' => $mitra->pemesanan()
                ->with(['hewan', 'pemilik', 'layanan'])
                ->where('status', 'Selesai')
                // pesanan lama Proyek 1 (tanpa kode booking) catatannya sudah ada di arsip lama
                ->whereNotNull('kode_booking')
                ->whereDoesntHave('rekamMedis')
                ->orderByDesc('tanggal')
                ->get(),
            'arsip' => $mitra->rekamMedis()
                ->with(['hewan.pemilik', 'pemilik'])
                ->orderByDesc('id')
                ->get(),
        ]);
    }

    public function keuangan(Request $request): View
    {
        $mitra = $this->mitra($request);
        $pesanan = $this->pesananSaya($mitra);

        return view('mitra.keuangan', [
            'mitra' => $mitra,
            'ringkasan' => $this->ringkasanKeuangan($pesanan),
            'transaksi' => $pesanan->where('status', '!=', 'Dibatalkan')->values(),
            'grafik' => $this->dataGrafik($pesanan),
        ]);
    }

    public function tarif(Request $request): View
    {
        $mitra = $this->mitra($request);

        return view('mitra.tarif', [
            'mitra' => $mitra,
            'riwayatPengajuan' => $mitra->pengajuanTarif()->latest()->get(),
            'adaYangMenunggu' => $mitra->pengajuanTarif()->where('status', PengajuanTarif::kodeStatus('Menunggu'))->exists(),
        ]);
    }

    public function profil(Request $request): View
    {
        $mitra = $this->mitra($request);

        return view('mitra.profil', [
            'mitra' => $mitra,
            'lokasi' => config('gopet.lokasi_bandung'),
        ]);
    }

    /** Link /mitra/chat → buka dashboard dengan jendela chat langsung terbuka. */
    public function chat(Request $request): RedirectResponse
    {
        $this->mitra($request);

        return redirect()->route('mitra.dashboard')->with('buka_chat', (int) $request->query('pemilik', 0) ?: true);
    }

    /** HP mitra mengirim lokasi asli selama perjalanan (dipanggil otomatis dari browser). */
    public function kirimGps(Request $request, Pemesanan $pemesanan)
    {
        $mitra = $this->mitra($request);
        $this->pastikanPesananSaya($mitra, $pemesanan);

        if ($pemesanan->status !== 'Dalam Perjalanan') {
            return response()->json(['ok' => false, 'pesan' => 'Lokasi hanya dikirim saat Dalam Perjalanan.'], 422);
        }

        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $pemesanan->update(['mitra_lat' => $data['lat'], 'mitra_lng' => $data['lng'], 'gps_asli_pada' => now()]);

        return response()->json(['ok' => true, 'posisi' => $pemesanan->posisiSekarang()]);
    }

    // =====================================================================
    // AKSI PESANAN
    // =====================================================================

    /** Terima → Berangkat → Mulai layanan. "Selesai" lewat selesaikan() karena wajib isi catatan. */
    public function ubahStatus(Request $request, Pemesanan $pemesanan): RedirectResponse
    {
        $mitra = $this->mitra($request);
        $this->pastikanPesananSaya($mitra, $pemesanan);

        $tujuan = $request->validate(['status' => ['required', Rule::in(['Diterima', 'Dalam Perjalanan', 'Sedang Dilayani'])]])['status'];

        if ($pemesanan->statusBerikutnya() !== $tujuan) {
            return back()->with('status', "Status {$pemesanan->kode_booking} sekarang \"{$pemesanan->status}\", tidak bisa langsung menjadi \"{$tujuan}\".");
        }

        $hariIni = today()->toDateString();
        $tanggal = $pemesanan->tanggal->toDateString();

        if ($tujuan === 'Diterima') {
            if ($mitra->verifikasi !== 'Terverifikasi') {
                return back()->with('status', 'Akun Anda belum terverifikasi admin, jadi belum bisa menerima pesanan.');
            }
            if ($tanggal < $hariIni) {
                return back()->with('status', "Jadwal {$pemesanan->kode_booking} sudah lewat. Silakan tolak pesanan ini.");
            }
            if (! $pemesanan->siapDikonfirmasiMitra()) {
                return back()->with('status', "Pesanan {$pemesanan->kode_booking} belum dibayar pemilik ({$pemesanan->status_pembayaran}). Tunggu sampai lunas.");
            }
            $pemesanan->update(['status' => 'Diterima']);

            return back()->with('status', "Pesanan {$pemesanan->kode_booking} diterima. Pemilik sudah bisa melihat konfirmasinya.");
        }

        if ($tujuan === 'Dalam Perjalanan') {
            if ($tanggal > $hariIni) {
                return back()->with('status', "Jadwal {$pemesanan->kode_booking} baru tanggal {$pemesanan->tanggal->translatedFormat('d M Y')}. Tombol berangkat aktif di hari kunjungan.");
            }
            if ($this->adaKunjunganBerjalan($mitra, $pemesanan->id)) {
                return back()->with('status', 'Selesaikan dulu kunjungan yang sedang berjalan sebelum berangkat ke pesanan lain.');
            }

            // Rute jalan raya diambil di luar transaksi (memanggil layanan peta)
            $asalLat = $mitra->lat;
            $asalLng = $mitra->lng;
            $ruteJalan = \App\Support\RuteJalan::ambil($asalLat, $asalLng, (float) $pemesanan->tujuan_lat, (float) $pemesanan->tujuan_lng);

            DB::transaction(function () use ($pemesanan, $mitra, $ruteJalan, $asalLat, $asalLng) {
                $jarak = $ruteJalan['jarak_km'] ?? GeoJarak::jarakKm($asalLat, $asalLng, (float) $pemesanan->tujuan_lat, (float) $pemesanan->tujuan_lng);
                $pemesanan->update([
                    'status' => 'Dalam Perjalanan',
                    'mitra_lat' => $mitra->lat,
                    'mitra_lng' => $mitra->lng,
                    'jarak_km' => $jarak,
                    'eta_menit' => GeoJarak::etaMenit($jarak),
                    'progress_rute' => 0,
                    'berangkat_pada' => now(),
                    'gps_asli_pada' => null,
                    'rute_waypoints' => $ruteJalan['titik'] ?? Pemesanan::ruteGarisLurus($asalLat, $asalLng, (float) $pemesanan->tujuan_lat, (float) $pemesanan->tujuan_lng),
                ]);
                $mitra->update(['status_ketersediaan' => 'Dalam Perjalanan']);
            });

            return back()->with('status', "Anda berangkat ke rumah {$pemesanan->pemilik->name}. Pemilik bisa memantau posisi Anda di Lacak GPS.");
        }

        // Sedang Dilayani = sudah tiba di rumah pemilik
        DB::transaction(function () use ($pemesanan, $mitra) {
            $pemesanan->update([
                'status' => 'Sedang Dilayani',
                'mitra_lat' => $pemesanan->tujuan_lat,
                'mitra_lng' => $pemesanan->tujuan_lng,
                'jarak_km' => 0,
                'eta_menit' => 0,
                'progress_rute' => 1,
            ]);
            $mitra->update(['status_ketersediaan' => 'Sedang Memeriksa']);
        });

        return back()->with('status', "Layanan untuk {$pemesanan->hewan->nama_hewan} dimulai.");
    }

    /** Selesaikan layanan sekaligus menulis rekam medis / catatan harian. */
    public function selesaikan(Request $request, Pemesanan $pemesanan): RedirectResponse
    {
        $mitra = $this->mitra($request);
        $this->pastikanPesananSaya($mitra, $pemesanan);

        if ($pemesanan->status !== 'Sedang Dilayani') {
            return back()->with('status', "Pesanan {$pemesanan->kode_booking} belum dalam tahap dilayani.");
        }

        if (! in_array($pemesanan->status_pembayaran, [Pemesanan::BAYAR_LUNAS, Pemesanan::BAYAR_TUNAI], true)) {
            return back()->with('status', 'Pembayaran belum terkonfirmasi. Layanan belum dapat diselesaikan.');
        }

        $data = $this->validasiCatatan($request, $mitra);

        DB::transaction(function () use ($pemesanan, $mitra, $data) {
            $tunai = $pemesanan->metode_pembayaran === 'Tunai (Cash)';

            $pemesanan->update([
                'status' => 'Selesai',
                // Pembayaran tunai diterima langsung oleh mitra, bukan escrow admin.
                'status_pencairan' => $tunai ? 'Tunai Diterima Mitra' : 'Siap Dicairkan',
            ]);
            // Uang tunai diterima mitra di lokasi → dianggap lunas
            $pemesanan->catatPembayaran([
                'metode' => $pemesanan->metode_pembayaran,
                'status' => 'Lunas',
                'waktu_bayar' => $pemesanan->waktu_bayar ?? ($tunai ? now() : null),
            ]);

            $this->buatCatatan($mitra, $pemesanan, $data);

            if (! $this->adaKunjunganBerjalan($mitra)) {
                $mitra->update(['status_ketersediaan' => 'Tersedia']);
            }
        });

        $info = $pemesanan->metode_pembayaran === 'Tunai (Cash)'
            ? 'Pembayaran tunai dicatat diterima mitra; tidak ada pencairan admin.'
            : 'Dana siap dicatat penyalurannya oleh admin.';
        return back()->with('status', "Kunjungan {$pemesanan->kode_booking} selesai dan catatan tersimpan. {$info}");
    }

    /** Tulis catatan untuk pesanan Selesai yang belum punya catatan. */
    public function tulisCatatan(Request $request, Pemesanan $pemesanan): RedirectResponse
    {
        $mitra = $this->mitra($request);
        $this->pastikanPesananSaya($mitra, $pemesanan);

        if ($pemesanan->status !== 'Selesai' || $pemesanan->rekamMedis()->exists()) {
            return back()->with('status', 'Catatan hanya bisa ditulis sekali untuk pesanan yang sudah selesai.');
        }

        $this->buatCatatan($mitra, $pemesanan, $this->validasiCatatan($request, $mitra));

        return back()->with('status', "Catatan untuk {$pemesanan->hewan->nama_hewan} berhasil disimpan.");
    }

    /** Mitra menolak pesanan yang belum dikonfirmasi. */
    public function tolak(Request $request, Pemesanan $pemesanan): RedirectResponse
    {
        $mitra = $this->mitra($request);
        $this->pastikanPesananSaya($mitra, $pemesanan);

        if ($pemesanan->status !== 'Menunggu Konfirmasi') {
            return back()->with('status', 'Hanya pesanan yang menunggu konfirmasi yang bisa ditolak.');
        }

        $data = $request->validate(['alasan_batal' => ['nullable', 'string', 'max:255']]);
        $pemesanan->batalkan('Ditolak mitra: '.(($data['alasan_batal'] ?? null) ?: 'jadwal tidak tersedia'));

        return back()->with('status', "Pesanan {$pemesanan->kode_booking} ditolak. Pembayaran pemilik otomatis dikembalikan.");
    }

    // =====================================================================
    // KETERSEDIAAN, TARIF, PROFIL
    // =====================================================================

    public function ubahKetersediaan(Request $request): RedirectResponse
    {
        $mitra = $this->mitra($request);
        $status = $request->validate(['status' => ['required', 'in:Tersedia,Tidak Tersedia']])['status'];

        if ($this->adaKunjunganBerjalan($mitra)) {
            return back()->with('status', 'Status otomatis mengikuti kunjungan yang sedang berjalan. Selesaikan kunjungan dulu.');
        }

        $mitra->update(['status_ketersediaan' => $status]);

        return back()->with('status', "Status ketersediaan diubah menjadi \"{$status}\".");
    }

    public function ajukanTarif(Request $request): RedirectResponse
    {
        $mitra = $this->mitra($request);

        if ($mitra->verifikasi !== 'Terverifikasi') {
            return back()->with('status', 'Pengajuan tarif bisa dilakukan setelah akun diverifikasi admin. Tarif awal bisa diatur di menu Profil.');
        }

        if ($mitra->pengajuanTarif()->where('status', PengajuanTarif::kodeStatus('Menunggu'))->exists()) {
            return back()->with('status', 'Masih ada pengajuan tarif yang menunggu keputusan admin.');
        }

        $data = $request->validate([
            'tarif_baru' => ['required', 'integer', 'min:50000', 'max:2000000', Rule::notIn([$mitra->tarif])],
            'asal_klinik' => ['required', 'string', 'max:150'],
            'nomor_surat_klinik' => ['required', 'string', 'max:100'],
            'alasan' => ['required', 'string', 'max:1000'],
            'dokumen' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'tarif_baru.not_in' => 'Tarif baru harus berbeda dari tarif saat ini.',
            'dokumen.required' => 'Wajib mengunggah surat persetujuan resmi dari klinik (PDF/JPG/PNG).',
            'dokumen.max' => 'Ukuran dokumen maksimal 5 MB.',
        ]);

        $file = $request->file('dokumen');
        $kb = max(1, (int) round($file->getSize() / 1024));

        $mitra->pengajuanTarif()->create([
            'jenis' => PenyediaJasa::kodeJenis($mitra->jenis),
            'tarif_lama' => $mitra->tarif,
            'tarif_baru' => $data['tarif_baru'],
            'asal_klinik' => $data['asal_klinik'],
            'nomor_surat_klinik' => $data['nomor_surat_klinik'],
            'alasan' => $data['alasan'],
            // Disimpan di storage privat (tidak bisa dibuka langsung lewat URL publik)
            'dokumen' => $file->store('surat-klinik'),
            'dokumen_nama' => $file->getClientOriginalName(),
            'dokumen_ukuran' => $kb >= 1024 ? round($kb / 1024, 1).' MB' : $kb.' KB',
            'status' => 'Menunggu',
        ]);

        return back()->with('status', 'Pengajuan beserta surat persetujuan klinik berhasil dikirim ke Admin GoPet.');
    }

    /** Unduh dokumen pengajuan milik sendiri. */
    public function unduhDokumen(Request $request, PengajuanTarif $pengajuan): \Symfony\Component\HttpFoundation\Response
    {
        $mitra = $this->mitra($request);
        abort_unless($pengajuan->id_penyedia === $mitra->id, 404);

        $berkas = $pengajuan->berkasDokumen();
        if (! $berkas) {
            return back()->with('status', 'File dokumen pengajuan ini tidak ditemukan.');
        }

        return response()->download($berkas, $pengajuan->namaFileDokumen());
    }

    /** Unggah / ganti foto profil. File lama dihapus supaya tidak menumpuk. */
    public function gantiFoto(Request $request): RedirectResponse
    {
        $mitra = $this->mitra($request);

        $request->validateWithBag('foto', [
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=150,min_height=150'],
        ], [
            'foto.required' => 'Pilih foto terlebih dahulu.',
            'foto.image' => 'Berkas harus berupa gambar (JPG, PNG, atau WEBP).',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'foto.dimensions' => 'Foto minimal 150×150 piksel supaya tidak buram.',
        ]);

        $lama = $mitra->punyaFotoUnggahan() ? $mitra->foto : null;
        $mitra->update(['foto' => $request->file('foto')->store('foto-mitra')]);

        if ($lama) {
            Storage::delete($lama);
        }

        return back()->with('status', 'Foto profil berhasil diperbarui.');
    }

    public function hapusFoto(Request $request): RedirectResponse
    {
        $mitra = $this->mitra($request);

        if ($mitra->punyaFotoUnggahan()) {
            Storage::delete($mitra->foto);
        }
        $mitra->update(['foto' => null]);

        return back()->with('status', 'Foto profil dihapus. Sekarang memakai inisial nama.');
    }

    /** Menyajikan foto unggahan mitra (disimpan di storage, bukan folder public). */
    public function fotoPublik(PenyediaJasa $mitra): \Symfony\Component\HttpFoundation\Response
    {
        abort_unless($mitra->punyaFotoUnggahan() && Storage::exists($mitra->foto), 404);

        return Storage::response($mitra->foto, null, ['Cache-Control' => 'public, max-age=604800']);
    }

    public function simpanProfil(Request $request): RedirectResponse
    {
        $mitra = $this->mitra($request);
        $lokasi = config('gopet.lokasi_bandung');
        $sudahVerifikasi = $mitra->verifikasi === 'Terverifikasi';

        $data = $request->validate([
            'no_hp' => ['required', 'string', 'max:30'],
            'spesialis' => ['required', 'string', 'max:255'],
            'pengalaman_tahun' => ['required', 'integer', 'min:0', 'max:60'],
            'nama_klinik' => ['required', 'string', 'max:255'],
            'alamat_klinik' => ['required', 'string', 'max:255'],
            'lokasi' => ['required', 'integer', 'min:0', 'max:'.(count($lokasi) - 1)],
            'dokumen_ref' => ['required', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
            // Tarif hanya boleh diisi langsung sebelum diverifikasi; setelahnya wajib lewat pengajuan
            'tarif' => [$sudahVerifikasi ? 'exclude' : 'required', 'integer', 'min:50000', 'max:2000000'],
        ]);

        $titik = $lokasi[$data['lokasi']];

        DB::transaction(function () use ($mitra, $data, $titik) {
            $mitra->user?->update(['no_hp' => $data['no_hp'], 'lat' => $titik['lat'], 'lng' => $titik['lng']]);
            $mitra->update([
                'no_hp' => $data['no_hp'],
                'spesialis' => $data['spesialis'],
                'pengalaman' => $data['pengalaman_tahun'],
                'nama_klinik' => $data['nama_klinik'],
                'alamat_klinik' => $data['alamat_klinik'],
                'lokasi_base' => explode(' (', $titik['label'])[0],
                'lat' => $titik['lat'],
                'lng' => $titik['lng'],
                'dokumen' => $data['dokumen_ref'],
                'bio' => $data['bio'] ?? null,
            ] + (isset($data['tarif']) ? ['tarif' => $data['tarif']] : [])
              // Mitra yang ditolak memperbaiki profil → masuk antrean verifikasi admin lagi
              + ($mitra->status === PenyediaJasa::STATUS_DITOLAK ? ['status' => PenyediaJasa::STATUS_MENUNGGU] : []));
        });

        return back()->with('status', $mitra->wasChanged('status')
            ? 'Profil diperbarui dan dikirim ulang ke Admin GoPet untuk diverifikasi.'
            : 'Profil mitra berhasil disimpan.');
    }

    // =====================================================================
    // BANTUAN
    // =====================================================================

    /**
     * Profil mitra milik user yang login.
     * Akun mitra lama yang belum terhubung ke data penyedia_jasa dibuatkan profil baru (menunggu verifikasi),
     * sama seperti saat mendaftar di Proyek 1.
     */
    private function mitra(Request $request): PenyediaJasa
    {
        $user = $request->user();
        $mitra = $user->penyediaJasa ?? PenyediaJasa::create([
            'id_user' => $user->id,
            'nama' => $user->name,
            'jenis' => $user->peran,
            'no_hp' => $user->no_hp ?: '-',
            'spesialis' => $user->peran === 'sitter' ? 'Pet Sitter' : 'Dokter Hewan',
            'pengalaman' => 0,
            'tarif' => 0,
            'status' => PenyediaJasa::STATUS_MENUNGGU,
            'status_ketersediaan' => 'Tidak Tersedia',
        ]);

        return $mitra->load('user');
    }

    private function pesananSaya(PenyediaJasa $mitra)
    {
        return $mitra->pemesanan()
            ->with(['pemilik', 'hewan', 'layanan', 'rekamMedis', 'skriningLuka'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id_pemesanan')
            ->get();
    }

    private function pastikanPesananSaya(PenyediaJasa $mitra, Pemesanan $pemesanan): void
    {
        abort_unless($pemesanan->id_penyedia === $mitra->id, 404);
    }

    /** Apakah mitra sedang di jalan / sedang melayani pesanan lain. */
    private function adaKunjunganBerjalan(PenyediaJasa $mitra, ?int $kecuali = null): bool
    {
        return $mitra->pemesanan()
            ->whereIn('status', Pemesanan::kodeStatus(['Dalam Perjalanan', 'Sedang Dilayani']))
            ->when($kecuali, fn ($q) => $q->where('id_pemesanan', '!=', $kecuali))
            ->exists();
    }

    private function validasiCatatan(Request $request, PenyediaJasa $mitra): array
    {
        return $request->validateWithBag('catatan', [
            'diagnosis' => ['required', 'string', 'max:1000'],
            'tindakan' => ['required', 'string', 'max:1000'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'diagnosis' => $mitra->isDokter() ? 'diagnosis' : 'kondisi hewan',
            'tindakan' => $mitra->isDokter() ? 'tindakan medis' : 'perawatan yang dilakukan',
        ]);
    }

    private function buatCatatan(PenyediaJasa $mitra, Pemesanan $pemesanan, array $data): RekamMedis
    {
        return RekamMedis::create([
            'id_penyedia' => $mitra->id,
            'id_user' => $pemesanan->id_user,
            'id_hewan' => $pemesanan->id_hewan,
            'id_pemesanan' => $pemesanan->id,
            'nama_hewan' => $pemesanan->hewan->nama_hewan,
            'jenis_hewan' => $pemesanan->hewan->jenis,
            'nama_pemilik' => $pemesanan->pemilik->name,
            'tipe' => $mitra->tipeCatatan(),
            'tanggal' => today(),
            'jenis_layanan' => $pemesanan->layanan?->nama_layanan ?? '-',
            'diagnosis' => $data['diagnosis'],
            'tindakan' => $data['tindakan'],
            'catatan' => ($data['catatan'] ?? null) ?: 'Kondisi terpantau stabil selama kunjungan.',
        ]);
    }

    /**
     * Pendapatan dihitung dari pesanan SELESAI (yang benar-benar sudah dikerjakan).
     * Pesanan yang masih berjalan ditampilkan sebagai estimasi.
     */
    private function ringkasanKeuangan($pesanan): array
    {
        $selesai = $pesanan->where('status', 'Selesai');
        $berjalan = $pesanan->filter(fn ($p) => $p->isAktif());

        return [
            'bruto' => $selesai->sum('tarif_layanan'),
            'pajak' => $selesai->sum('potongan_pajak'),
            'transport' => $selesai->sum('biaya_transport'),
            'bersih' => $selesai->sum('pendapatan_bersih_mitra'),
            'sudahCair' => $selesai->where('status_pencairan', 'Sudah Dicairkan')->filter(fn ($p) => \App\Support\Midtrans::dukung($p->metode_pembayaran))->sum('pendapatan_bersih_mitra'),
            'siapCair' => $selesai->filter(fn ($p) => $p->bisaDicairkanAdmin())->sum('pendapatan_bersih_mitra'),
            'estimasiBerjalan' => $berjalan->sum('pendapatan_bersih_mitra'),
        ];
    }

    /** Data grafik bertumpuk: bersih + pajak per pesanan (maks. 8 terakhir, tanpa yang batal). */
    private function dataGrafik($pesanan): array
    {
        return $pesanan->where('status', '!=', 'Dibatalkan')
            ->take(8)
            ->reverse()
            ->map(fn ($p) => [
                'label' => '#'.substr($p->kode_booking, -4),
                'ket' => ($p->hewan?->nama_hewan ?? '-').' · '.$p->status,
                'bagian' => [
                    ['nama' => 'Hak Bersih Mitra', 'nilai' => $p->pendapatan_bersih_mitra, 'warna' => '#14533C'],
                    ['nama' => 'Potongan Pajak (5%)', 'nilai' => $p->potongan_pajak, 'warna' => '#D97706'],
                ],
            ])
            ->values()
            ->all();
    }
}
