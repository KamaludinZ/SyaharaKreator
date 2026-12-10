# Roadmap & Status

Mengacu pada bagian 15 di `PERENCANAAN.md`.

| Sprint | Isi | Status |
|---|---|---|
| 0 — Foundation | Repo, dokumentasi, Laravel, Docker, database, login, CI | ✅ Selesai (PR pertama) |
| 1 — Public Website | Beranda, navigasi, kategori, listing/detail produk, responsive | ✅ Dasar selesai |
| 2 — CMS & SEO | Editor artikel, versi artikel, media library, metadata, schema, internal link | ⏳ Berikutnya |
| 3 — Affiliate | Program, link manager, redirect aman, click tracking | 🟡 Sebagian (program, link, redirect, klik sudah ada; relasi artikel–produk menunggu Sprint 2) |
| 4 — AI Studio | Provider abstraction, keyword assistant, product analyzer, brief, article writer, SEO audit | ⏳ Provider: Claude + OpenAI |
| 5 — Analytics & Quality | GA4/Search Console, dashboard, keamanan, performa | ⏳ |
| 6 — Release | Konten awal, domain/SSL, backup, monitoring, launch checklist | ⏳ |

## Yang sudah dibangun (PR pertama)

- Login Studio dengan batas percobaan (rate limit), role **owner / admin / editor**, akun nonaktif otomatis ditolak.
- Kelola **kategori** (dengan induk, urutan, aktif/nonaktif), **brand**, **program affiliate** (dengan daftar domain yang diizinkan).
- Kelola **produk**: data utama, spesifikasi, riwayat harga (wajib sumber + tanggal cek), sumber data, link affiliate.
- Website publik: beranda, halaman kategori, detail produk (breadcrumb schema, disclosure affiliate), Tentang, Kontak,
  Kebijakan Privasi, Disclaimer, Ketentuan, `sitemap.xml`, `robots.txt` (memblokir semua di luar production).
- `/go/{id}`: redirect affiliate yang aman + pencatatan klik (klik tim internal tidak dihitung).
- Log aktivitas untuk setiap perubahan di Studio.
- Docker (Nginx + PHP-FPM), `compose.yaml` (app, worker, scheduler, PostgreSQL, Redis), CI GitHub Actions.

## Hasil code review PR pertama (10 Des 2026)

10 temuan diperbaiki, masing-masing dengan tes: pesan sukses/gagal di Studio kini langsung tampil; link affiliate yang domainnya
dicabut otomatis dinonaktifkan; produk tidak menautkan kategori nonaktif; tanggal cek harga memakai WIB; pencarian produk tidak
peka huruf besar/kecil; email login tidak peka huruf besar/kecil; kategori tidak bisa membentuk lingkaran induk; hak akses dicek
pada setiap aksi Livewire; kartu produk menampilkan sumber harga; tabel klik & log aktivitas memakai ULID.

## Keputusan teknis

- **Primary key: ULID** untuk semua tabel domain (dokumen 10.7 meminta satu standar).
- Harga memakai `decimal(15,2)`, semua waktu disimpan UTC.
- Admin dan Studio digabung di `/studio`.
- Tanggal ditampilkan & diinput dalam WIB (`SYAHARA_TIMEZONE`, default Asia/Jakarta); database tetap UTC.
- Provider AI (Sprint 4): **Claude dan OpenAI**, lewat lapisan provider abstraction (keputusan pemilik, 10 Des 2026).
- Kategori tidak dihapus, hanya dinonaktifkan (supaya URL & relasi aman).

## Masih perlu dikonfirmasi pemilik

Lihat bagian 19 `PERENCANAAN.md`: spesifikasi VPS & status Coolify, DNS, provider AI + anggaran,
niche/kategori awal, status Shopee Affiliate & AdSense.
