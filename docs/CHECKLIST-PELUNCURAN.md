# Checklist Peluncuran SYAHARA KREATOR

Centang satu per satu sebelum website diumumkan. Jalankan juga perintah otomatis berikut di container `app`:

```bash
php artisan syahara:cek-kesiapan
```

Perintah ini hanya memeriksa (tidak mengubah apa pun). Semua baris **GAGAL** wajib diperbaiki; **PERINGATAN** sebaiknya diperbaiki.

## 1. Server & domain

- [ ] VPS Hostinger aktif, Coolify terpasang, firewall hanya membuka port 22, 80, 443.
- [ ] DNS `syahara.my.id` (dan `www`) mengarah ke IP VPS.
- [ ] SSL aktif (gembok hijau) dan `http://` otomatis pindah ke `https://`.
- [ ] Variabel di Coolify: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://syahara.my.id`, `APP_KEY`, `DB_PASSWORD` kuat.
- [ ] Service `worker` dan `scheduler` berjalan (lihat status di Coolify).
- [ ] `https://syahara.my.id/up` menampilkan halaman sehat.

## 2. Akun & keamanan

- [ ] Akun owner dibuat dengan `php artisan syahara:buat-user` memakai email asli dan kata sandi kuat.
- [ ] **Jangan** menjalankan `DemoSeeder` di production. Jika terlanjur: hapus akun `@example.test` dan konten `[CONTOH]`.
- [ ] Akun tim (editor/admin) dibuat lewat Studio → Pengguna, peran sesuai kebutuhan.
- [ ] File `.env` tidak pernah masuk ke GitHub.

## 3. Backup

- [ ] Scheduled Backup PostgreSQL di Coolify aktif (harian) + salinan off-site.
- [ ] Sudah pernah mencoba restore backup ke server uji (lihat `DEPLOYMENT.md`).

## 4. Konten & kepatuhan

- [ ] Halaman Tentang, Kontak, Kebijakan Privasi, Disclaimer, Ketentuan sudah dibaca ulang dan sesuai.
- [ ] Email kontak diisi (Studio → Pengaturan).
- [ ] Minimal beberapa artikel pilar dan produk sudah terbit, semuanya sudah direview manusia.
- [ ] Setiap harga punya sumber + tanggal cek; tidak ada rating/testimoni karangan.
- [ ] Link affiliate sudah dicoba satu per satu (Studio → Kelola Affiliate → "Sudah dicek").
- [ ] Disclosure affiliate tampil di halaman produk & artikel yang memuat link.

## 5. SEO & analytics

- [ ] Search Console: masukkan kode verifikasi di Studio → Pengaturan, verifikasi, lalu kirim `https://syahara.my.id/sitemap.xml`.
- [ ] GA4: buat property, masukkan Measurement ID di Studio → Pengaturan, cek data real-time.
- [ ] `https://syahara.my.id/robots.txt` tidak memblokir seluruh situs (hanya /studio, /login, /go/).

## 6. AI Creator Studio

- [ ] `ANTHROPIC_API_KEY` dan/atau `OPENAI_API_KEY` diisi di Coolify (bukan di repo).
- [ ] `AI_MONTHLY_BUDGET_IDR` sesuai anggaran (default Rp200.000) dan batas pengeluaran juga diatur di dashboard provider.
- [ ] Coba satu permintaan kecil (Keyword Assistant) dan pastikan biaya tercatat.

## 7. Iklan (setelah disetujui AdSense)

- [ ] Isi ID penerbit AdSense, aktifkan iklan, cek `https://syahara.my.id/ads.txt`.
