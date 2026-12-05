<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Support\Midtrans;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;

/**
 * Pembayaran online lewat Midtrans Snap.
 *   1. Pemilik membuka halaman bayar → jendela Midtrans (QRIS / VA / GoPay / OVO) terbuka.
 *   2. Selesai bayar → kembali ke "cek status" yang menanyakan hasilnya langsung ke Midtrans.
 *   3. Midtrans juga mengirim notifikasi (webhook) ke /midtrans/notifikasi.
 */
class PembayaranController extends Controller
{
    public function bayar(Request $request, Pemesanan $pemesanan): View|RedirectResponse
    {
        $this->pastikanMilik($request, $pemesanan);

        // Sinkronkan dulu: siapa tahu sudah dibayar dari HP / tab lain
        $this->sinkron($pemesanan);

        if (! $pemesanan->menungguBayarOnline()) {
            return $pemesanan->siapDikonfirmasiMitra()
                ? redirect()->route('pesan.berhasil', $pemesanan)
                : redirect()->route('riwayat')->with('status', "Pesanan {$pemesanan->kode_booking} sudah {$pemesanan->status} ({$pemesanan->status_pembayaran}).");
        }

        if (! Midtrans::aktif()) {
            return redirect()->route('riwayat')->with('status', 'Pembayaran online belum diatur (MIDTRANS_SERVER_KEY & MIDTRANS_CLIENT_KEY di .env masih kosong).');
        }

        $bayar = $pemesanan->pembayaran;

        if (! $bayar->snapMasihBerlaku()) {
            try {
                $transaksi = Midtrans::buatTransaksi($pemesanan);
            } catch (RuntimeException $e) {
                Log::warning("Midtrans: gagal membuat transaksi {$pemesanan->kode_booking} — {$e->getMessage()}");

                return view('pemilik.bayar', ['p' => $pemesanan, 'galat' => $e->getMessage()]);
            }

            $pemesanan->catatPembayaran([
                'status' => Pemesanan::BAYAR_MENUNGGU,
                'midtrans_order_id' => $transaksi['order_id'],
                'snap_token' => $transaksi['token'],
                'snap_redirect_url' => $transaksi['redirect_url'],
                'snap_dibuat_pada' => now(),
                'kedaluwarsa_pada' => $transaksi['kedaluwarsa_pada'],
                'midtrans_status' => null,
                'midtrans_tipe' => null,
            ]);
            $bayar = $pemesanan->pembayaran;
        }

        return view('pemilik.bayar', [
            'p' => $pemesanan,
            'snapToken' => $bayar->snap_token,
            'galat' => null,
        ]);
    }

    /** Tanya status ke Midtrans lalu arahkan pemilik ke halaman yang sesuai. */
    public function cek(Request $request, Pemesanan $pemesanan): RedirectResponse
    {
        $this->pastikanMilik($request, $pemesanan);

        $status = $this->sinkron($pemesanan);
        $kode = $pemesanan->kode_booking;

        return match ($status) {
            Pemesanan::BAYAR_LUNAS => redirect()->route('pesan.berhasil', $pemesanan),
            Pemesanan::BAYAR_KEDALUWARSA => redirect()->route('riwayat')->with('status', "Batas waktu pembayaran {$kode} habis, pesanan dibatalkan otomatis. Silakan pesan ulang."),
            Pemesanan::BAYAR_GAGAL => redirect()->route('riwayat')->with('status', "Pembayaran {$kode} gagal atau dibatalkan. Tekan \"Bayar Sekarang\" untuk mencoba lagi."),
            'Dibatalkan', 'Dikembalikan' => redirect()->route('riwayat'),
            default => redirect()->route('riwayat')->with('status', "Pembayaran {$kode} belum diterima. Selesaikan pembayaran lalu tekan \"Cek Status\"."),
        };
    }

    /** Webhook dari Midtrans (Dashboard → Settings → Payment → Notification URL). */
    public function notifikasi(Request $request): JsonResponse
    {
        $data = $request->all();

        if (! Midtrans::aktif() || ! Midtrans::tandaTanganSah($data)) {
            return response()->json(['pesan' => 'Tanda tangan tidak valid'], 403);
        }

        $bayar = Pembayaran::where('midtrans_order_id', $data['order_id'] ?? '')->first();
        if (! $bayar) {
            // Order lama / bukan milik GoPet: tetap 200 supaya Midtrans tidak mengirim ulang terus
            return response()->json(['pesan' => 'Order tidak dikenal, diabaikan']);
        }

        DB::transaction(function () use ($bayar, $data) {
            $pemesanan = Pemesanan::lockForUpdate()->findOrFail($bayar->id_pemesanan);
            $pemesanan->terapkanStatusMidtrans($data);
        });

        return response()->json(['pesan' => 'OK']);
    }

    /** Ambil status terbaru transaksi pesanan dari Midtrans (kalau ada). */
    private function sinkron(Pemesanan $pemesanan): string
    {
        $orderId = $pemesanan->pembayaran?->midtrans_order_id;

        if (! $orderId || ! Midtrans::aktif() || ! $pemesanan->menungguBayarOnline()) {
            return $pemesanan->status_pembayaran;
        }

        try {
            $data = Midtrans::status($orderId);
        } catch (RuntimeException $e) {
            Log::info("Midtrans: cek status {$orderId} gagal — {$e->getMessage()}");

            return $pemesanan->status_pembayaran;
        }

        // 404 = pembeli belum memilih metode di jendela Snap, transaksi belum tercatat
        if (($data['status_code'] ?? null) === '404') {
            return $pemesanan->status_pembayaran;
        }

        return DB::transaction(function () use ($pemesanan, $data) {
            $terkunci = Pemesanan::lockForUpdate()->findOrFail($pemesanan->id);
            $hasil = $terkunci->terapkanStatusMidtrans($data);
            $pemesanan->refresh();

            return $hasil;
        });
    }

    /** Pesanan milik orang lain dianggap tidak ada (404). */
    private function pastikanMilik(Request $request, Pemesanan $pemesanan): void
    {
        abort_unless($pemesanan->id_user === $request->user()->id, 404);
    }
}
