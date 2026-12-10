# Deployment ke Hostinger VPS (Docker + Coolify)

> Status: **rancangan, belum diuji di VPS Anda**. Spesifikasi VPS dan status Coolify belum dikonfirmasi.
> Jangan mengubah server production tanpa memahami dampaknya.

## 1. Persiapan VPS

- Ubuntu LTS, minimal 2 vCPU / 4 GB RAM / 40 GB SSD (baseline perencanaan).
- Login SSH dengan key, bukan password. Buat user non-root.
- Firewall: buka hanya port 22, 80, 443.
- Pasang Coolify sesuai panduan resmi di https://coolify.io/docs.

## 2. DNS

Arahkan `A record` untuk `syahara.my.id` (dan `www` bila dipakai) ke IP VPS.

## 3. Buat aplikasi di Coolify

1. Hubungkan repository GitHub `KamaludinZ/SyaharaKreator`.
2. Build pack: **Docker Compose** (memakai `compose.yaml`).
3. Domain untuk service `app`: `https://syahara.my.id` (port container **8080**). Coolify mengurus SSL.
4. Isi Environment Variables (jangan commit ke repo):

| Variabel | Contoh / catatan |
|---|---|
| `APP_NAME` | `SYAHARA KREATOR` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | hasil `php artisan key:generate --show` |
| `APP_URL` | `https://syahara.my.id` |
| `APP_LOCALE` | `id` |
| `DB_DATABASE` / `DB_USERNAME` | `syahara_kreator` / `syahara` |
| `DB_PASSWORD` | password acak yang kuat |
| `SYAHARA_CONTACT_EMAIL` | email kontak publik |
| `LOG_CHANNEL` | `stderr` (agar log tampil di Coolify) |
| `ANTHROPIC_API_KEY` | API key Claude dari console.anthropic.com (rahasia) |
| `OPENAI_API_KEY` | API key OpenAI dari platform.openai.com (rahasia) |
| `AI_MONTHLY_BUDGET_IDR` | batas biaya AI per bulan, mis. `200000` |
| `AI_USD_TO_IDR` | kurs perkiraan, mis. `16500` |

5. Deploy. Migrasi database berjalan otomatis saat container `app` start.
6. Setelah deploy pertama, buka terminal container `app` di Coolify lalu jalankan:

```bash
php artisan db:seed --force      # program Shopee Affiliate
php artisan syahara:buat-user    # akun owner
```

## 4. Setelah online

- Cek `https://syahara.my.id/up` (health check) dan `https://syahara.my.id/robots.txt`.
- Daftarkan sitemap `https://syahara.my.id/sitemap.xml` di Google Search Console.
- Atur backup database harian (fitur Backup Coolify untuk PostgreSQL) dan simpan salinan off-site.
- Uji restore backup ke environment uji secara berkala.

## Kapasitas VPS kecil

Service `worker` **wajib** berjalan agar AI Creator Studio memproses permintaan, dan `scheduler` wajib berjalan
untuk rekap klik harian. Untuk VPS dengan RAM 2 GB, kelima service (app, worker, scheduler, postgres, redis) masih muat
untuk trafik awal. Pantau pemakaian RAM di Coolify setelah peluncuran.

## Backup & restore database

**Cara utama:** aktifkan *Scheduled Backups* untuk PostgreSQL di Coolify (harian, simpan minimal 7 hari) dan kirim salinan
ke penyimpanan S3-compatible (off-site). Folder unggahan (`app-storage`) juga perlu dicadangkan.

**Cara manual** (dari terminal VPS, di folder proyek):

```bash
# Backup
docker compose exec -T postgres pg_dump -U syahara -Fc syahara_kreator > backup-$(date +%F).dump

# Restore ke database (HATI-HATI: menimpa data yang ada; coba dulu di server uji)
docker compose exec -T postgres pg_restore -U syahara -d syahara_kreator --clean --if-exists < backup-2026-12-31.dump
```

Uji restore minimal sebulan sekali agar yakin backup benar-benar bisa dipakai.
