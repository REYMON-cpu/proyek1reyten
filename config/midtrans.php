<?php

/*
| Payment gateway Midtrans (https://dashboard.sandbox.midtrans.com)
|
| Dashboard Midtrans → Settings → Access Keys:
|   - Server Key            → MIDTRANS_SERVER_KEY    (untuk memanggil API; dibuat lewat "Generate server key")
|   - Client Key            → MIDTRANS_CLIENT_KEY    (untuk jendela Snap di browser)
|   - Signature Secret Key  → MIDTRANS_SIGNATURE_KEY (untuk memeriksa keaslian notifikasi/webhook)
|     Akun lama (sebelum 28 Okt 2026) nilainya sama dengan Server Key, jadi boleh dikosongkan.
| Keduanya kosong → pembayaran berjalan dalam MODE SIMULASI (langsung lunas, ada label "Mode simulasi").
| Server Key & Signature Secret Key RAHASIA: hanya di .env, jangan di-commit ke GitHub.
*/

$produksi = (bool) env('MIDTRANS_IS_PRODUCTION', false);

return [
    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'client_key' => env('MIDTRANS_CLIENT_KEY'),
    'signature_key' => env('MIDTRANS_SIGNATURE_KEY') ?: env('MIDTRANS_SERVER_KEY'),
    'is_production' => $produksi,

    // Opsional: path file sertifikat CA (cacert.pem) kalau php.ini XAMPP belum diatur → mengatasi "cURL error 60"
    'ca_bundle' => env('MIDTRANS_CA_BUNDLE'),

    // Batas waktu bayar sebelum transaksi kedaluwarsa (menit)
    'batas_bayar_menit' => (int) env('MIDTRANS_BATAS_BAYAR_MENIT', 60),

    // Alamat API (bisa diganti lewat .env hanya untuk pengujian)
    'snap_url' => env('MIDTRANS_SNAP_URL', $produksi ? 'https://app.midtrans.com/snap/v1' : 'https://app.sandbox.midtrans.com/snap/v1'),
    'api_url' => env('MIDTRANS_API_URL', $produksi ? 'https://api.midtrans.com/v2' : 'https://api.sandbox.midtrans.com/v2'),
    'snap_js' => $produksi ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js',

    // Metode di GoPet → kode payment Midtrans (enabled_payments)
    'kanal' => [
        'QRIS' => ['other_qris'],
        'BCA Virtual Account' => ['bca_va'],
        'Mandiri Virtual Account' => ['echannel'],
        'GoPay' => ['gopay'],
        'OVO' => ['ovo'],
    ],
];
