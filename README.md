# SYAHARA KREATOR

Platform konten & affiliate commerce untuk pembaca Indonesia (domain: **syahara.my.id**).
Terdiri dari dua bagian dalam satu aplikasi Laravel:

- **Syahara Public** — website publik: beranda, kategori, detail produk, halaman legal, sitemap.
- **Syahara Studio** (`/studio`) — dashboard privat: katalog produk & harga, artikel (review → terbit oleh owner/admin),
  media, link affiliate & komisi, **AI Creator Studio** (Claude + OpenAI, hanya membuat draf), analytics, pengaturan, dan pengguna.

Rencana lengkap ada di [`docs/PERENCANAAN.md`](docs/PERENCANAAN.md). Status pengerjaan ada di [`docs/ROADMAP.md`](docs/ROADMAP.md).

## Teknologi

Laravel 13 · Livewire 4 · Blade · Tailwind CSS 4 · Alpine.js · PostgreSQL · Redis · Docker (+ Coolify).

## Menjalankan di komputer sendiri

Butuh: PHP 8.3+, Composer, Node.js 22+, PostgreSQL.

```bash
git clone https://github.com/KamaludinZ/SyaharaKreator.git
cd SyaharaKreator
composer install
npm install && npm run build
cp .env.example .env          # lalu isi DB_PASSWORD, dll.
php artisan key:generate
php artisan migrate --seed    # membuat tabel + program Shopee Affiliate
php artisan syahara:buat-user # membuat akun owner untuk login
php artisan serve
```

Buka http://localhost:8000 untuk website, dan http://localhost:8000/login untuk Studio.

Ingin data contoh (produk fiktif) untuk mencoba tampilan? Jalankan `php artisan db:seed --class=DemoSeeder`
(login: `owner@example.test` atau `editor@example.test`, kata sandi `password-demo-123`). **Jangan dijalankan di server production.**

Fitur AI berjalan lewat antrean, jadi jalankan juga `php artisan queue:work` di terminal lain dan isi
`ANTHROPIC_API_KEY` / `OPENAI_API_KEY` di `.env`.

## Dokumen penting

- [`docs/PANDUAN-UJI-MANUAL.md`](docs/PANDUAN-UJI-MANUAL.md) — langkah mencoba semua fitur.
- [`docs/CHECKLIST-PELUNCURAN.md`](docs/CHECKLIST-PELUNCURAN.md) — daftar periksa sebelum go-live (+ `php artisan syahara:cek-kesiapan`).
- [`docs/DEPLOY-COOLIFY.md`](docs/DEPLOY-COOLIFY.md) — **panduan deploy ke Coolify langkah demi langkah**, redeploy aman, backup.
- [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) — persiapan VPS & backup/restore manual.
- [`docs/LAPORAN-KEAMANAN.md`](docs/LAPORAN-KEAMANAN.md) — hasil audit keamanan & paket (CVE).
- [`docs/LAPORAN-VERIFIKASI.md`](docs/LAPORAN-VERIFIKASI.md) — hasil uji keamanan, kinerja, ketahanan, dan browser.

## Menjalankan dengan Docker

```bash
# Uji di komputer sendiri. Buat .env berisi APP_KEY, APP_URL=http://localhost:8080,
# DB_PASSWORD, REDIS_PASSWORD, APP_ENV=local, SESSION_SECURE_COOKIE=false
docker compose -f compose.yaml -f compose.local.yaml up -d --build
docker compose exec app php artisan db:seed --force
docker compose exec app php artisan syahara:buat-user
```

Deploy ke server (Coolify): ikuti [`docs/DEPLOY-COOLIFY.md`](docs/DEPLOY-COOLIFY.md).

## Tes

```bash
php artisan test
vendor/bin/pint --test   # cek gaya penulisan kode
```

## Prinsip penting

- AI hanya membantu; konten **tidak pernah** terbit otomatis tanpa persetujuan manusia.
- Jangan mengarang harga, rating, testimoni, atau hasil uji. Harga selalu disimpan dengan sumber + tanggal cek.
- Tautan affiliate memakai `rel="sponsored nofollow"` dan disertai pengungkapan.
- Tautan keluar lewat `/go/{id}` hanya boleh menuju domain yang diizinkan programnya (mencegah open redirect).
- Jangan pernah commit `.env`, password, atau API key.
