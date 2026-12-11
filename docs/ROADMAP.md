# Roadmap & Status

Mengacu pada bagian 15 di `PERENCANAAN.md`.

| Sprint | Isi | Status |
|---|---|---|
| 0 — Foundation | Repo, dokumentasi, Laravel, Docker, database, login, CI | ✅ Selesai (PR pertama) |
| 1 — Public Website | Beranda, navigasi, kategori, listing/detail produk, responsive | ✅ Dasar selesai |
| 2 — CMS & SEO | Editor artikel, versi artikel, media library, metadata, schema, internal link | ✅ Selesai (PR kedua) |
| 3 — Affiliate | Program, link manager, redirect aman, click tracking, laporan komisi | ✅ Selesai (PR ketiga) |
| 4 — AI Studio | Provider abstraction, keyword assistant, product analyzer, brief, article writer, SEO audit | ✅ Selesai (PR keempat) |
| 5 — Analytics & Quality | GA4/Search Console, dashboard, keamanan, performa | ✅ Selesai (PR kelima) |
| 6 — Release | Konten awal, domain/SSL, backup, monitoring, launch checklist | ✅ Kode & dokumen siap (PR keenam). Domain, SSL, konten awal: dikerjakan pemilik saat deploy |
| 7 — Fitur lanjutan (P1) | Perbandingan produk, Research Center, AI Comparison/Social/Refresh, pengingat pembaruan | ✅ Selesai (PR ketujuh) |
| 8 — Fitur lanjutan (P2) | Skor peluang produk, riset kompetitor, kalender konten, perbandingan program affiliate | ✅ Selesai (PR kesembilan) |

## Yang sudah dibangun (PR pertama)

- Login Studio dengan batas percobaan (rate limit), role **owner / admin / editor**, akun nonaktif otomatis ditolak.
- Kelola **kategori** (dengan induk, urutan, aktif/nonaktif), **brand**, **program affiliate** (dengan daftar domain yang diizinkan).
- Kelola **produk**: data utama, spesifikasi, riwayat harga (wajib sumber + tanggal cek), sumber data, link affiliate.
- Website publik: beranda, halaman kategori, detail produk (breadcrumb schema, disclosure affiliate), Tentang, Kontak,
  Kebijakan Privasi, Disclaimer, Ketentuan, `sitemap.xml`, `robots.txt` (memblokir semua di luar production).
- `/go/{id}`: redirect affiliate yang aman + pencatatan klik (klik tim internal tidak dihitung).
- Log aktivitas untuk setiap perubahan di Studio.
- Docker (Nginx + PHP-FPM), `compose.yaml` (app, worker, scheduler, PostgreSQL, Redis), CI GitHub Actions.

## Yang dibangun di Sprint 2 (PR kedua)

- **Artikel** di Studio (`/studio/artikel`): editor Markdown dengan pratinjau, jenis konten (pilar, panduan, perbandingan,
  rekomendasi, ulasan), kategori, tag, gambar sampul, produk terkait.
- **Alur persetujuan**: Draf → Ajukan review → **Disetujui & diterbitkan oleh owner/admin** (bisa dijadwalkan, WIB) → Arsip.
  Editor tidak bisa menerbitkan atau mengubah artikel yang sudah terbit. Tidak ada publikasi otomatis.
- **Riwayat versi**: setiap perubahan judul/isi tersimpan; versi lama bisa dimuat kembali.
- **SEO**: meta title/description, focus keyword, canonical, noindex, checklist on-page SEO, schema `Article` + breadcrumb,
  sitemap otomatis berisi artikel yang terbit.
- **Redirect 301 otomatis** bila slug artikel yang sudah tayang diubah (tidak ada link yang putus).
- **Media Library** (`/studio/media`): unggah gambar JPG/PNG/WebP/GIF maks 5 MB (SVG ditolak demi keamanan), alt text,
  gambar yang dipakai sampul tidak bisa dihapus.
- Website: halaman `/artikel`, halaman artikel (disclosure affiliate otomatis bila ada produk ber-link), "Baca juga",
  artikel terbaru di beranda dan di halaman kategori.

## Yang dibangun di Sprint 3 (PR ketiga)

- **Kelola Affiliate** (`/studio/affiliate`): daftar link dengan klik 30 hari, penanda link yang belum dicek > 30 hari,
  tombol "Sudah dicek", aktif/nonaktif link (hanya bila program aktif dan domain diizinkan).
- **Laporan komisi**: catat komisi dari laporan resmi program (pending/disetujui/dibayar/ditolak), satu nomor pesanan sekali.
  Sistem tidak pernah menebak komisi.
- **Rekap klik harian** (`php artisan syahara:rekap-klik`, otomatis tiap hari 01:10 WIB); data klik mentah > 90 hari dihapus.
- Klik dari bot/crawler/preview WhatsApp tidak dihitung.

## Yang dibangun di Sprint 4 (PR keempat)

- **AI Creator Studio** (`/studio/ai`) dengan dua provider: **Claude** (model default `claude-opus-5-5`) dan **OpenAI**
  (model default `gpt-6.2-sol`). Model & harga bisa diganti lewat `.env`.
- Lima tugas: Keyword Assistant, Product Analyzer, Content Brief, Article Writer, SEO Audit.
- **Article Writer hanya membuat draf** di menu Artikel. Tidak ada yang terbit otomatis; owner/admin tetap harus menyetujui.
- AI diperintah untuk tidak mengarang harga, rating, volume pencarian, komisi, atau testimoni, dan menandai bagian
  `[CEK FAKTA]` / `[PERLU DATA]`.
- **Batas biaya bulanan** (default **Rp200.000**, `AI_MONTHLY_BUDGET_IDR`), batas 30 permintaan/jam per pengguna,
  timeout dan percobaan ulang terbatas. Permintaan ditolak sebelum dikirim bila anggaran tidak cukup.
- Setiap permintaan tercatat: provider, model, versi prompt, token, perkiraan biaya (USD & Rupiah), status, dan error.
- Proses AI berjalan di antrean (worker), jadi halaman tidak macet. Kegagalan AI tidak pernah menghapus draf.
- Editor hanya melihat riwayat AI miliknya; owner/admin melihat semua.

## Yang dibangun di Sprint 5 (PR kelima)

- **Analytics** (`/studio/analytics`, owner/admin): klik affiliate per hari (WIB) untuk 7/30/90 hari, link terlaris,
  komisi dari laporan resmi, status artikel, dan biaya AI. Data pengunjung tetap dilihat di Google Analytics 4.
- **Pengaturan** (`/studio/pengaturan`, owner/admin): email kontak, GA4 Measurement ID, kode verifikasi Search Console,
  ID AdSense + tombol aktif/nonaktif iklan. `/ads.txt` dibuat otomatis. Script GA4/AdSense hanya dipasang di production.
- **Pengguna** (`/studio/pengguna`, hanya owner): tambah akun tim, ubah peran, nonaktifkan akun. Selalu ada minimal satu owner aktif.
- **Header keamanan** di semua halaman (nosniff, anti-iframe, referrer, permissions, HSTS di production).
- Overview Studio kini menampilkan jumlah artikel dan biaya AI bulan ini.

## Yang dibangun di Sprint 6 (PR keenam)

- Perintah `php artisan syahara:cek-kesiapan`: memeriksa konfigurasi production, akun owner, sisa data contoh, dan pengaturan.
- [`CHECKLIST-PELUNCURAN.md`](CHECKLIST-PELUNCURAN.md), [`PANDUAN-UJI-MANUAL.md`](PANDUAN-UJI-MANUAL.md), panduan backup & restore di `DEPLOYMENT.md`.
- Akun demo editor (`editor@example.test`) untuk menguji hak akses.

## Yang dibangun di Sprint 7 — fitur lanjutan P1 (PR ketujuh)

- **Halaman Bandingkan** (`/bandingkan`): pilih 2–4 produk di halaman kategori, tampil tabel spesifikasi + harga (dengan sumber
  & tanggal cek) hanya dari data katalog. Halaman ini `noindex`.
- **Research Center** (`/studio/riset`): proyek riset berisi keyword (volume/difficulty wajib disertai sumber + tanggal),
  catatan, dan hasil AI yang disimpan dari AI Creator Studio ("Simpan ke Research").
- Tugas AI baru: **Comparison Writer**, **Social Writer** (Instagram, TikTok, Facebook, X, WhatsApp), **Content Refresh**.
- **Pengingat pembaruan konten** di Overview: artikel terbit yang > 180 hari tidak diubah atau harga produknya > 30 hari tidak dicek.

## Yang dibangun di Sprint 8 — fitur lanjutan P2 (PR kesembilan)

- **Peluang Produk** (`/studio/peluang`, owner/admin): skor 0–100 yang transparan, hanya dari data internal
  (klik 30 hari, celah artikel, kelengkapan data produk), plus saran tindakan. Tidak memakai data pasar dari luar.
- **Riset kompetitor** di Research Center: catat nama, URL, dan catatan kompetitor (ditempel manual, tanpa scraping).
  Tugas AI baru **Competitor Analysis** untuk mencari celah konten; dilarang menyalin dan menebak traffic.
- **Kalender Konten** (`/studio/kalender`): rencana tayang + penanggung jawab per artikel, jadwal terbit, artikel terbit,
  dan daftar yang lewat rencana. Filter "Punya saya".
- **Analytics**: tabel perbandingan per program affiliate (link aktif, klik, komisi pending & dikonfirmasi).
- Sengaja **tidak** dibangun: mode SaaS/langganan multi-pengguna. Ini keputusan bisnis pemilik dan butuh pembayaran.

## Tambahan 11 Des 2026 — keamanan & operasional

- Identitas visual khas mengikuti logo maskot (lihat `docs/DESAIN.md`).
- **Captcha** gambar di halaman login (dibuat sendiri di server, tanpa layanan luar), sekali pakai, berlaku 5 menit.
- **Monitoring** (`/studio/monitoring`): kondisi aplikasi (database, cache, antrean, penjadwal, error log) dan server (disk, RAM, CPU),
  serta keamanan (pemeriksaan konfigurasi + catatan login gagal, captcha salah, akses ditolak; disimpan 90 hari).
- **Backup & Restore** (`/studio/backup`, hanya owner): database + file media dalam satu .zip, backup otomatis harian 02.30 WIB,
  unduh/unggah, pemulihan dengan konfirmasi + password + backup pengaman otomatis. Perintah: `syahara:backup`, `syahara:pulihkan`.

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

Lihat bagian 19 `PERENCANAAN.md`: spesifikasi VPS & status Coolify, DNS, anggaran AI (sementara Rp200.000/bulan),
status Shopee Affiliate & AdSense.
