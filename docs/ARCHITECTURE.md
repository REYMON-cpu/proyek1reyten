# Arsitektur sistem

## Komponen dan aliran data

```mermaid
flowchart TD
 A[Browser Blade dan Alpine] --> B[Laravel routes dan middleware]
 B --> C[SkriningController]
 C --> D[SistemPakar CF]
 C --> E[WoundDetectionService]
 E --> F[FastAPI YOLOv8n CPU]
 C --> G[SkriningLuka]
 G --> H[(MariaDB)]
 C --> I[Storage privat]
 G --> J[SkriningPasienController]
 J --> K[Review dokter]
 K --> H
```

MVC Laravel: Model `app/Models/SkriningLuka.php` mengelola data dan relasi; Controller `SkriningController` menangani validasi, penyimpanan, akses foto, detail dan pengiriman; `SkriningPasienController` menangani daftar pasien dan review; View `resources/views/pemilik/cek-luka.blade.php`, `mitra/skrining-pasien.blade.php`, `skrining/detail.blade.php` serta partial hasil AI dan review. `WoundDetectionService` adalah adapter HTTP, bukan model MVC. FastAPI adalah layanan inferensi terpisah.

## Alur skrining

1. Pemilik memilih hewan/lokasi, pola visual dan gejala G01–G06, serta foto opsional.
2. Server memvalidasi input dan menghitung CF dari basis pengetahuan `app/Support/SistemPakar.php`. Rumus evidence positif: CF(H,E)=CF pakar × CF pengguna; kombinasi CF1+CF2×(1−CF1). CF bukan probabilitas klinis.
3. Jika foto tersedia, Laravel meminta inferensi multipart `file` ke FastAPI. Hasil AI tidak digabung secara numerik dengan CF. Foto disimpan pada disk local privat.
4. Simpan hasil, status AI, jumlah deteksi, confidence maksimum, koordinat, dimensi, versi dan waktu analisis. Hasil gagal/tidak tersedia tidak diberi confidence palsu.
5. Pemilik dapat membuka riwayat, membagikan hasil kepada dokter dan melampirkan hasil pada pemesanan yang memenuhi aturan urgensi. Hasil tersimpan digunakan kembali tanpa inferensi ulang.
6. Dokter yang berhak membuka hasil dapat memberi review. Pemilik melihat review tersebut.

## Endpoint

| Metode | Path | Fungsi |
|---|---|---|
| GET | /cek-luka | Form dan riwayat |
| POST | /cek-luka | Simpan / bagikan / mulai pemesanan |
| DELETE | /cek-luka/{skrining} | Hapus milik sendiri |
| GET | /cek-luka/{skrining}/detail | Detail berotorisasi |
| GET | /cek-luka/{skrining}/foto | Foto berotorisasi |
| GET | /mitra/skrining-pasien | Daftar dokter |
| POST | /mitra/skrining-pasien/{skrining}/review | Simpan review |
| GET | AI /health | Status model |
| POST | AI /predict | Inferensi |

## Persistensi

Migrasi 2026_12_22_233731 menambah ai_status, ai_wound_detected, ai_confidence, ai_detection_count, ai_detections, ai_image, ai_model_version, ai_analyzed_at pada skrining_luka. Migrasi 2026_12_23_140000 menambah dibagikan_at dan tabel skrining_review (pasangan id_skrining/id_penyedia unik, catatan, reviewed_at). Review belum memiliki foreign key; penghapusan terkait ditangani aplikasi dan diuji. Migrasi rekam medis disesuaikan untuk nama indeks SQLite tanpa mengganti nama indeks MariaDB.

## Batas sistem

Fitur pembayaran Midtrans, GPS, chat, admin dan katalog merupakan platform sebelumnya. Regression terfokus pada skrining, bukan audit menyeluruh fitur lama. Inferensi CPU diserialisasi dengan lock. Tidak ada diagnosis otomatis atau estimasi tingkat keparahan dari confidence YOLO.
