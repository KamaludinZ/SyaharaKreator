# Laporan Audit Keamanan & Kesiapan Production

Tanggal audit: 13 Desember 2026. Diperiksa ulang otomatis oleh CI setiap ada perubahan.

## 1. Paket & CVE

| Pemeriksaan | Hasil |
|---|---|
| `composer audit` (paket PHP) | **0 celah keamanan** |
| `npm audit` (paket front-end) | **0 celah keamanan** |
| Paket PHP | diperbarui ke versi terbaru: Laravel 13, Livewire 4, Symfony 7.4.26, Guzzle 8.7, Anthropic SDK 1.20, dll. (17 paket) |
| Paket npm | diperbarui ke versi terbaru dalam batas versi (2 paket) |
| Image dasar | PHP 8.4 FPM Alpine (+ `apk upgrade` saat build), Node 24 LTS (hanya untuk build), PostgreSQL 18, Redis 8 |
| Pindai CVE image Docker | Trivy di CI (gagal bila ada CVE CRITICAL/HIGH yang sudah ada tambalannya) |
| Pembaruan berkala | Dependabot mingguan untuk Composer, npm, Docker, GitHub Actions |

Catatan: Anthropic SDK 1.20 menolak opsi `timeout` jika klien HTTP diisi sendiri (dipakai di tes). Kode penyedia Claude
disesuaikan; panggilan production tetap memakai timeout.

Catatan rantai pasok: tag GitHub Action `aquasecurity/trivy-action` 0.0.1–0.34.2 pernah dibajak (GHSA-69fq-xp46-6x23,
Maret 2026). CI memakai versi 0.35.0 yang dinyatakan aman, dengan izin baca saja dan tanpa secret.

## 2. Kode aplikasi (sudah baik sejak audit sebelumnya)

- Hak akses dicek di server (Gate + middleware `active`, juga pada setiap aksi Livewire).
- Login: captcha, batas 5 percobaan per email+IP, sesi diperbarui setelah login, catatan keamanan.
- Konten Markdown dirender dengan `html_input: strip` dan tautan tidak aman diblokir (aman dari XSS).
- Unggahan media dibatasi tipe gambar + ukuran; file unggahan tidak pernah dijalankan sebagai PHP.
- Query database memakai binding (aman dari SQL injection); redirect hanya ke path internal.
- Rahasia (API key, password) hanya dari environment variable, tidak ada di repo.

## 3. Perbaikan di audit ini

| Area | Sebelum | Sesudah |
|---|---|---|
| User container | nginx/supervisor/worker/scheduler berjalan sebagai **root** | semua sebagai `www-data`; kode aplikasi hanya-baca; `no-new-privileges` |
| Port | `8080` dibuka langsung ke host → bisa melewati HTTPS dan memalsukan IP (melemahkan batas login) | tanpa `ports`; hanya lewat proxy Coolify |
| Redis | tanpa password | wajib password |
| Pengaman production | bisa menyala dengan `APP_DEBUG=true` / `APP_KEY` kosong | container menolak menyala |
| Header | tanpa CSP | CSP dasar (`frame-ancestors`, `object-src 'none'`, `base-uri`, `form-action`) + `X-Permitted-Cross-Domain-Policies` |
| Sesi | tidak terenkripsi | `SESSION_ENCRYPT=true`, cookie `Secure` |
| Health check | hanya cek aplikasi menyala | ikut cek database |
| Migrasi saat deploy | langsung migrasi | tunggu DB → backup otomatis bila ada migrasi baru → migrasi berkunci (`--isolated`); batal bila backup gagal |
| Proxy tepercaya | selalu `*` | bisa diatur lewat `TRUSTED_PROXIES` |
| nginx | — | perlindungan httpoxy, gzip, log ke Coolify |
| Environment Coolify | lewat file `.env` (tidak ada di Coolify) | semua variabel tertulis di `compose.yaml`, yang wajib ditandai |

## 4. Yang masih perlu dilakukan pemilik

Lihat daftar di [DEPLOY-COOLIFY.md](DEPLOY-COOLIFY.md): isi variabel wajib, domain, backup off-site (S3), dan
`php artisan syahara:cek-kesiapan` setelah deploy.

Saran lanjutan (opsional): CSP penuh untuk script (perlu build Alpine/Livewire khusus CSP), dan 2FA untuk akun owner.
