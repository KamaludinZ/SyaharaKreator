# Deployment ke Hostinger VPS (Docker + Coolify)

> Status: Coolify sudah terpasang. Image Docker diuji otomatis di GitHub CI (build, health check, non-root, redeploy tanpa kehilangan data).
> Jangan mengubah server production tanpa memahami dampaknya.

## 1. Persiapan VPS

- Ubuntu LTS, minimal 2 vCPU / 4 GB RAM / 40 GB SSD (baseline perencanaan).
- Login SSH dengan key, bukan password. Buat user non-root.
- Firewall: buka hanya port 22, 80, 443 (plus 8000 untuk dashboard Coolify selama dashboard belum diberi domain sendiri).
- Pasang Coolify sesuai panduan resmi di https://coolify.io/docs.

## 2. Deploy aplikasi di Coolify

Ikuti **[DEPLOY-COOLIFY.md](DEPLOY-COOLIFY.md)**: password acak, environment variables, domain (bisa sslip.io dulu
sebelum DNS siap), deploy pertama, backup off-site, dan redeploy aman.

## Kapasitas VPS kecil

Service `worker` **wajib** berjalan agar AI Creator Studio memproses permintaan, dan `scheduler` wajib berjalan
untuk rekap klik harian. Untuk VPS dengan RAM 2 GB, kelima service (app, worker, scheduler, postgres, redis) masih muat
untuk trafik awal. Pantau pemakaian RAM di Coolify setelah peluncuran.

## Backup & restore database

**Cara utama:** backup otomatis aplikasi (harian 02:30 WIB + sebelum setiap migrasi) yang tersimpan di volume `app-storage`,
lalu salin volume itu ke S3 lewat fitur *Storage backup* Coolify. Detail: [DEPLOY-COOLIFY.md](DEPLOY-COOLIFY.md#langkah-6-backup-sangat-penting).

**Cara manual** (dari terminal VPS, di folder proyek):

```bash
# Backup
docker compose exec -T postgres sh -c 'pg_dump -U "$POSTGRES_USER" -Fc "$POSTGRES_DB"' > backup-$(date +%F).dump

# Restore ke database (HATI-HATI: menimpa data yang ada; coba dulu di server uji)
docker compose exec -T postgres sh -c 'pg_restore -U "$POSTGRES_USER" -d "$POSTGRES_DB" --clean --if-exists' < backup-2026-12-31.dump
```

Uji restore minimal sebulan sekali agar yakin backup benar-benar bisa dipakai.
