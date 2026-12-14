# UPA TIK API

Backend REST API untuk website UPA TIK Politeknik Negeri Bali. Laravel hanya menyajikan API;
seluruh UI ada di repo frontend Next.js (`upatik-web`). Kontrak endpoint: [docs/api.md](docs/api.md).

- Laravel 13, PHP 8.3+, MySQL 8
- Autentikasi admin: Laravel Sanctum (Bearer token)
- File upload: disk S3 ke MinIO (`UPLOAD_DISK=s3`), atau `public` untuk lokal tanpa MinIO
- CORS untuk origin Next.js lewat `FRONTEND_URLS`

## Menjalankan lokal (Laragon)

```bash
composer install
cp .env.example .env
php artisan key:generate
# buat database "upatik" (utf8mb4) di MySQL, sesuaikan DB_* di .env
# tanpa MinIO: set UPLOAD_DISK=public lalu jalankan php artisan storage:link
php artisan migrate --seed
php artisan serve            # http://localhost:8000/api
php artisan test             # memakai SQLite in-memory
```

Seeder membuat akun admin dari `ADMIN_EMAIL` / `ADMIN_PASSWORD` (bawaan `admin@pnb.ac.id` / `password`,
ganti sebelum seeding di server) dan mengisi data awal dari dummy data frontend
(`database/seeders/data/*.json`: pegawai, sistem, layanan, download, pengaturan, dan visi-misi dari situs lama;
informasi dan FAQ masih contoh).

## MinIO

Isi `AWS_*` di `.env` (endpoint, bucket, kunci). Bucket harus bisa dibaca publik agar URL file bisa dibuka
pengunjung, misalnya:

```bash
mc alias set lokal http://127.0.0.1:9000 minioadmin minioadmin
mc mb lokal/upatik
mc anonymous set download lokal/upatik
```

`AWS_URL` adalah URL publik bucket (mis. `http://127.0.0.1:9000/upatik`) yang dipakai untuk membentuk URL file.

## Struktur

- `routes/api.php`: semua endpoint (publik, auth, `/admin`)
- `app/Http/Controllers/Publik`: endpoint baca untuk situs publik
- `app/Http/Controllers/Admin`: login dan CRUD admin
- `app/Http/Resources`: bentuk JSON, mengikuti `upatik-web/src/types`
- `app/Support/Upload.php`: simpan, hapus, dan bentuk URL file di disk upload
- `database/seeders/data`: data awal (salinan dummy data frontend)
