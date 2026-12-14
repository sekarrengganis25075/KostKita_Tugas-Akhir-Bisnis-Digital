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
