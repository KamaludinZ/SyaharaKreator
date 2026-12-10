# Laporan Verifikasi Pra-Deploy

Tanggal: 11 Desember 2026. Diuji di lingkungan pengembangan (PHP 8.3, PostgreSQL 16, Redis), **bukan** di server production.

## Ringkasan

| Aspek | Hasil |
|---|---|
| Tes otomatis | ✅ 134 tes lulus di SQLite dan PostgreSQL; gaya kode (Pint) bersih |
| Dependensi | ✅ `composer audit` dan `npm audit`: 0 celah keamanan |
| Keamanan | ✅ Hak akses dicek di server pada setiap halaman & aksi; 3 temuan diperbaiki (lihat di bawah) |
| Kinerja | ✅ Dengan 5.000 produk, 2.000 artikel, 200.000 klik: semua halaman < 0,15 detik (kecuali sitemap 0,13 detik) |
| Beban | ✅ 16 pengguna bersamaan, 20 detik: 92 permintaan/detik, 0 error, p95 238 ms (server PHP bawaan, 4 CPU) |
| Ketahanan | ✅ Input aneh di URL tidak membuat error; AI macet otomatis ditandai gagal; halaman error berbahasa Indonesia |
| Uji browser | ✅ 35 skenario lulus (publik, Studio owner, pembatasan editor, tampilan ponsel, tanpa error JavaScript) |
| Docker | ⚠️ Belum bisa diuji di sini (tidak ada Docker). Wajib dicoba saat deploy |

## Temuan & perbaikan

1. **Lapisan kedua cek hak akses tidak aktif di 3 halaman** (Pengaturan, Pengguna, Analytics). Pemeriksaan di level route tetap
   ada, tetapi pemeriksaan di setiap aksi Livewire tidak berjalan karena nama method salah. Diperbaiki + tes yang mencoba
   setiap komponen terlarang langsung sebagai editor/admin/akun nonaktif.
2. **Menu ponsel dan tombol "Bandingkan" di website tidak berfungsi** karena Alpine.js tidak dimuat di halaman publik. Diperbaiki.
3. **Kinerja dengan data besar**:
   - Analytics 90 hari: 6 detik → 0,13 detik (penjumlahan klik dipindah ke database).
   - Rekap klik harian untuk 86 hari data: 3 menit → 7 detik (simpan per 1.000 baris).
   - Index database ditambahkan untuk semua kolom relasi (PostgreSQL tidak membuatnya otomatis). Daftar produk Studio halaman 100: 463 ms → 18 ms.
   - Overview Studio: 365 ms → 23 ms; sitemap: 596 ms → 124 ms.
4. **Penguatan keamanan**: cookie sesi otomatis hanya lewat HTTPS di production; file privat tidak bisa diakses lewat URL;
   nginx tidak pernah menjalankan PHP dari folder unggahan.
5. **Ketahanan**: perintah `syahara:ai-bersihkan` (otomatis tiap 10 menit) menandai permintaan AI yang macet > 30 menit sebagai gagal,
   sehingga anggaran AI tidak tertahan bila worker mati. Halaman error 403/404/419/429/500/503 berbahasa Indonesia dan tetap tampil
   walau database bermasalah.

## Hasil uji kinerja (data besar, PostgreSQL)

| Halaman | Query | Waktu |
|---|---|---|
| Beranda | 11 | 17 ms |
| Kategori | 8 | 8 ms |
| Detail produk | 12 | 10 ms |
| Detail artikel | 16 | 18 ms |
| Bandingkan 2 produk | 11 | 11 ms |
| Sitemap (7.000 URL) | 5 | 124 ms |
| Studio Overview | 14 | 23 ms |
| Studio Produk (hal. 100) | 8 | 18 ms |
| Kelola Affiliate | 13 | 51 ms |
| Analytics 90 hari | 18 | 127 ms |

Jumlah query tetap kecil walau data bertambah (tidak ada masalah "N+1").

## Cara mengulang pengujian

```bash
# Tes otomatis
php artisan test

# Data besar untuk uji kinerja (server uji saja, JANGAN production)
php artisan migrate:fresh --seed
php artisan db:seed --class=DemoSeeder
php artisan db:seed --class=PerformanceSeeder
php scripts/bench.php $(pwd)

# Uji browser (butuh Node + Playwright)
php artisan serve --port=8098
node tests/e2e/smoke.js
```

## Catatan untuk production

- Kapasitas di atas diukur dengan server PHP bawaan. Di production (nginx + php-fpm + OPcache + Redis) biasanya lebih tinggi.
- Batas `/go` 60 klik/menit per IP dan login 10 percobaan/menit adalah perlindungan sengaja.
- Sitemap satu file cukup sampai 50.000 URL; bila lebih, perlu dipecah.
- Belum ada Content-Security-Policy (CSP) karena Livewire/Alpine membutuhkan pengaturan khusus; header keamanan lain sudah aktif.
