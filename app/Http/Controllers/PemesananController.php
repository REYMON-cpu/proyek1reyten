<?php

namespace App\Http\Controllers;

use App\Models\Hewan;
use App\Models\Layanan;
use App\Models\Pemesanan;
use App\Models\PenyediaJasa;
use App\Support\GeoJarak;
use App\Support\Midtrans;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PemesananController extends Controller
{
    /** Halaman pemesanan 3 langkah: lokasi & mitra & anabul → jadwal → pembayaran. */
    public function create(Request $request): View
    {
        $user = $request->user();
        $lokasi = config('gopet.lokasi_bandung');
        $mitra = PenyediaJasa::with('user')->diKatalog()->orderBy('id_penyedia')->get();
        $hewan = $user->hewan()->orderBy('id_hewan')->get();

        // Pilihan awal dari link (misal tombol "Pesan" di kartu mitra)
        $mitraAwal = $mitra->firstWhere('id', (int) $request->query('mitra'));
        $lokasiAwal = (int) $request->query('lokasi', 0);
        $hewanAwal = $hewan->firstWhere('id', (int) $request->query('hewan'));

        // Datang dari Cek Luka → hasil skrining dilampirkan ke pesanan & keluhan diisi ringkasan singkat
        $skrining = $request->integer('skrining') ? $user->skriningLuka()->find($request->integer('skrining')) : null;
        $keluhanAwal = $skrining
            ? "Hasil Cek Luka: {$skrining->label_hasil} ({$skrining->cf_persen}%), urgensi {$skrining->urgensi}. "
            : '';

        return view('pemilik.pesan', [
            'mitraJs' => $mitra->map(fn (PenyediaJasa $m) => [
                'id' => $m->id,
                'nama' => $m->nama,
                'jenis' => $m->jenis_label,
                'klinik' => $m->nama_klinik ?: $m->spesialis,
                'status' => $m->status_ketersediaan,
                'bisaDipesan' => $m->bisaDipesan(),
                'rating' => $m->rating_rata,
                'tarif' => $m->tarif,
                'lat' => $m->lat,
                'lng' => $m->lng,
            ])->values()->all(),
            'layananJs' => Layanan::tampil()->orderBy('id_layanan')->get()
                ->map(fn (Layanan $l) => ['id' => $l->id, 'nama_layanan' => $l->nama_layanan, 'kategori' => $l->kategori, 'durasi_menit' => $l->durasi_menit])->all(),
            'hewan' => $hewan,
            'lokasi' => $lokasi,
            'metodeBayar' => Pemesanan::METODE_PEMBAYARAN,
            'bayarOnline' => Midtrans::aktif(),
            'jamKunjungan' => Pemesanan::JAM_KUNJUNGAN,
            'awal' => [
                'mitra' => $mitraAwal?->bisaDipesan() ? $mitraAwal->id : null,
                'kategori' => $mitraAwal?->jenis_label ?? 'Dokter Hewan',
                'lokasi' => array_key_exists($lokasiAwal, $lokasi) ? $lokasiAwal : 0,
                'hewan' => $hewanAwal?->id ?? $hewan->first()?->id,
                'keluhan' => $keluhanAwal,
            ],
            'skrining' => $skrining,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Jadwal dari pesanan yang tidak dibayar sampai batas waktu dikosongkan dulu
        Pemesanan::batalkanYangKedaluwarsa();

        $user = $request->user();
        $lokasi = config('gopet.lokasi_bandung');

        $data = $request->validate([
            'lokasi' => ['required', 'integer', 'min:0', 'max:'.(count($lokasi) - 1)],
            'penyedia_jasa_id' => ['required', 'integer', 'exists:penyedia_jasa,id_penyedia'],
            'layanan_id' => ['required', 'integer', Rule::exists('layanan', 'id_layanan')->where('tampil', true)],
            'hewan_mode' => ['required', 'in:pilih,baru'],
            // Hewan yang dipilih wajib milik user yang login
            'hewan_id' => ['exclude_unless:hewan_mode,pilih', 'required', 'integer', Rule::exists('hewan', 'id_hewan')->where('id_user', $user->id)],
            'hewan_baru.nama_hewan' => ['exclude_unless:hewan_mode,baru', 'required', 'string', 'max:100'],
            'hewan_baru.jenis' => ['exclude_unless:hewan_mode,baru', 'required', 'in:Kucing,Anjing'],
            'hewan_baru.ras' => ['exclude_unless:hewan_mode,baru', 'nullable', 'string', 'max:120'],
            'hewan_baru.umur' => ['exclude_unless:hewan_mode,baru', 'required', 'string', 'max:60'],
            'hewan_baru.berat_kg' => ['exclude_unless:hewan_mode,baru', 'nullable', 'numeric', 'min:0.1', 'max:120'],
            'hewan_baru.riwayat_penyakit' => ['exclude_unless:hewan_mode,baru', 'nullable', 'string', 'max:500'],
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.today()->addDays(60)->toDateString()],
            'jam' => ['required', Rule::in(Pemesanan::JAM_KUNJUNGAN)],
            'alamat' => ['required', 'string', 'max:500'],
            'patokan' => ['nullable', 'string', 'max:255'],
            'keluhan' => ['nullable', 'string', 'max:1000'],
            'skrining_luka_id' => ['nullable', 'integer', Rule::exists('skrining_luka', 'id_skrining')->where('id_user', $user->id)],
            'metode_pembayaran' => ['required', Rule::in(array_keys(Pemesanan::METODE_PEMBAYARAN))],
        ], [
            'tanggal.after_or_equal' => 'Tanggal kunjungan tidak boleh sebelum hari ini.',
            'tanggal.before_or_equal' => 'Pemesanan hanya bisa untuk 60 hari ke depan.',
            'hewan_id.exists' => 'Anabul yang dipilih tidak ditemukan di akun Anda.',
        ]);

        // Jam kunjungan hari ini tidak boleh yang sudah lewat
        $jamMulai = substr($data['jam'], 0, 5);
        if ($data['tanggal'] === today()->toDateString() && $jamMulai <= now()->format('H:i')) {
            throw ValidationException::withMessages(['jam' => "Jam {$data['jam']} hari ini sudah lewat. Pilih jam lain atau tanggal besok."]);
        }

        $pemesanan = DB::transaction(function () use ($data, $user, $lokasi) {
            // Kunci baris mitra supaya 2 pesanan bersamaan tidak bisa mengambil jadwal yang sama
            $mitra = PenyediaJasa::with('user')->lockForUpdate()->findOrFail($data['penyedia_jasa_id']);
            $layanan = Layanan::findOrFail($data['layanan_id']);
            if (! empty($data['skrining_luka_id'])) {
                $skrining = $user->skriningLuka()->findOrFail($data['skrining_luka_id']);
                if ($skrining->urgensi === 'Darurat Klinik' || $mitra->jenis_label !== 'Dokter Hewan') {
                    throw ValidationException::withMessages(['skrining_luka_id' => 'Skrining ini tidak sesuai untuk layanan kunjungan yang dipilih.']);
                }
                if ($skrining->id_hewan && ($data['hewan_mode'] !== 'pilih' || (int) ($data['hewan_id'] ?? 0) !== (int) $skrining->id_hewan)) {
                    throw ValidationException::withMessages(['hewan_id' => 'Pilih anabul yang sesuai dengan hasil skrining.']);
                }
            }


            if (! $mitra->bisaDipesan()) {
                throw ValidationException::withMessages(['penyedia_jasa_id' => "{$mitra->nama} sedang tidak menerima pesanan. Silakan pilih mitra lain."]);
            }

            if ($layanan->kategori !== $mitra->jenis_label) {
                throw ValidationException::withMessages(['layanan_id' => "Layanan \"{$layanan->nama_layanan}\" tidak tersedia untuk {$mitra->jenis_label}."]);
            }

            $jadwalMitraBentrok = Pemesanan::where('id_penyedia', $mitra->id)
                ->whereDate('tanggal', $data['tanggal'])
                ->where('jam', $data['jam'])
                ->whereIn('status', Pemesanan::kodeStatus(Pemesanan::STATUS_AKTIF))
                ->exists();

            if ($jadwalMitraBentrok) {
                throw ValidationException::withMessages(['jam' => "Jadwal {$mitra->nama} pada tanggal & jam tersebut sudah terisi. Pilih jam lain."]);
            }

            // Anabul: pilih yang sudah ada atau buat baru
            if ($data['hewan_mode'] === 'baru') {
                $baru = $data['hewan_baru'];
                $hewan = Hewan::create([
                    'id_user' => $user->id,
                    'nama_hewan' => $baru['nama_hewan'],
                    'jenis' => $baru['jenis'],
                    'ras' => ($baru['ras'] ?? null) ?: $baru['jenis'].' Domestik',
                    'umur' => $baru['umur'],
                    'berat_kg' => $baru['berat_kg'] ?? null,
                    'riwayat_penyakit' => ($baru['riwayat_penyakit'] ?? null) ?: 'Tidak ada riwayat penyakit khusus',
                ]);
            } else {
                $hewan = Hewan::findOrFail($data['hewan_id']);

                $jadwalHewanBentrok = Pemesanan::where('id_hewan', $hewan->id)
                    ->whereDate('tanggal', $data['tanggal'])
                    ->where('jam', $data['jam'])
                    ->whereIn('status', Pemesanan::kodeStatus(Pemesanan::STATUS_AKTIF))
                    ->exists();

                if ($jadwalHewanBentrok) {
                    throw ValidationException::withMessages(['jam' => "{$hewan->nama_hewan} sudah punya kunjungan lain di tanggal & jam yang sama."]);
                }
            }

            // Biaya dihitung ulang di server (tidak percaya angka dari browser)
            $tujuan = $lokasi[$data['lokasi']];
            // Kalau koordinat mitra belum diisi, pakai titik tengah Kota Bandung
            $mitraLat = $mitra->lat;
            $mitraLng = $mitra->lng;
            $jarak = GeoJarak::jarakKm($mitraLat, $mitraLng, $tujuan['lat'], $tujuan['lng']);
            $tunai = $data['metode_pembayaran'] === 'Tunai (Cash)';

            $pemesanan = Pemesanan::create(Pemesanan::hitungBiaya($mitra->tarif, GeoJarak::ongkosTransport($jarak)) + [
                'kode_booking' => Pemesanan::buatKodeBooking(),
                'id_user' => $user->id,
                'id_hewan' => $hewan->id,
                'id_layanan' => $layanan->id,
                'id_penyedia' => $mitra->id,
                'id_skrining' => $data['skrining_luka_id'] ?? null,
                'tanggal' => $data['tanggal'],
                'jam' => $data['jam'],
                'alamat' => $data['alamat'],
                'patokan' => ($data['patokan'] ?? null) ?: 'Hubungi saat tiba di depan rumah',
                'tujuan_lat' => $tujuan['lat'],
                'tujuan_lng' => $tujuan['lng'],
                'keluhan' => ($data['keluhan'] ?? null) ?: 'Pemeriksaan & perawatan rutin di rumah.',
                // Pesanan baru menunggu konfirmasi dari dokter / sitter
                'status' => 'Menunggu Konfirmasi',
                'status_pencairan' => 'Tertahan di Admin',
                'mitra_lat' => $mitraLat,
                'mitra_lng' => $mitraLng,
                'jarak_km' => $jarak,
                'eta_menit' => GeoJarak::etaMenit($jarak),
                'rute_waypoints' => Pemesanan::ruteGarisLurus($mitraLat, $mitraLng, $tujuan['lat'], $tujuan['lng']), // rute jalan diambil saat mitra berangkat
                'progress_rute' => 0,
                'created_at' => now(),
            ]);

            // Tunai dibayar di lokasi. Non-tunai dibayar lewat Midtrans dan masuk ke Admin GoPet (escrow);
            // tanpa kunci Midtrans di .env, pembayaran non-tunai berjalan dalam mode simulasi (langsung lunas).
            $pemesanan->catatPembayaran([
                'metode' => $data['metode_pembayaran'],
                'status' => match (true) {
                    $tunai => Pemesanan::BAYAR_TUNAI,
                    Midtrans::aktif() => Pemesanan::BAYAR_MENUNGGU,
                    default => Pemesanan::BAYAR_LUNAS,
                },
                'waktu_bayar' => $tunai || Midtrans::aktif() ? null : now(),
            ]);

            return $pemesanan;
        });

        return $pemesanan->menungguBayarOnline()
            ? redirect()->route('pesanan.bayar', $pemesanan)
            : redirect()->route('pesan.berhasil', $pemesanan);
    }

    public function berhasil(Request $request, Pemesanan $pemesanan): View|RedirectResponse
    {
        $this->pastikanMilik($request, $pemesanan);

        // Belum dibayar → kembali ke halaman bayar
        if ($pemesanan->menungguBayarOnline()) {
            return redirect()->route('pesanan.bayar', $pemesanan);
        }

        return view('pemilik.pesan-berhasil', [
            'p' => $pemesanan->load(['penyediaJasa.user', 'hewan', 'layanan']),
        ]);
    }

    public function invoice(Request $request, Pemesanan $pemesanan): View
    {
        $this->pastikanMilik($request, $pemesanan);

        return view('pemilik.invoice', [
            'p' => $pemesanan->load(['penyediaJasa.user', 'hewan', 'layanan', 'pemilik']),
        ]);
    }

    /** Pemilik membatalkan pesanan yang belum dikonfirmasi mitra. */
    public function batal(Request $request, Pemesanan $pemesanan): RedirectResponse
    {
        $this->pastikanMilik($request, $pemesanan);

        if (! $pemesanan->bisaDibatalkan()) {
            return redirect()->route('riwayat')
                ->with('status', "Pesanan {$pemesanan->kode_booking} tidak bisa dibatalkan karena sudah {$pemesanan->status}.");
        }

        $data = $request->validate(['alasan_batal' => ['nullable', 'string', 'max:255']]);

        $sudahBayar = $pemesanan->status_pembayaran === 'Lunas';

        $pemesanan->batalkan(($data['alasan_batal'] ?? null) ?: 'Dibatalkan oleh pemilik hewan');

        $pesan = "Pesanan {$pemesanan->kode_booking} dibatalkan.";
        if ($sudahBayar) {
            $pesan .= ' Dana Rp '.number_format($pemesanan->total_bayar, 0, ',', '.').' dikembalikan ke metode pembayaran Anda.';
        }

        return redirect()->route('riwayat')->with('status', $pesan);
    }

    /** Pesanan milik orang lain dianggap tidak ada (404). */
    private function pastikanMilik(Request $request, Pemesanan $pemesanan): void
    {
        abort_unless($pemesanan->id_user === $request->user()->id, 404);
    }
}
