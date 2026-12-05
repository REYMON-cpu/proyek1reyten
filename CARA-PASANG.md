# Cara Pasang: Tampilan GoPet v2 di Proyek 1

Kode ini memakai **database Proyek 1 yang sudah ada** (misalnya `gopet_db2`).
Tabel dan data lama **tidak dihapus, tidak diganti nama, dan tidak diubah isinya**.
Migration baru hanya **menambah** kolom/tabel yang dibutuhkan tampilan v2.

> ⚠️ **Jangan pernah jalankan `php artisan migrate:fresh` di database yang sudah berisi data.** Perintah itu menghapus semua tabel.
> Cukup `php artisan migrate`.

---

## 0. Backup database dulu

phpMyAdmin → pilih database (misalnya `gopet_db2`) → **Export** → **Quick** → **SQL** → **Export**.
Simpan filenya. Kalau ada apa-apa, database bisa dikembalikan lewat menu **Import**.

## 1. Bikin branch baru (opsional tapi disarankan)

Di folder proyek (yang ada folder `.git`):
```
git checkout -b gopet-v2-ui
```
Branch `main` tetap berisi Proyek 1 yang lama.

## 2. Hapus file lama yang sudah tidak dipakai

Hapus file/folder berikut dari folder proyek:
- semua isi folder `resources/views/` (tampilan lama: `dashboard.blade.php`, `pilih-dokter.blade.php`, `koneksi.blade.php`, `proses_daftar.php`, dll.)
- `resources/js/bootstrap.js`
- `check-approval.php`

**Jangan hapus**: `.git`, `.env`, `vendor`, `node_modules`, `public/uploads`, `storage`.

## 3. Salin isi zip

Salin semua isi folder zip ke folder proyek. Kalau ditanya, pilih **Replace**.

## 4. Cek `.env`

Pastikan bagian ini sesuai (nama database sesuaikan dengan punyamu):
```
APP_LOCALE=id
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gopet_db2
DB_USERNAME=root
DB_PASSWORD=

GOPET_DEMO=false
```

## 5. Jalankan

MySQL di XAMPP harus sudah **Start**. Lalu di terminal:
```
npm install
php artisan config:clear
php artisan migrate
```
`migrate` hanya menjalankan 6 migration baru (`2026_12_05_...`). Tidak perlu `composer install`, karena `composer.json` tidak berubah.

Lalu jalankan (2 terminal):
```
php artisan serve
npm run dev
```

## 6. Login

Pakai akun yang sudah ada di tabel `user`, dengan sandi yang sama seperti dulu.
- Sandi lama tersimpan sebagai teks biasa. **Begitu login berhasil, sandinya otomatis diubah menjadi hash (bcrypt).** Login berikutnya tetap pakai sandi yang sama.
- Akun baru yang mendaftar langsung tersimpan sebagai hash.

---

## Untuk teman yang databasenya di laptop lain

Cukup ambil kode yang sama (pull/salin), **backup database dulu**, lalu jalankan `npm install` dan `php artisan migrate`.
Migration mengecek setiap kolom dulu (`hasColumn`), jadi aman walaupun struktur databasenya sedikit berbeda.

## Kalau mau membatalkan perubahan database

```
php artisan migrate:rollback --step=6
```
Perintah ini menghapus lagi kolom/tabel tambahan. Isi data lama kembali persis seperti semula (sudah dites).
Catatan: 4 layanan baru yang ditambahkan ke tabel `layanan` tidak ikut dihapus, karena bisa sudah dipakai pesanan.

## Install di database KOSONG (laptop baru)

Hanya untuk database yang benar-benar kosong:
```
php artisan migrate --seed
```
Akun bawaan: `admin@gmail.com`, `pemilik@gmail.com`, `dokter@gmail.com`, `sitter@gmail.com` (sandi `12345678`).

---

## Apa saja yang ditambahkan ke database

| Tabel | Tambahan |
|---|---|
| `user` | no_hp, alamat, kota, lat, lng, remember_token, created_at, updated_at |
| `penyedia_jasa` | **id_user** (penghubung ke akun), **tampil** (mitra lama Proyek 1 selain Sarah & Rian disembunyikan dari katalog, tidak dihapus), status_ketersediaan, rating, nama/alamat klinik, lokasi, foto, bio, timestamps |
| `layanan` | kategori, durasi_menit, **tampil** (+ 4 layanan baru). 2 layanan lama Proyek 1 (`Home Visit & Check-up`, `Pet Boarding / Penitipan`) diberi `tampil = 0`: **tidak dihapus** karena masih dipakai pesanan lama, hanya disembunyikan dari katalog & form pesan |
| `hewan` | ras, berat_kg, timestamps |
| `pemesanan` | kode booking, jam, keluhan, rincian biaya & pajak 5%, status pencairan, data GPS, id_skrining, timestamps |
| `pembayaran` | waktu_bayar, midtrans_order_id, snap_token, snap_redirect_url, snap_dibuat_pada, midtrans_status, midtrans_tipe, kedaluwarsa_pada (metode & status pembayaran tetap di tabel ini) |
| `chat_pesan` | dibaca |
| `rekam_medis` | id_hewan, id_pemesanan |
| `pengajuan_tarif` | asal_klinik, nomor_surat_klinik, dokumen_nama, dokumen_ukuran, catatan_admin |
| `review_ratings` | id_user, id_penyedia, id_pemesanan |
| `kontak_pesan` | status |
| **`skrining_luka`** (baru) | hasil Cek Luka (sistem pakar MYCIN) |

Akun mitra dicocokkan otomatis ke data `penyedia_jasa` lewat nama (contoh: "Drh. Sarah" → "Sarah Amanda", "Sitter Rian" → "Rian Hidayat").
Kalau ada akun mitra yang tidak cocok, profil mitra baru (status Pending) dibuat otomatis saat akun itu pertama kali membuka dashboard mitra.

## Nilai lama tetap dipakai

Kode menerjemahkan nilai lama ke tampilan v2, jadi isi kolom tidak perlu diubah:

| Kolom | Disimpan (Proyek 1) | Ditampilkan |
|---|---|---|
| `pemesanan.status` | `Pending` / `Berlangsung` | Menunggu Konfirmasi / Sedang Dilayani |
| `penyedia_jasa.status` | `Pending` / `Disetujui` / `Ditolak` | Menunggu Verifikasi / Terverifikasi / Ditolak |
| `penyedia_jasa.jenis` | `dokter` / `sitter` | Dokter Hewan / Pet Sitter |
| `pengajuan_tarif.status` | `Pending` | Menunggu |
| `rekam_medis.tipe` | `dokter` / `sitter` | Medis / Perawatan Harian |
| `user.role` + `jenis` | `Pemilik Hewan`, `Penyedia Jasa` + `dokter`/`sitter`, `Admin` | peran pemilik / dokter / sitter / admin |

## Bug Proyek 1 yang ikut diperbaiki

- Login dulu membandingkan sandi teks biasa → sekarang hash bcrypt
- Form rating menyimpan ke kolom yang tidak ada (`penyedia_jasa_id`, `complaint`) → error. Sekarang masuk ke `review_ratings` dengan benar
- Form pesan menyimpan ke `waktu_pemesanan` (tidak ada) dan selalu `id_layanan = 1` → error/salah. Sekarang lengkap & divalidasi
- `update-status` pesanan bisa diisi status apa saja oleh siapa saja → sekarang hanya mitra pemilik pesanan & harus berurutan
- Mitra dicocokkan lewat `LIKE '%nama%'` saat login (bisa salah orang) → sekarang lewat kolom `id_user`
- `package.json`, `vite.config.js`, `app.js`, `.gitignore`, `.editorconfig` berisi sisa merge conflict → sudah dibereskan
- `app/Http/Controllers/Controller.php` berisi class yang salah (`RegisterController`) → dikembalikan ke class `Controller`
- Pembayaran non-tunai hanya simulasi (QR & nomor VA palsu, langsung "Lunas") → sekarang lewat Midtrans (mode simulasi tetap ada kalau kunci kosong)
- `config/app.php` mengunci zona waktu ke UTC (jam telat 7 jam, lewat tengah malam tanggal masih kemarin) → sekarang ikut `APP_TIMEZONE`, default `Asia/Jakarta`

---

## Sudah pernah pasang sebelumnya? (update)

Timpa file dari zip terbaru, lalu jalankan lagi:

```
php artisan migrate
php artisan config:clear
```

`migrate` hanya menjalankan migration yang belum pernah jalan (sekarang: `..._000004_tambah_kolom_tampil_layanan`, `..._000005_tambah_kolom_midtrans_pembayaran`, `..._000006_sembunyikan_mitra_lama`). Data lama tidak disentuh.

## Pembayaran Online (Midtrans)

Semua metode non-tunai (QRIS, BCA VA, Mandiri VA, GoPay, OVO) dibayar lewat **Midtrans**.
Tanpa kunci Midtrans di `.env`, aplikasi tetap jalan dalam **mode simulasi** (langsung lunas + label "Mode simulasi").

### Cara mengaktifkan (Sandbox = uji coba, tanpa uang sungguhan)

1. Daftar di https://dashboard.sandbox.midtrans.com (gratis).
2. Pastikan environment dashboard **Sandbox**, lalu buka **Settings → Access Keys → General Credentials**:
   - **Generate server key** dengan izin *Write* untuk **Snap Checkout**, **Core API**, dan **Cancel transaction** (lainnya None). Kunci hanya ditampilkan sekali, langsung salin.
   - Salin **Client Key** dan **Signature Secret Key** (klik ikon mata).
3. Isi di `.env` (bukan `.env.example`), lalu jalankan `php artisan config:clear`:
   ```
   MIDTRANS_SERVER_KEY=...
   MIDTRANS_CLIENT_KEY=...
   MIDTRANS_SIGNATURE_KEY=...
   MIDTRANS_IS_PRODUCTION=false
   ```
   Signature Secret Key dipakai untuk memeriksa keaslian notifikasi (webhook). Sejak 28 Okt 2026 kunci ini terpisah dari Server Key.
4. Di Dashboard: **Settings → Snap Preferences → Payment Channels**, pastikan QRIS, BCA VA, Mandiri Bill, GoPay, dan OVO aktif.
   Kalau satu metode tidak aktif, jendela Midtrans untuk metode itu akan kosong/menolak.

> **Server Key dan Signature Secret Key itu rahasia.** Hanya di `.env` (sudah diabaikan `.gitignore`). Jangan dikirim di grup chat atau di-upload ke GitHub.

### Alur pembayaran

1. Pemilik memilih metode → tekan **Bayar** → pesanan tersimpan dengan status pembayaran **Menunggu Pembayaran**.
2. Halaman bayar membuka **jendela Midtrans** berisi QR / nomor VA / petunjuk e-wallet khusus pesanan itu.
3. Setelah dibayar, status berubah jadi **Lunas** (lewat tombol *Cek Status*, saat kembali dari jendela Midtrans, atau notifikasi webhook).
4. **Mitra baru bisa menekan "Terima" setelah lunas** (atau kalau metodenya Tunai). Sebelum itu tampil "Menunggu pembayaran".
5. Tidak dibayar sampai batas waktu (default 60 menit) → **Kedaluwarsa**, pesanan dibatalkan otomatis dan jadwal mitra kosong lagi.
6. Pembayaran **Gagal** (ditolak/dibatalkan di Midtrans) → di Riwayat muncul tombol **Bayar Sekarang** untuk mencoba lagi.
7. Pesanan yang dibatalkan sebelum dibayar → transaksi Midtrans-nya ikut dibatalkan.

### Mencoba bayar di Sandbox

Di jendela Midtrans Sandbox tidak ada uang sungguhan. Pembayarannya diselesaikan lewat **simulator** Midtrans.
Alamat simulator untuk tiap metode ada di dokumentasi resmi (alamatnya pernah berubah, jadi pakai yang tertera di sana):
https://docs.midtrans.com/docs/testing-payment-on-sandbox
- **QRIS / GoPay** (di laptop): klik kanan gambar QR di jendela Midtrans → *Copy image address* → tempel di
  https://simulator.sandbox.midtrans.com/v2/qris/index → Pay.
- **BCA VA**: salin nomor VA → https://simulator.sandbox.midtrans.com/bca/va/index
- **Mandiri Bill**: salin kode bayar → https://simulator.sandbox.midtrans.com/openapi/va/index?bank=mandiri
- **OVO**: tidak ada halaman simulator; ikuti petunjuk di jendela Midtrans Sandbox (nomor HP uji coba).

Setelah bayar di simulator, kembali ke GoPet → tekan **Cek Status** (atau tunggu jendela Midtrans menutup sendiri).

### Notifikasi otomatis (webhook) — opsional

Midtrans bisa mengabari GoPet otomatis lewat `POST /midtrans/notifikasi` (keasliannya dicek dengan `signature_key` memakai `MIDTRANS_SIGNATURE_KEY`).
Midtrans tidak bisa menjangkau `localhost`, jadi untuk webhook saat pengembangan pakai **ngrok**:
```
ngrok http 8000
```
lalu isi `https://xxxx.ngrok-free.app/midtrans/notifikasi` di **Settings → Payment → Notification URL**.
Tanpa webhook pun pembayaran tetap terdeteksi lewat *Cek Status* dan pengecekan otomatis saat membuka Riwayat / dashboard mitra.

### Error "cURL error 60" / "PHP belum punya sertifikat SSL" (XAMPP Windows)

PHP bawaan XAMPP sering belum punya daftar sertifikat, jadi koneksi HTTPS ke Midtrans ditolak walaupun internet lancar.

**Cara cepat (tanpa php.ini):** unduh https://curl.se/ca/cacert.pem, simpan misalnya ke `C:\xampp\php\extras\ssl\cacert.pem`, lalu tambahkan di `.env`:
```
MIDTRANS_CA_BUNDLE=C:/xampp/php/extras/ssl/cacert.pem
```
Pakai garis miring `/` dan **tanpa tanda kutip** (di `.env`, `\` di dalam tanda kutip dianggap kode khusus sehingga muncul error *"The environment file is invalid"*). Jalankan `php artisan config:clear`. Verifikasi SSL tetap aktif, hanya daftar sertifikatnya yang ditunjuk langsung.

**Cara lewat php.ini (berlaku untuk semua aplikasi PHP):**

1. Unduh file **cacert.pem** dari https://curl.se/docs/caextract.html (tombol *cacert.pem*).
2. Simpan ke `C:\xampp\php\extras\ssl\cacert.pem` (buat foldernya kalau belum ada).
3. Buka `C:\xampp\php\php.ini` (XAMPP Control Panel → Apache → Config → PHP (php.ini)), cari lalu ubah dua baris ini (hapus tanda `;` di depannya):
   ```
   curl.cainfo = "C:\xampp\php\extras\ssl\cacert.pem"
   openssl.cafile = "C:\xampp\php\extras\ssl\cacert.pem"
   ```
4. Simpan, **tutup terminal `php artisan serve` lalu jalankan lagi** (Ctrl+C, lalu `php artisan serve`). Restart Apache juga kalau dipakai.
Kalau masih gagal: cek `php --ini` (pastikan php.ini yang diedit adalah yang dipakai; kalau Laragon juga terpasang, terminal bisa memakai PHP Laragon, bukan XAMPP), dan matikan sementara fitur *HTTPS scanning / Web Shield* antivirus (Avast, AVG, Kaspersky, ESET) yang bisa menyadap koneksi HTTPS.

5. Cek dari terminal: `php -r "var_dump((bool) file_get_contents('https://app.sandbox.midtrans.com/snap/snap.js'));"` → harus muncul `bool(true)`.

### Pengembalian dana

Pesanan **Lunas** yang dibatalkan atau ditolak mitra ditandai **Dikembalikan** di GoPet.
Pengembalian dananya dilakukan admin lewat **Dashboard Midtrans → Transactions → Refund** (tidak semua metode, misalnya VA, mendukung refund otomatis).

## Lupa Kata Sandi

Di jendela **Masuk**, ada link **Lupa kata sandi?** → isi email → link untuk membuat kata sandi baru dikirim ke email (berlaku 60 menit, sekali pakai).

- **Di laptop (tanpa setting email, `MAIL_MAILER=log`)**: seperti Proyek 1, email dicek ke tabel `user`, lalu **langsung pindah ke form kata sandi baru** (tetap memakai token di tabel `password_reset_tokens`). Email yang tidak terdaftar → "Email tidak ditemukan".
- **Kalau mau benar-benar terkirim ke Gmail**: isi `.env`
  ```
  MAIL_MAILER=smtp
  MAIL_HOST=smtp.gmail.com
  MAIL_PORT=587
  MAIL_USERNAME=emailkamu@gmail.com
  MAIL_PASSWORD=app-password-16-huruf
  MAIL_ENCRYPTION=tls
  MAIL_FROM_ADDRESS=emailkamu@gmail.com
  ```
  `MAIL_PASSWORD` diisi **App Password** dari akun Google (bukan sandi Gmail biasa), lalu jalankan `php artisan config:clear`.

Alamat lama `/lupa-password` otomatis diarahkan ke halaman baru `/lupa-sandi`.

---

## Katalog mitra

Mitra lama Proyek 1 **Sarah Amanda** dan **Rian Hidayat** tetap tampil. Yang lain (Jinten, Risa, Bambang, meva) **disembunyikan** dari Layanan, Beranda, form Pesan, Cek Luka, dan Lacak GPS.
Datanya **tidak dihapus**: riwayat pesanan, chat, rekam medis, dan ulasan lama tetap utuh.

Supaya mitra baru muncul di katalog:
1. Daftar akun sebagai **Dokter Hewan** atau **Pet Sitter**
2. Login sebagai mitra → menu **Profil**: isi no. HP, spesialis, klinik (wajib untuk dokter), lokasi, nomor dokumen SIP/STRV, tarif, bio, foto
3. Login **admin** → menu **Mitra** → **Verifikasi**
4. Login lagi sebagai mitra → ubah status ketersediaan jadi **Tersedia** (mitra baru mulai dari "Tidak Tersedia")

Admin bisa memunculkan / menyembunyikan mitra mana pun lewat tombol **Tampilkan / Sembunyikan** di menu Admin → Mitra.

## Profil mitra diisi sendiri (tanpa data contoh)

Foto, bio, nama & alamat klinik, dan lokasi mitra **diisi sendiri oleh masing-masing mitra** lewat menu **Profil** di dashboard mitra.
Rating & jumlah ulasan dihitung otomatis dari ulasan pemilik hewan (mitra baru tampil "Belum ada ulasan").

Kalau sebelumnya pernah menjalankan `ProfilMitraContohSeeder` (data contoh), hapus datanya dengan:

```
php artisan db:seed --class=HapusProfilMitraContohSeeder
```

- Hanya mengosongkan kolom yang isinya **persis sama** dengan data contoh. Kalau mitra sudah menggantinya sendiri, tidak disentuh.
- Nama, tarif, dokumen, spesialis, dan status tidak disentuh.
- Rating & jumlah ulasan dihitung ulang dari ulasan asli di `review_ratings`.
- Aman dijalankan berkali-kali.
