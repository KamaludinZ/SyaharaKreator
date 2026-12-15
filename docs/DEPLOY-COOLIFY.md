# Panduan Deploy ke Coolify (langkah demi langkah)

Panduan ini untuk pemula. Ikuti urutannya dari atas ke bawah. Anda **belum perlu** domain atau API key
untuk mencoba aplikasi: bagian yang menunggu domain/API key ditandai **(nanti)**.

> Istilah singkat
> - **Deploy**: memasang aplikasi ke server. **Redeploy**: memasang ulang versi terbaru.
> - **Environment variable (env)**: pengaturan rahasia/opsi yang diisi di Coolify, bukan di kode.
> - **Volume**: "hardisk" khusus milik container. Isinya **tetap ada** walau aplikasi di-redeploy.

---

## Gambaran sistem

`compose.yaml` menjalankan 5 bagian (service):

| Service | Tugas | Data disimpan di volume |
|---|---|---|
| `app` | Website + Creator Studio (nginx + PHP). Menjalankan migrasi database saat deploy. | `app-storage` (foto, file backup) |
| `worker` | Memproses antrean (permintaan AI, dll.) | `app-storage` |
| `scheduler` | Tugas terjadwal: rekap klik, backup harian 02:30 WIB, dll. | `app-storage` |
| `postgres` | Database PostgreSQL 18 | `postgres-data` |
| `redis` | Cache, sesi login, antrean | `redis-data` |

Keamanan yang sudah disiapkan:
- Semua proses aplikasi berjalan sebagai user biasa (`www-data`), **bukan root**.
- Database dan Redis **tidak dibuka ke internet** (tanpa `ports`), Redis memakai password.
- Container menolak menyala bila `APP_KEY` kosong atau `APP_DEBUG=true` di production.
- Health check `/up` ikut mengecek database. Coolify tahu kalau aplikasi bermasalah.
- Setiap redeploy yang membawa perubahan database **otomatis membuat backup dulu**. Jika backup gagal,
  perubahan database dibatalkan supaya data lama aman.

---

## Langkah 1: Siapkan 3 password acak

Buka **Coolify → Servers → (server Anda) → Terminal** (atau SSH ke VPS), lalu jalankan perintah ini satu per satu.
Salin hasilnya ke catatan aman (misalnya password manager). **Jangan** dikirim lewat chat.

```bash
echo "base64:$(openssl rand -base64 32)"   # hasil = APP_KEY (harus diawali base64:)
openssl rand -hex 24                         # hasil = DB_PASSWORD
openssl rand -hex 24                         # hasil = REDIS_PASSWORD
```

> **Penting:** simpan `APP_KEY` baik-baik dan jangan diganti setelah aplikasi dipakai. Jika hilang/diganti,
> semua orang harus login ulang dan data terenkripsi tidak bisa dibuka.

## Langkah 2: Buat aplikasi di Coolify

1. **Projects → (pilih/buat project) → + New → Resource**.
2. Pilih **Private Repository (with GitHub App)** atau **Public Repository**, lalu pilih repo `KamaludinZ/SyaharaKreator`,
   branch `main`.
3. **Build Pack**: pilih **Docker Compose**.
4. **Base Directory**: `/` dan **Docker Compose Location**: `/compose.yaml`.
5. Klik **Continue / Save**. Coolify membaca `compose.yaml` dan menampilkan 5 service.

## Langkah 3: Isi Environment Variables

Buka tab **Environment Variables**. Coolify otomatis membuat daftar dari `compose.yaml`.
Variabel yang **wajib** (deploy ditolak bila kosong) ditandai Coolify:

| Variabel | Isi |
|---|---|
| `APP_KEY` | hasil langkah 1 (diawali `base64:`) |
| `APP_URL` | alamat situs. Sebelum punya domain: alamat sementara dari langkah 4. Nanti: `https://syahara.my.id` |
| `DB_PASSWORD` | hasil langkah 1 |
| `REDIS_PASSWORD` | hasil langkah 1 |

Variabel lain sudah punya nilai bawaan yang aman. Yang boleh Anda ubah:

| Variabel | Bawaan | Keterangan |
|---|---|---|
| `SYAHARA_CONTACT_EMAIL` | kosong | email kontak di halaman /kontak |
| `MAIL_FROM_ADDRESS` | hello@example.com | ganti ke email domain Anda **(nanti)** |
| `ANTHROPIC_API_KEY` | kosong | **(nanti)** API key Claude, dari console.anthropic.com |
| `OPENAI_API_KEY` | kosong | **(nanti)** API key OpenAI, dari platform.openai.com |
| `AI_MONTHLY_BUDGET_IDR` | 200000 | batas biaya AI per bulan (Rupiah) |
| `SHOPEE_AFFILIATE_APP_ID` / `SHOPEE_AFFILIATE_SECRET` | kosong | **(nanti)** dari Shopee Affiliate → Open API |
| `BACKUP_KEEP` | 7 | jumlah backup harian yang disimpan |
| `LOG_LEVEL` | warning | ubah ke `debug` hanya sementara saat mencari masalah |

Tandai API key dan password sebagai **secret/locked** di Coolify (ikon gembok) agar tidak tampil di layar.

**Jangan diubah** kecuali Anda paham: `APP_ENV` (harus `production`), `APP_DEBUG` (harus `false`),
`RUN_MIGRATIONS` dan `BACKUP_BEFORE_MIGRATE` (harus `true`).

## Langkah 4: Domain

Di halaman aplikasi, pada service **app**, isi kolom **Domains**. Port container **8080** wajib ditulis.

- **Sebelum punya domain (uji coba):** pakai alamat gratis sslip.io:
  `https://syahara.IP-VPS-ANDA.sslip.io:8080` (contoh `https://syahara.103.12.34.56.sslip.io:8080`).
  Isi `APP_URL` dengan alamat yang sama **tanpa** `:8080`.
- **(nanti) Setelah domain siap:** buat `A record` `syahara.my.id` (dan `www` bila perlu) ke IP VPS di panel DNS,
  tunggu aktif, lalu ganti Domains menjadi `https://syahara.my.id:8080` dan `APP_URL=https://syahara.my.id`.
  Coolify membuat sertifikat HTTPS (Let's Encrypt) otomatis. Klik **Redeploy**.

Service `worker`, `scheduler`, `postgres`, `redis` **tidak** diberi domain.

### Jika DNS memakai Cloudflare

1. Di Cloudflare → **DNS**: `A` `syahara.my.id` → IP VPS, dan `CNAME` `www` → `syahara.my.id`.
   Biarkan **DNS only (awan abu-abu)** sampai deploy pertama berhasil dan HTTPS dari Coolify aktif.
2. Cek DNS sudah aktif dari Terminal server Coolify: `getent hosts syahara.my.id` harus menampilkan IP VPS.
3. Domains service `app`: `https://syahara.my.id:8080,https://www.syahara.my.id:8080` (dipisah koma).
   Di pengaturan aplikasi, atur **Direction** ke *Redirect to non-www* agar `www` dialihkan ke alamat utama.
4. **(opsional, setelah HTTPS jalan)** Ubah ke **Proxied (awan oranye)** untuk perlindungan Cloudflare.
   Wajib: Cloudflare → **SSL/TLS → Overview** = **Full (strict)**. Mode *Flexible* membuat situs berputar-putar
   (*too many redirects*).

## Langkah 5: Deploy pertama

1. Klik **Deploy**. Build pertama bisa 5–10 menit.
2. Buka tab **Logs**. Service `app` akan menulis `[syahara:app] siap` bila berhasil.
3. Buka `https://ALAMAT-ANDA/up` → harus tampil halaman hijau "Application up".
4. Buka **Terminal** di Coolify, pilih container **app**, lalu jalankan:

```bash
php artisan db:seed --force        # data awal (program Shopee Affiliate)
php artisan syahara:buat-user      # buat akun owner (ikuti pertanyaannya)
php artisan syahara:cek-kesiapan   # cek pengaturan production
```

5. Login di `https://ALAMAT-ANDA/login`.

## Langkah 6: Backup (sangat penting)

Aplikasi sudah otomatis membuat backup:
- **Harian 02:30 WIB** (database + foto), menyimpan 7 terakhir, di volume `app-storage`.
- **Sebelum setiap migrasi** saat redeploy (nama file berakhiran `-otomatis-sebelum-migrasi.zip`).
- Bisa dibuat/diunduh/dipulihkan manual di **Studio → Backup** (khusus owner).

Tetapi backup itu masih di **server yang sama**. Jika VPS rusak, backup ikut hilang. Maka tambahkan salinan di luar server:

1. **(disarankan)** Siapkan penyimpanan S3-compatible (mis. Cloudflare R2, Backblaze B2, atau S3 Hostinger), lalu daftarkan di
   **Coolify → Storages (S3)**.
2. Di aplikasi → **Persistent Storage**, pada volume `app-storage` pilih **Configure Backup**
   (atau tab **Backups → Add backup → Storage backup**), frekuensi **daily**, aktifkan **S3**.
   Volume ini berisi foto dan semua file backup aplikasi, jadi semuanya ikut tersalin.
3. Paling sederhana tanpa S3: seminggu sekali, unduh backup terbaru dari **Studio → Backup** ke laptop/Google Drive.

> Jangan mem-backup volume `postgres-data` secara mentah saat database menyala (hasilnya bisa rusak).
> Gunakan backup aplikasi di atas, atau perintah `pg_dump` di bawah.

Backup database manual (Terminal Coolify → container **postgres**):

```bash
pg_dump -U "$POSTGRES_USER" -Fc "$POSTGRES_DB" > /tmp/syahara-$(date +%F).dump
```

**Uji pemulihan** minimal sebulan sekali di server uji: unggah file backup di Studio → Backup → Pulihkan.

## Redeploy yang aman

Setiap ada perubahan kode di `main`, klik **Redeploy** (atau aktifkan *Auto Deploy*). Yang terjadi:

1. Image baru dibangun. Situs lama tetap jalan selama build.
2. Container lama dihentikan. Worker diberi waktu 60 detik menyelesaikan job.
3. Container `app` baru: cek pengaturan → tunggu database → **backup bila ada migrasi baru** → migrasi → menyala.
4. `worker` dan `scheduler` baru menyala setelah `app` sehat.

Data di volume **tidak tersentuh**. Yang **menghapus data** hanyalah:
- Menghapus resource dengan centang **"Delete volumes"** / menghapus volume di **Persistent Storage**.
- Menjalankan `docker volume rm` / `docker compose down -v` di server.
- Perintah `php artisan migrate:fresh` / `db:wipe` (**jangan pernah** di production).

Jika redeploy gagal, buka **Logs** service `app`. Pesan berawalan `[syahara:app] GAGAL` menjelaskan penyebabnya.
Data lama tetap aman; perbaiki pengaturannya lalu **Redeploy** lagi.

## Hal yang tidak boleh diubah sembarangan

- **Versi PostgreSQL** (`postgres:18-alpine`). Naik versi mayor (mis. ke 19) butuh proses upgrade data khusus.
  Tanyakan dulu sebelum mengubahnya.
- **Nama volume** di `compose.yaml` (`app-storage`, `postgres-data`, `redis-data`). Mengganti nama = Coolify membuat volume
  baru yang kosong (data lama tidak terhapus tapi tidak terpakai).
- `APP_KEY` setelah aplikasi dipakai.

## Pemeliharaan keamanan

- **Dependabot** (GitHub) membuka PR otomatis setiap minggu bila ada versi paket baru. Merge bila CI hijau, lalu Redeploy.
- CI GitHub membangun image Docker, menguji redeploy tanpa kehilangan data, dan memindai CVE image dengan Trivy.
- Redeploy minimal sebulan sekali walau tanpa perubahan kode, supaya image mendapat tambalan keamanan terbaru
  (pilih **Redeploy** dengan opsi *without cache* / *Force rebuild*).
- Di VPS: buka port 22, 80, 443 saja; login SSH pakai key; aktifkan update otomatis Ubuntu (`unattended-upgrades`).

## Masalah yang sering terjadi

| Gejala | Penyebab & solusi |
|---|---|
| Deploy ditolak "required variable ... is missing" | Variabel wajib (langkah 3) belum diisi. |
| Log: `GAGAL: APP_KEY kosong atau salah format` | `APP_KEY` harus diawali `base64:` (langkah 1). |
| Log: `Database belum bisa dihubungi` | Cek `DB_PASSWORD`. **Jangan** ganti `DB_PASSWORD` setelah database dibuat: PostgreSQL tetap memakai password lama. |
| Log: `Backup sebelum migrasi GAGAL` | Biasanya disk penuh. Kosongkan ruang disk VPS, lalu Redeploy. |
| Bisa buka situs tapi tidak bisa login / "Page Expired" | `APP_URL` tidak sama dengan alamat yang dibuka, atau situs dibuka lewat `http://` (harus `https://`). |
| Error "Permission denied" di folder storage | Hanya terjadi bila volume dibuat oleh versi lama (root). Jalankan di terminal VPS: `docker run --rm -v NAMA_VOLUME_APP_STORAGE:/d alpine chown -R 82:82 /d` lalu Redeploy. |
