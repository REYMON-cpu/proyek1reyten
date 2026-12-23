# Changelog

## 2026-12-23 — Skrining AI eksperimental V3

- Dataset audit, penggabungan kelas wound, tiga eksperimen YOLOv8n, pemilihan V3 dan deployment CPU.
- FastAPI health/predict, validasi gambar, fallback model tidak tersedia.
- Integrasi Laravel MVC, metadata inferensi, penyimpanan foto privat, bounding box dan pemisahan confidence dari CF.
- Riwayat hasil, penggunaan ulang hasil pada chat/pemesanan, pembatasan darurat, daftar skrining pasien dan review dokter.
- Isolasi database testing SQLite dan MariaDB khusus Selenium/JMeter; pengujian PHPUnit, Pytest, Selenium, JMeter serta real model regression.
- Final regression 79 PHPUnit, 27 Pytest, 17 Selenium; dokumentasi keterbatasan model dan performa.

## 2026-12-22 — Integrasi awal

- Adapter WoundDetectionService, konfigurasi AI, migrasi kolom AI, pengujian kontrak dan fallback.

## Platform sebelumnya

GoPet v2 berbasis Laravel/Blade: katalog dokter/sitter, booking, pembayaran Midtrans, chat, GPS, CF, dashboard mitra/admin. Kredit pengembang awal dipertahankan di README. Tanggal rilis produksi tidak ditetapkan; changelog ini mencatat pekerjaan akademik, bukan klaim deployment publik.
