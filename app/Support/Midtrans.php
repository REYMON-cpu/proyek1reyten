<?php

namespace App\Support;

use App\Models\Pemesanan;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Penghubung ke payment gateway Midtrans (Snap + Core API status).
 * Dokumentasi: https://docs.midtrans.com
 */
class Midtrans
{
    /** Midtrans dipakai kalau Server Key & Client Key sudah diisi di .env. */
    public static function aktif(): bool
    {
        return filled(config('midtrans.server_key')) && filled(config('midtrans.client_key'));
    }

    /** Metode yang dibayar lewat Midtrans (selain tunai). */
    public static function dukung(string $metode): bool
    {
        return array_key_exists($metode, config('midtrans.kanal'));
    }

    /**
     * Buat transaksi Snap untuk pesanan → ['token' => ..., 'redirect_url' => ..., 'order_id' => ...].
     * order_id Midtrans harus unik, jadi kode booking diberi akhiran (bayar ulang = order_id baru).
     */
    public static function buatTransaksi(Pemesanan $pemesanan): array
    {
        $pemesanan->loadMissing(['pemilik', 'layanan', 'penyediaJasa']);
        $orderId = $pemesanan->kode_booking.'-'.strtoupper(base_convert((string) now()->getTimestampMs(), 10, 36));
        $menit = config('midtrans.batas_bayar_menit');

        $muatan = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => (int) $pemesanan->total_bayar,
            ],
            // Total harus sama dengan jumlah item, jadi dikirim 1 baris saja
            'item_details' => [[
                'id' => 'LAYANAN-'.$pemesanan->id_layanan,
                'price' => (int) $pemesanan->total_bayar,
                'quantity' => 1,
                'name' => mb_substr(($pemesanan->layanan?->nama_layanan ?? 'Layanan GoPet').' - '.$pemesanan->kode_booking, 0, 50),
            ]],
            'customer_details' => [
                'first_name' => mb_substr((string) $pemesanan->pemilik?->nama, 0, 50),
                'email' => $pemesanan->pemilik?->email,
                'phone' => $pemesanan->pemilik?->no_hp,
            ],
            'enabled_payments' => config('midtrans.kanal')[$pemesanan->metode_pembayaran] ?? null,
            'expiry' => ['unit' => 'minute', 'duration' => $menit],
            'callbacks' => ['finish' => route('pesanan.bayar.cek', $pemesanan)],
        ];
        $muatan = array_filter($muatan, fn ($v) => $v !== null);

        $jawaban = self::kirim(fn (PendingRequest $http) => $http->post(config('midtrans.snap_url').'/transactions', $muatan));

        if (empty($jawaban['token'])) {
            $pesan = implode(' ', (array) ($jawaban['error_messages'] ?? ['Tidak ada token dari Midtrans.']));
            throw new RuntimeException('Midtrans menolak transaksi: '.$pesan);
        }

        return [
            'order_id' => $orderId,
            'token' => $jawaban['token'],
            'redirect_url' => $jawaban['redirect_url'] ?? null,
            'kedaluwarsa_pada' => now()->addMinutes($menit),
        ];
    }

    /** Status transaksi langsung dari Midtrans (dipakai tombol "Cek Status" & verifikasi webhook). */
    public static function status(string $orderId): array
    {
        return self::kirim(fn (PendingRequest $http) => $http->get(config('midtrans.api_url').'/'.rawurlencode($orderId).'/status'));
    }

    /** Batalkan transaksi yang belum dibayar (dipanggil saat pesanan dibatalkan). Gagal pun tidak masalah. */
    public static function batalkan(string $orderId): void
    {
        try {
            self::kirim(fn (PendingRequest $http) => $http->post(config('midtrans.api_url').'/'.rawurlencode($orderId).'/cancel'));
        } catch (RuntimeException $e) {
            Log::info("Midtrans: batal {$orderId} dilewati — {$e->getMessage()}");
        }
    }

    /**
     * Notifikasi (webhook) asli dari Midtrans punya signature_key =
     * SHA512(order_id + status_code + gross_amount + Signature Secret Key).
     * (Sejak 28 Okt 2026 Signature Secret Key terpisah dari Server Key.)
     */
    public static function tandaTanganSah(array $data): bool
    {
        $harus = hash('sha512',
            ($data['order_id'] ?? '').($data['status_code'] ?? '').($data['gross_amount'] ?? '').config('midtrans.signature_key'));

        return isset($data['signature_key']) && hash_equals($harus, (string) $data['signature_key']);
    }

    /** Status Midtrans → status pembayaran GoPet. */
    public static function terjemahkan(array $data): string
    {
        $status = $data['transaction_status'] ?? '';
        $fraud = $data['fraud_status'] ?? 'accept';

        return match (true) {
            $status === 'settlement', $status === 'capture' && $fraud === 'accept' => 'Lunas',
            $status === 'pending', $status === 'capture' && $fraud === 'challenge' => 'Menunggu Pembayaran',
            $status === 'expire' => 'Kedaluwarsa',
            in_array($status, ['refund', 'partial_refund'], true) => 'Dikembalikan',
            in_array($status, ['cancel', 'deny', 'failure'], true) => 'Gagal',
            default => 'Menunggu Pembayaran',
        };
    }

    /** Terjemahkan error cURL yang paling sering terjadi (terutama di XAMPP Windows). */
    private static function pesanKoneksi(string $asli): string
    {
        return match (true) {
            str_contains($asli, 'cURL error 60'), str_contains($asli, 'cURL error 77'), str_contains($asli, 'SSL certificate') =>
                'PHP belum punya sertifikat SSL (cURL error 60), jadi koneksi HTTPS ke Midtrans ditolak. '
                .(config('midtrans.ca_bundle') && ! is_file(config('midtrans.ca_bundle'))
                    ? 'File MIDTRANS_CA_BUNDLE di .env tidak ditemukan: '.config('midtrans.ca_bundle')
                    : 'Isi MIDTRANS_CA_BUNDLE di .env dengan path cacert.pem, atau atur curl.cainfo di php.ini (lihat CARA-PASANG.md bagian "cURL error 60").'),
            str_contains($asli, 'cURL error 6'), str_contains($asli, 'Could not resolve host') =>
                'Alamat Midtrans tidak ditemukan (cURL error 6). Periksa koneksi internet / DNS.',
            str_contains($asli, 'cURL error 28'), str_contains($asli, 'timed out') =>
                'Koneksi ke Midtrans terlalu lama (timeout). Coba lagi sebentar.',
            default => 'Tidak bisa terhubung ke Midtrans: '.mb_substr($asli, 0, 160),
        };
    }

    private static function kirim(callable $permintaan): array
    {
        $http = Http::withBasicAuth((string) config('midtrans.server_key'), '')
            ->acceptJson()
            ->asJson()
            ->timeout(15);

        // Sertifikat SSL dipakai langsung dari .env kalau php.ini belum diatur (verifikasi SSL TETAP aktif)
        $ca = config('midtrans.ca_bundle');
        if ($ca && is_file($ca)) {
            $http = $http->withOptions(['verify' => $ca]);
        }

        try {
            $respon = $permintaan($http);
        } catch (ConnectionException $e) {
            Log::warning('Midtrans: koneksi gagal — '.$e->getMessage());
            throw new RuntimeException(self::pesanKoneksi($e->getMessage()), 0, $e);
        }

        $data = $respon->json() ?? [];

        if ($respon->status() === 401) {
            throw new RuntimeException('Server Key Midtrans salah. Cek MIDTRANS_SERVER_KEY di .env.');
        }
        if ($respon->serverError()) {
            throw new RuntimeException('Server Midtrans sedang bermasalah ('.$respon->status().'). Coba lagi sebentar.');
        }

        return $data;
    }
}
