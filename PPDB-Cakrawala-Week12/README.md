# PPDB Cakrawala — Week 12 (Foundation + Smart Photo Upload System)

Aplikasi Penerimaan Peserta Didik Baru (PPDB) daring resmi **SMK Cakrawala** berbasis PHP Native 8.1+ dan MySQL untuk Tahun Ajaran default **2027/2028**, dilengkapi dengan fitur **Smart Photo Upload 3x4** menggunakan PHP GD dan penyimpanan berkas terproteksi.

---

## Deskripsi

**PPDB Cakrawala** mengelola alur penerimaan peserta didik baru secara end-to-end: informasi sekolah dan kompetensi keahlian, pendaftaran online, validasi identitas dan dokumen, pengolahan pas foto 3x4 otomatis di sisi server, pembayaran pendaftaran (simulator & Midtrans), pengecekan status berbasis nomor pendaftaran dan token akses, cetak bukti pendaftaran, hingga dashboard administrasi berbasis peran (*superadmin*, *panitia*, *keuangan*).

---

## Fitur Utama

### 1. Portal Publik PPDB
- **Beranda (`index.php`)**: Informasi sekolah SMK Cakrawala, informasi gelombang pendaftaran aktif beserta biaya dan periode, daftar kompetensi keahlian dengan kuota & jumlah pendaftar, serta alur pendaftaran 5 tahap.
- **Formulir Pendaftaran (`daftar.php`)**: Validasi identitas lengkap (NIK 16 digit unik, rentang usia 13–20 tahun per 1 Juli tahun ajaran, format nomor HP `08`/`628`, email, nilai rata-rata 0–100, pilihan jurusan aktif), unggah 4 berkas wajib (Pas Foto 3x4, KK, Ijazah/SKL, Rapor), transaksi database atomik dengan rollback & pembersihan file otomatis apabila terjadi kegagalan.
- **Pembayaran (`bayar.php`, `selesai.php`, `api/simulate-pay.php`, `api/midtrans-notify.php`)**: Pembuatan order pembayaran, dukungan mode `simulator` (default untuk XAMPP lokal) dan `midtrans` (Snap + webhook SHA-512), pembaruan status otomatis ke `terbayar` saat settlement.
- **Cek Status (`cek-status.php`)**: Verifikasi menggunakan Nomor Pendaftaran dan Token Akses (`hash_equals`), menampilkan status pendaftaran, status pembayaran, catatan penolakan (bila ada), serta pengumuman kelulusan apabila sudah dibuka panitia.
- **Bukti Pendaftaran (`bukti.php`)**: Lembar bukti pendaftaran cetak-siap (`@media print`) dengan pas foto 3x4 yang dimuat aman melalui `foto.php`, serta penyamaran sebagian digit NIK.

### 2. Fitur Khusus Week 12 — Smart Photo Upload 3x4
- **Pratinjau & Validasi Awal di Browser (`assets/app.js`)**: Pratinjau pas foto dalam bingkai 3:4 sebelum submit, pemeriksaan format JPG/JPEG/PNG, ukuran maks 2 MB, resolusi minimum 225 × 300 px, dan rasio portrait 3:4 dengan toleransi 15%.
- **Pemrosesan Server dengan PHP GD (`simpan_foto_3x4()` di `includes/ppdb.php`)**:
  1. Validasi status upload (`pesan_upload_error()`, `is_uploaded_file()`, batas 2 MB).
  2. Validasi MIME asli menggunakan `finfo` (`image/jpeg`, `image/png`).
  3. Validasi keabsahan gambar via `getimagesize()` dan batas piksel maksimum (`25.000.000` piksel).
  4. Perbaikan orientasi EXIF otomatis untuk gambar JPEG (`exif_read_data()` + `imagerotate()` / `imageflip()`).
  5. Validasi resolusi minimum (`225 × 300` px) dan rasio portrait 3:4 (toleransi 15%).
  6. Crop terpusat (*center crop*) ke rasio tepat 3:4.
  7. Resize otomatis menjadi **354 × 472 piksel** menggunakan `imagecopyresampled()` di atas kanvas putih.
  8. Konversi ulang menjadi format **JPEG** dengan kualitas **88**.
  9. Penyimpanan dengan nama acak 32 karakter heksadesimal (`bin2hex(random_bytes(16)) . '.jpg'`) pada folder terproteksi `storage/uploads/`.
- **Penyimpanan & Tampilan Aman (`storage/.htaccess`, `foto.php`, `admin/dokumen.php`)**:
  - Folder `storage/` dan `storage/uploads/` diblokir dari akses langsung browser melalui `.htaccess` (`Require all denied`) serta guard `index.php` (HTTP 403).
  - Endpoint `foto.php` memverifikasi nomor pendaftaran (`no`) dan token akses (`t`) sebelum menyajikan foto pada `bukti.php`.
  - Endpoint `admin/dokumen.php` memverifikasi sesi login peran `superadmin`/`panitia` untuk menampilkan foto dan berkas pada `admin/detail.php`.

### 3. Dashboard Administrasi (`admin/`)
- **Autentikasi & Keamanan (`admin/login.php`, `admin/logout.php`)**: Hashing `password_hash()` / `password_verify()`, regenerasi session ID, proteksi CSRF token, pembatasan login gagal 5x per 15 menit (`login_attempts`), serta header keamanan HTTP & CSP.
- **Dashboard (`admin/index.php`)**: Statistik jumlah pendaftar per status, total dana settlement (superadmin/keuangan), dan distribusi pendaftar per jurusan.
- **Pengelolaan Pendaftar & Verifikasi (`admin/pendaftar.php`, `admin/detail.php`)**: Pencarian (nama/no/NIK), filter status & jurusan, pagination, pemeriksaan pas foto 3x4 & dokumen, verifikasi berkas, dan penolakan beserta alasan.
- **Seleksi & Pengumuman (`admin/seleksi.php`)**: Pemeringkatan otomatis berdasarkan nilai rata-rata rapor (seri diprioritaskan pendaftar lebih awal), pembagian Lulus (sesuai kuota), Cadangan (20% kuota), Tidak Lulus, serta sakelar Buka/Tutup Pengumuman.
- **Ekspor CSV (`admin/export.php`)**: Ekspor data pendaftar dengan filter status, UTF-8 BOM, dan proteksi CSV formula injection.
- **Rekap Pembayaran (`admin/pembayaran.php`)**: Ringkasan total dana dan daftar transaksi berdasarkan status.
- **Kelola Jurusan (`admin/jurusan.php`) & Gelombang (`admin/gelombang.php`)**: Tambah, ubah, aktif/nonaktif, dan hapus data master (dengan proteksi integritas bila sudah memiliki pendaftar).
- **Kelola Pengguna (`admin/pengguna.php`) & Audit Log (`admin/log.php`)**: Manajemen akun admin (`superadmin`, `panitia`, `keuangan`), reset password, serta pencatatan 200 aktivitas terakhir.

### 4. API JSON (`api/`)
- `GET api/jurusan.php` — Daftar kompetensi keahlian aktif, kuota, jumlah pendaftar, tahun ajaran, dan gelombang aktif.
- `GET api/status.php?no=...&token=...` — Pengecekan status pendaftar dalam format JSON.
- `POST api/midtrans-notify.php` — Webhook notifikasi pembayaran Midtrans dengan verifikasi signature SHA-512.
- `GET/POST api/simulate-pay.php?order_id=...` — Simulator pembayaran lokal.

---

## Teknologi

- **Backend**: PHP Native 8.1+ (PDO, prepared statements, transaksi database, PHP GD)
- **Database**: MySQL 8.0+ / MariaDB 10.4+ (`utf8mb4`)
- **Frontend**: HTML5, CSS3 (Vanilla, tanpa framework), JavaScript Vanilla
- **Server Lokal**: XAMPP (Apache + MySQL + PHP)

---

## Struktur Folder

```text
PPDB-Cakrawala-Week12/
├── admin/
│   ├── detail.php          # Detail pendaftar, pas foto 3x4, dokumen & verifikasi
│   ├── dokumen.php         # Endpoint penyajian berkas terproteksi untuk admin
│   ├── export.php          # Ekspor data pendaftar ke CSV
│   ├── gelombang.php       # Kelola gelombang pendaftaran & biaya
│   ├── index.php           # Dashboard utama administrasi
│   ├── jurusan.php         # Kelola kompetensi keahlian & kuota
│   ├── log.php             # Audit log aktivitas administrasi
│   ├── login.php           # Autentikasi admin dengan proteksi brute-force
│   ├── logout.php          # Keluar sesi admin
│   ├── pembayaran.php      # Rekap pembayaran & filter status transaksi
│   ├── pendaftar.php       # Daftar pendaftar, pencarian, filter & pagination
│   ├── pengguna.php        # Manajemen akun admin & peran
│   └── seleksi.php          # Seleksi otomatis & kontrol pengumuman
├── api/
│   ├── jurusan.php         # JSON daftar jurusan & gelombang aktif
│   ├── midtrans-notify.php # Webhook notifikasi Midtrans
│   ├── simulate-pay.php    # Simulator payment gateway lokal
│   └── status.php          # JSON cek status pendaftar
├── assets/
│   ├── app.js              # Pratinjau & validasi Smart Photo Upload, UI helper
│   └── style.css           # Stylesheet PPDB Cakrawala (Navy/Blue/Teal)
├── config/
│   └── config.php          # Konfigurasi DB, auto-detect base_url, payment mode
├── includes/
│   ├── PaymentGateway.php  # Abstraksi simulator & Midtrans Snap + SHA-512
│   ├── bootstrap.php       # Session, PDO, CSRF, security headers, helper inti
│   ├── layout.php          # Template header/footer publik & sidebar admin
│   └── ppdb.php            # Business logic PPDB & Smart Photo Upload (GD)
├── storage/
│   ├── .htaccess           # Proteksi akses langsung Apache
│   ├── index.php           # Fallback HTTP 403
│   └── uploads/
│       ├── .gitkeep
│       ├── .htaccess       # Proteksi akses langsung folder upload
│       └── index.php       # Fallback HTTP 403
├── bayar.php               # Konfirmasi pendaftaran & tombol bayar
├── bukti.php               # Cetak bukti pendaftaran dengan pas foto 3x4
├── cek-status.php          # Cek status pendaftaran & pengumuman
├── daftar.php              # Formulir pendaftaran & Smart Photo Upload 3x4
├── database.sql            # Skema database ppdb_cakrawala & data awal
├── foto.php                # Endpoint pas foto 3x4 berbasis nomor & token
├── index.php               # Landing page PPDB Cakrawala
├── selesai.php             # Halaman pasca-pembayaran
└── README.md               # Dokumentasi proyek
```

---

## Database

- **Nama Database**: `ppdb_cakrawala`
- **Charset / Collation**: `utf8mb4` / `utf8mb4_unicode_ci`
- **Daftar Tabel (9 Tabel)**:
  1. `users` — Akun administrasi (`superadmin`, `panitia`, `keuangan`)
  2. `settings` — Pengaturan aplikasi (`tahun_ajaran = 2027/2028`, `pengumuman_dibuka = 0`)
  3. `jurusan` — Data kompetensi keahlian & kuota
  4. `gelombang` — Periode & biaya gelombang pendaftaran
  5. `pendaftar` — Data calon peserta didik, nomor pendaftaran, token akses, status seleksi
  6. `dokumen` — Metadata 4 berkas unggahan (`foto`, `kk`, `ijazah`, `rapor`) dengan relasi `ON DELETE CASCADE`
  7. `pembayaran` — Riwayat order & status transaksi payment gateway
  8. `login_attempts` — Pencatatan percobaan login gagal untuk rate-limiting
  9. `audit_log` — Jejak audit tindakan panitia dan admin

---

## Persyaratan PHP Extension

Pastikan ekstensi PHP berikut aktif di `C:\xampp\php\php.ini` (hapus tanda `;` di awal baris lalu restart Apache):

- `extension=pdo_mysql` — Koneksi database MySQL via PDO (wajib)
- `extension=gd` — Pengolahan pas foto 3x4: crop, resize 354×472 px, konversi JPEG (wajib)
- `extension=fileinfo` — Deteksi MIME asli file unggahan (`finfo`) (wajib)
- `extension=exif` — Perbaikan orientasi EXIF pada foto JPEG dari ponsel/kamera (wajib/sangat disarankan)
- `extension=mbstring` — Penanganan string multibyte UTF-8 (wajib)
- `extension=curl` — Diperlukan apabila mengubah mode pembayaran ke `midtrans`

---

## Instalasi XAMPP & Import SQL

1. Ekstrak file `PPDB-Cakrawala-Week12.zip` sehingga menghasilkan folder `PPDB-Cakrawala-Week12/`.
2. Salin folder `PPDB-Cakrawala-Week12` ke dalam direktori web root XAMPP:
   - Windows: `C:\xampp\htdocs\PPDB-Cakrawala-Week12\`
   - Linux (LAMPP): `/opt/lampp/htdocs/PPDB-Cakrawala-Week12/`
   - macOS: `/Applications/XAMPP/htdocs/PPDB-Cakrawala-Week12/`
3. Pastikan ekstensi `gd`, `fileinfo`, `exif`, dan `pdo_mysql` aktif pada `php.ini`.
4. Jalankan **Apache** dan **MySQL** melalui **XAMPP Control Panel**.
5. Buka **phpMyAdmin** di `http://localhost/phpmyadmin/`.
6. Pilih tab **Import**, klik **Choose File**, lalu pilih file `PPDB-Cakrawala-Week12/database.sql`.
7. Klik **Import** / **Go**. Database `ppdb_cakrawala` beserta seluruh tabel, jurusan awal, gelombang aktif, dan akun administrasi akan otomatis dibuat.
8. (Opsional) Jika konfigurasi MySQL Anda menggunakan password selain kosong, sesuaikan `config/config.php` atau set environment variable `PPDB_DB_USER` dan `PPDB_DB_PASS`.

---

## Cara Menjalankan

- **Portal Publik PPDB Cakrawala**:
  `http://localhost/PPDB-Cakrawala-Week12/`
- **Formulir Pendaftaran**:
  `http://localhost/PPDB-Cakrawala-Week12/daftar.php`
- **Cek Status Pendaftaran**:
  `http://localhost/PPDB-Cakrawala-Week12/cek-status.php`
- **Portal Administrasi**:
  `http://localhost/PPDB-Cakrawala-Week12/admin/login.php`

> **Catatan Path Otomatis:** `config/config.php` secara otomatis mendeteksi path folder di dalam `htdocs`, sehingga seluruh tautan dan aset tetap berjalan meskipun nama folder diubah.

---

## Akun Demonstrasi

| Peran | Username | Password | Hak Akses |
|---|---|---|---|
| Super Admin | `admin` | `Admin@12345` | Seluruh menu (Dashboard, Pendaftar, Seleksi, Ekspor, Pembayaran, Jurusan, Gelombang, Pengguna, Audit Log) |
| Panitia PPDB | `panitia` | `Panitia@12345` | Dashboard, Data Pendaftar, Detail & Verifikasi Berkas, Seleksi, Ekspor CSV |
| Bagian Keuangan | `keuangan` | `Keuangan@12345` | Dashboard, Rekap Pembayaran |

---

## Alur Uji Cepat (End-to-End)

1. Buka beranda (`index.php`), pastikan Gelombang 1 aktif dan 4 jurusan SMK Cakrawala tampil.
2. Masuk ke `daftar.php`, uji **Smart Photo Upload**:
   - Coba unggah gambar landscape atau resolusi < 225×300 px → pratinjau menolak dan menampilkan pesan error.
   - Unggah foto portrait 3:4 (minimal 225×300 px, JPG/PNG, maks 2 MB) → pratinjau tampil valid.
3. Lengkapi biodata dan 3 dokumen pendukung (KK, Ijazah/SKL, Rapor), lalu kirim formulir.
4. Catat **No. Pendaftaran** dan **Token Akses** di `bayar.php`, klik **Bayar Sekarang**, lalu klik **Bayar (Simulasi Sukses)** di simulator.
5. Buka `cek-status.php`, masukkan No. Pendaftaran & Token → status berubah menjadi **Terbayar**, klik **Lihat & Cetak Bukti Pendaftaran** untuk memastikan pas foto 3x4 tampil dari `foto.php`.
6. Login ke `admin/login.php` sebagai `panitia` atau `admin`, buka **Data Pendaftar → Detail**, pastikan pas foto 3x4 (354×472 px) dan 4 dokumen tampil, lalu klik **Verifikasi Berkas**.
7. Buka menu **Seleksi & Pengumuman**, jalankan seleksi otomatis, lalu buka pengumuman untuk melihat hasil kelulusan pada halaman **Cek Status**.
8. Uji proteksi penyimpanan dengan mengakses langsung `http://localhost/PPDB-Cakrawala-Week12/storage/uploads/` → harus menghasilkan **403 Forbidden**.
