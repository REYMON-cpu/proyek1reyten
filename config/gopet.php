<?php

return [

    /*
    | Mode demo: menampilkan tab "Ganti Peran Cepat" di jendela login supaya
    | gampang presentasi (sekali klik masuk sebagai pemilik/dokter/sitter/admin).
    | Matikan (GOPET_DEMO=false) kalau aplikasi sudah dipakai sungguhan.
    */
    'demo' => env('GOPET_DEMO', false),

    /*
    | Kunci Google Maps JavaScript API (opsional).
    | Diisi  → halaman Lacak GPS memakai Google Maps asli.
    | Kosong → memakai peta gratis (Leaflet) bergaya mirip Google Maps.
    */
    'google_maps_key' => env('GOOGLE_MAPS_KEY'),

    // Akun yang dipakai tombol "Ganti Peran Cepat" (dibuat oleh seeder)
    'akun_demo' => [
        // Akun bawaan dari seeder Proyek 1
        'pemilik' => 'pemilik@gmail.com',
        'dokter' => 'dokter@gmail.com',
        'sitter' => 'sitter@gmail.com',
        'admin' => 'admin@gmail.com',
    ],

    'biaya_platform' => 2500,
    'pajak_mitra_persen' => 5,

    'kontak' => [
        'whatsapp' => '+62 812-3456-7890',
        'email' => 'halo@gopet.com',
        'alamat' => 'Jl. Sari Asih No. 54, Sarijadi, Kec. Sukasari, Kota Bandung, Jawa Barat 40151',
    ],

    // Pilihan area kunjungan di Konfigurator Cepat (beranda)
    'lokasi_bandung' => [
        ['label' => 'Sarijadi, Kec. Sukasari (Jl. Sari Asih No. 54)', 'alamat' => 'Jl. Sari Asih No. 54, Sarijadi, Kec. Sukasari, Kota Bandung 40151', 'lat' => -6.8746, 'lng' => 107.5757],
        ['label' => 'Dago / Coblong (Jl. Ir. H. Djuanda No. 112)', 'alamat' => 'Jl. Ir. H. Djuanda No. 112, Lebakgede, Kec. Coblong, Kota Bandung', 'lat' => -6.8904, 'lng' => 107.6131],
        ['label' => 'Setiabudi (Jl. Dr. Setiabudi No. 88)', 'alamat' => 'Jl. Dr. Setiabudi No. 88, Hegarmanah, Kec. Cidadap, Kota Bandung', 'lat' => -6.8669, 'lng' => 107.5943],
        ['label' => 'Pasteur / Sukajadi (Jl. Sukajadi No. 142)', 'alamat' => 'Jl. Sukajadi No. 142, Pasteur, Kec. Sukajadi, Kota Bandung', 'lat' => -6.8891, 'lng' => 107.5964],
        ['label' => 'Ciumbuleuit (Jl. Ciumbuleuit No. 45)', 'alamat' => 'Jl. Ciumbuleuit No. 45, Hegarmanah, Kota Bandung', 'lat' => -6.8772, 'lng' => 107.6048],
    ],

    'faq' => [
        ['q' => 'Apakah seluruh dokter hewan dan pet sitter di GoPet sudah terverifikasi?', 'a' => 'Ya. Setiap Dokter Hewan wajib mengunggah Surat Tanda Registrasi Veteriner (STRV) dan Surat Izin Praktik (SIP) aktif yang diverifikasi langsung oleh Admin GoPet. Pet Sitter wajib lolos verifikasi KTP, SKCK, serta sertifikat/pengalaman pengasuhan.'],
        ['q' => 'Bagaimana cara kerja pelacakan GPS saat penyedia jasa menuju rumah?', 'a' => 'Begitu Dokter Hewan atau Pet Sitter menekan tombol berangkat, Anda dapat memantau pergerakan lokasi secara langsung melalui tab Lacak GPS lengkap dengan estimasi waktu tiba (ETA) dan jarak tersisa ke alamat Anda.'],
        ['q' => 'Metode pembayaran apa saja yang didukung GoPet saat ini?', 'a' => 'GoPet mendukung pembayaran digital instan melalui QRIS, Virtual Account (BCA, Mandiri, BNI), E-Wallet (GoPay, OVO), serta tetap menyediakan opsi pembayaran Tunai (Cash) di lokasi setelah layanan selesai.'],
        ['q' => 'Wilayah mana saja yang tercakup layanan home visit GoPet?', 'a' => 'Saat ini jangkauan utama layanan berfokus di wilayah Kota Bandung dan sekitarnya (Sukasari, Sarijadi, Sukajadi, Pasteur, Coblong/Dago, Setiabudi, Cidadap, dan Bandung Tengah).'],
    ],
];
