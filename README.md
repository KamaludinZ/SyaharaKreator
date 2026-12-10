# SYAHARA KREATOR

Platform konten & affiliate commerce untuk pembaca Indonesia (domain: **syahara.my.id**).
Terdiri dari dua bagian dalam satu aplikasi Laravel:

- **Syahara Public** — website publik: beranda, kategori, detail produk, halaman legal, sitemap.
- **Syahara Studio** (`/studio`) — dashboard privat untuk mengelola kategori, brand, produk, harga, sumber data, dan link affiliate.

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
(login: `owner@example.test` / `password-demo-123`). **Jangan dijalankan di server production.**

## Menjalankan dengan Docker

```bash
cp .env.example .env   # isi APP_KEY dan DB_PASSWORD
docker compose up -d --build
docker compose exec app php artisan db:seed --force
docker compose exec app php artisan syahara:buat-user
```

Panduan deploy ke Hostinger VPS + Coolify: [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md).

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
