# GoPet v2 — Home Visit & Skrining Luka Hewan

Prototipe akademik platform dokter hewan dan pet sitter di Bandung, berbasis Laravel 12, Blade, MariaDB dan FastAPI. Pengembangan lanjutan Proyek 1 ULBI. **Bukan perangkat diagnosis veteriner.**

## Fitur platform sebelumnya

### Pemilik Hewan

- **Beranda & katalog mitra**: filter dokter/sitter, area Bandung, status ketersediaan, rating
- **Pesan kunjungan 3 langkah**: pilih mitra & layanan → data anabul, jadwal, alamat → pembayaran (QRIS, e-wallet, Virtual Account, tunai). Biaya dihitung ulang di server, dan jadwal yang bentrok ditolak
- **Cek Luka (sistem pakar MYCIN Certainty Factor)**: unggah foto luka, jawab 6 gejala, lalu dapatkan prediksi jenis luka, % keyakinan, tingkat urgensi, penanganan awal, dan dokter terdekat. Hasil bisa dikirim ke chat dokter atau langsung dilampirkan ke pesanan
- **Lacak GPS**: posisi mitra bergerak di peta mengikuti rute jalan raya (Leaflet + OSRM), lengkap dengan ETA dan jarak tersisa
- **Chat** dengan dokter/sitter
- **Riwayat, invoice, ulasan**, pembatalan pesanan, dan kelola profil anabul

### Dokter Hewan & Pet Sitter (Mitra)
- Dashboard pesanan (terima/tolak → berangkat → mulai → selesai) beserta grafik pendapatan
- Bagikan lokasi GPS asli dari HP saat berangkat
- **Rekam medis / catatan perawatan** wajib diisi saat menyelesaikan kunjungan
- Penghasilan & pajak (potongan 5%), status pencairan dana
- Ajukan perubahan tarif dengan **surat persetujuan klinik** (file privat)
- Profil mitra (termasuk **unggah foto profil**), status ketersediaan, chat pemilik hewan
- Melihat **hasil Cek Luka & foto luka** yang dilampirkan pemilik

### Admin
- Dashboard escrow: dana masuk, pajak mitra 5%, biaya platform, grafik arus dana 6 bulan
- Verifikasi/nonaktifkan mitra, tampilkan/sembunyikan mitra dari katalog
- **Kelola Layanan (CRUD)**: tambah, ubah, hapus, tampilkan/sembunyikan jenis layanan (layanan yang sudah dipakai pesanan hanya bisa disembunyikan)
- Setujui/tolak pengajuan tarif (periksa surat klinik, alasan penolakan wajib diisi)
- **Pencairan dana** ke mitra, hanya untuk layanan Selesai yang sudah Lunas
- Data pelanggan dan kotak masuk pesan "Hubungi GoPet"


## Pengembangan skrining AI (23 Desember 2026)

- YOLOv8n mendeteksi area potensial luka dan menampilkan bounding box serta confidence.
- Certainty Factor (CF) dihitung ulang di server, terpisah dari confidence AI.
- Foto privat, riwayat hasil, pengiriman hasil tersimpan kepada dokter dan review dokter.
- Pembatasan Home Visit pada hasil skrining berurgensi darurat; AI yang gagal atau tidak mendeteksi luka tidak membatalkan hasil CF.

## Mulai menjalankan

Ikuti [panduan instalasi](docs/DEPLOYMENT.md). Jalankan Laravel di port 8000 dan FastAPI di port 8001. Model `best.pt` disediakan terpisah; tanpa model, skrining manual tetap tersedia. Midtrans menggunakan konfigurasi sandbox untuk demonstrasi; jangan menggunakan kunci produksi.

## Dokumentasi

- [Arsitektur](docs/ARCHITECTURE.md)
- [Model dan dataset](docs/AI_MODEL.md)
- [Pengujian](docs/TESTING.md)
- [Deployment](docs/DEPLOYMENT.md)
- [Keamanan](docs/SECURITY.md)
- [Changelog](docs/CHANGELOG.md)
- [AI Service](ai-service/README.md)
- [Panduan lama](CARA-PASANG.md) — gunakan panduan deployment baru untuk AI.

## Status pengujian

79 PHPUnit, 27 Pytest dan 17 Selenium lulus; 630 sampel JMeter final berhasil. API model asli 21/21 respons valid. Recall tingkat gambar hanya 14,29%; hasil negatif tidak menjamin hewan sehat. Rincian dan batasan terdapat dalam dokumentasi pengujian.

## Kredit

Pengembang awal yang tercantum dalam README sebelumnya: Jinten Anggraeni (714250044), D4 Teknik Informatika, Universitas Logistik dan Bisnis Internasional (ULBI). Pengembangan lanjutan skrining AI oleh tim GoPet; daftar kontribusi individual mengikuti konfirmasi tim dan riwayat Git.
