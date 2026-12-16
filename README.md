# KostKita — Cari kost tanpa ribet (Laravel 13)

Prototipe MVP platform pencarian, perbandingan, dan booking kost untuk mahasiswa
(Tugas Akhir Bisnis Digital). Penjelasan lengkap fitur ada di dokumen terpisah.

## Syarat
PHP 8.3+ (ekstensi: pdo_sqlite atau pdo_mysql, mbstring, openssl, fileinfo, gd, curl, tokenizer, xml), Composer 2.

## Menjalankan (4 perintah)
```bash
composer install
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve          # buka http://localhost:8000
```
`.env` sudah disertakan (SQLite, tanpa setup database). Untuk MySQL ubah `DB_CONNECTION=mysql`
dan isi `DB_*` di `.env`, buat database kosong, lalu jalankan `php artisan migrate:fresh --seed`.

## Akun demo (kata sandi semua: `password123`)
| Peran | Email |
|---|---|
| Admin | admin@kostkita.test |
| Pemilik (Premium) | owner1@kostkita.test |
| Pemilik (Gratis) | owner2@kostkita.test |
| Pemilik (Verified Plus) | owner3@kostkita.test |
| Mahasiswa | naya@kostkita.test, alya@kostkita.test, rizky@kostkita.test, dewi@kostkita.test |

## Test
```bash
php artisan test
```
Scheduler (kedaluwarsa booking & refund otomatis): `php artisan schedule:work`.

## Pembaruan: foto asli, login Google, bisa berdua
- **Foto asli**: taruh foto jpg/png/webp di `public/images/seed/` (lihat `PANDUAN-FOTO.txt`), lalu `php artisan migrate:fresh --seed`. Hero beranda opsional: `public/images/hero.jpg`.
- **Login Google**: buat OAuth Client ID (Web application) di Google Cloud Console, redirect URI `http://localhost:8000/auth/google/callback` (sesuaikan dengan APP_URL), isi `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET` di `.env`, lalu `php artisan config:clear`.
- **Bisa berdua**: kolom `max_occupants` dan `extra_person_fee` pada listing; ada filter dan label di UI.
- Karena struktur database berubah, jalankan `php artisan migrate:fresh --seed`.

## Deploy ke Vercel
1. Siapkan MySQL online (TiDB Cloud / Aiven / Railway), isi `DB_*` di `.env` lokal, lalu `php artisan migrate --force` dari komputermu.
2. Push proyek ke GitHub, di vercel.com pilih **Add New > Project** dan impor repo.
3. Isi Environment Variables: `APP_KEY` (`php artisan key:generate --show`), `APP_URL`, `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `PAYMENT_WEBHOOK_SECRET`, `CRON_SECRET`, serta `GOOGLE_*` bila memakai login Google.
4. Deploy. Batasan: foto unggahan pemilik tidak permanen di Vercel (butuh Cloudinary/S3), dan cron paket Hobby hanya sekali sehari.

## Memakai Supabase (PostgreSQL)
Di Supabase: **Project Settings > Database > Connection string** (pilih *Transaction pooler*), lalu isi:
```
DB_CONNECTION=pgsql
DB_HOST=aws-0-xxx.pooler.supabase.com
DB_PORT=6543
DB_DATABASE=postgres
DB_USERNAME=postgres.<project-ref>
DB_PASSWORD=<password database>
DB_SSLMODE=require
DB_EMULATE_PREPARES=true
```
Jalankan `php artisan migrate:fresh --seed --force` dari komputermu (butuh ekstensi `pdo_pgsql`). Untuk migrasi, boleh pakai koneksi langsung (port 5432).


## Real-time (polling) & chat WhatsApp
- Lonceng notifikasi, toast notifikasi baru, dan status booking diperbarui otomatis tiap ~8 detik lewat `GET /live` (JSON). Ini polling, bukan WebSocket, sehingga jalan di hosting biasa maupun Vercel.
- Tombol "Chat pemilik" di halaman booking menyertakan kode booking di pesan WhatsApp.
- Pembayaran DP tetap lewat web; chat WA hanya untuk koordinasi, bukan untuk bayar.

## Pencairan dana H+1 & batas respons komplain
- Saat pemilik mengonfirmasi booking, sistem membuat **pencairan** sebesar DP dikurangi komisi, dijadwalkan **H+1 setelah tanggal check-in** (`payout_delay_days` di `config/kostkita.php`). Booking yang dibatalkan otomatis membatalkan pencairan yang belum cair.
- Pemilik melihatnya di **Pencairan dana** (menu dashboard pemilik). Admin memprosesnya di **Admin > Pencairan dana** dan menekan "Tandai sudah ditransfer" (hanya bisa setelah tanggal H+1 tiba). Transfer uangnya sendiri masih manual; belum ada integrasi bank.
- Komplain dan laporan yang belum ditangani lebih dari **24 jam** (`report_response_hours`) diberi label "Terlambat" di panel admin dan dihitung di ringkasan admin.
- Tabel baru `payouts`: jalankan `php artisan migrate:fresh --seed` (atau `php artisan migrate` untuk menambah tabelnya saja).

## Pembaruan: chat, e-voucher, rekening, batas bayar

- **Batas bayar DP 15 menit** (`payment_expiry_minutes`); lewat itu booking otomatis `expired`.
- **E-voucher** = bukti booking (kode) yang ditunjukkan mahasiswa saat check-in. Pemilik memasukkan kode itu di *Booking masuk → Verifikasi check-in*; kode harus cocok dan tanggal check-in sudah tiba (`bookings.checked_in_at`).
- **Chat "Tanya pemilik"** sebelum booking (`/pesan`). Nomor telepon di chat disamarkan sampai booking dikonfirmasi; WhatsApp tetap terkunci sampai pemilik mengonfirmasi.
- **Rekening pemilik** (Profil → Rekening pencairan); admin melihatnya di halaman Pencairan.
- **Terverifikasi** = admin sudah memeriksa foto, harga, fasilitas, lokasi. Semua listing aktif pada data contoh sudah terverifikasi.
- Halaman akun memakai header `no-store` + reload saat tombol Back, jadi setelah logout halaman lama tidak muncul lagi.
- Jalankan `php artisan migrate:fresh --seed` setelah memperbarui file.
