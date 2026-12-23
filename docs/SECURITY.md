# Keamanan, privasi dan batasan

## Kontrol yang diuji pada skrining

- Akses berdasarkan pemilik dan dokter yang diberi akses; guest dan pengguna lain ditolak pada skenario pengujian.
- Foto disimpan di disk local privat, diakses melalui controller berotorisasi; respons foto private/no-store dan nosniff.
- Validasi input server, foto JPEG/PNG/WEBP maksimal 5 MiB, batas 20 juta piksel di AI, pemeriksaan format aktual dan decompression bomb.
- CF dihitung ulang di server; respons AI divalidasi termasuk jumlah deteksi, confidence, bounding box, versi dan status non-simulasi.
- Review upsert dan pembatasan pemesanan darurat diuji; AI negatif tidak menggantikan CF.

## Risiko tersisa

- API FastAPI tidak memiliki autentikasi internal pada implementasi saat ini. Bind loopback saja.
- Review belum memiliki foreign key; perlu integritas referensial dan audit concurrency. Belum ada jaminan idempotensi pengiriman chat.
- Kompatibilitas password plaintext lama dan akun seed default merupakan utang keamanan; migrasikan ke hash, hapus jalur legacy dan ganti password sebelum produksi. Rate limiting login dan semua jalur akses lain perlu audit tersendiri.
- EXIF foto, retensi, penghapusan cadangan, izin penggunaan foto dan persetujuan pengguna perlu kebijakan lebih lanjut. Validasi EXIF orientation bukan penghapusan metadata pada foto asli.
- Recall rendah; hasil AI/CF bukan diagnosis. Review pengujian dokter adalah simulasi, bukan validasi klinis.
- Ultralytics dan dataset/bobot memiliki ketentuan lisensi tersendiri. Lisensi MIT pada composer.json tidak otomatis melisensikan semua aset. Tinjau kewajiban distribusi sebelum publikasi.

## Git dan pengelolaan rahasia

Jangan commit .env, kunci Midtrans, password, session, foto pasien, database dump, model .pt, dataset, virtualenv, cache coverage, screenshot dan laporan mentah. Audit file tracked dan staged, karena .gitignore tidak menghapus file yang sudah tracked. Hapus session tracked dari index tanpa mengunggah ulang isinya; bila pernah dipublikasikan, invalidasi session dan tinjau riwayat Git bersama tim. Jangan rewrite history tanpa koordinasi. Simpan arsip pengujian secara terbatas dan sanitasi sebelum dibagikan.

Tidak ada klaim penetration test atau audit keamanan menyeluruh.
