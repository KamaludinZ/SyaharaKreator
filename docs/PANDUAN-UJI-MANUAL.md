# Panduan Uji Manual

Panduan ini untuk mencoba semua fitur secara langsung sebelum peluncuran. Gunakan **server uji atau komputer sendiri**,
bukan server production, karena langkah awalnya membuat data contoh.

## Persiapan (sekali saja)

```bash
php artisan migrate:fresh --seed
php artisan db:seed --class=DemoSeeder
php artisan queue:work      # biarkan berjalan di terminal terpisah (untuk fitur AI)
php artisan serve
```

Akun contoh (kata sandi sama: `password-demo-123`):

| Akun | Peran | Untuk menguji |
|---|---|---|
| `owner@example.test` | Owner | semua fitur |
| `editor@example.test` | Editor | pembatasan hak akses |

Untuk AI, isi `ANTHROPIC_API_KEY` dan/atau `OPENAI_API_KEY` di `.env`, lalu jalankan ulang `php artisan serve` dan `queue:work`.

## A. Website publik

1. Buka beranda: kategori, produk, dan artikel contoh tampil. Coba di ponsel (tampilan responsif).
2. Buka satu produk: ada harga + sumber + tanggal cek, disclosure affiliate, tombol beli.
3. Klik tombol beli: Anda dibawa ke toko lewat `/go/...`. (Klik saat login tidak dihitung.)
4. Buka `/artikel`, satu artikel, dan halaman Tentang/Kontak/Kebijakan Privasi/Disclaimer/Ketentuan.
5. Buka `/sitemap.xml` dan `/robots.txt`.

## B. Login & hak akses

1. Buka `/login`. Salah kata sandi beberapa kali → muncul batas percobaan.
2. Masuk sebagai **editor**: menu Produk, Kategori, Affiliate, Analytics, Pengaturan, Pengguna **tidak** muncul.
   Coba buka `/studio/produk` langsung → harus ditolak (403).
3. Masuk sebagai **owner**: semua menu muncul.

## C. Katalog (owner)

1. Buat kategori, brand, lalu produk baru. Tambah spesifikasi, harga (wajib sumber + tanggal), sumber data.
2. Tambah link affiliate dengan domain di luar Shopee → harus ditolak.
3. Terbitkan produk, lihat di website.

## D. Artikel & SEO

1. Sebagai editor: buat artikel, simpan, ajukan review. Editor **tidak** bisa menerbitkan.
2. Sebagai owner: buka artikel, terbitkan (atau jadwalkan). Cek di website.
3. Ubah slug artikel yang sudah terbit → URL lama otomatis pindah (301) ke URL baru.
4. Coba "Riwayat versi" lalu muat versi lama.
5. Unggah gambar di Media Library, pakai sebagai sampul.

## E. Affiliate & komisi

1. Studio → Kelola Affiliate: lihat klik 30 hari, tandai "Sudah dicek", nonaktifkan/aktifkan link.
2. Tab Laporan komisi: catat komisi dari laporan resmi. Nomor pesanan yang sama tidak bisa dicatat dua kali.

## F. AI Creator Studio

1. Studio → AI Creator Studio. Lihat sisa anggaran bulan ini.
2. Keyword Assistant: isi topik (mis. "keyboard untuk kerja"), kirim. Tunggu hasil muncul (halaman memperbarui sendiri).
3. Article Writer: isi judul + brief. Setelah selesai, muncul link ke **draf** artikel di menu Artikel. Pastikan statusnya Draf.
4. SEO Audit: pilih artikel, kirim. Isi artikel tidak berubah.
5. Cek riwayat: tercatat model, token, dan biaya. Sebagai editor, Anda hanya melihat riwayat milik sendiri.
6. Untuk menguji batas anggaran: ubah `AI_MONTHLY_BUDGET_IDR=1` di `.env` → permintaan baru ditolak.

## F2. Fitur lanjutan

1. Halaman kategori: centang "Bandingkan" pada 2–4 produk → tekan tombol "Bandingkan". Kolom tanpa data tampil "—".
2. Studio → Research Center: buat proyek, tambah keyword. Isi volume tanpa sumber → harus ditolak.
3. Di AI Creator Studio, buka hasil yang selesai → pilih proyek → "Simpan ke Research". Hasil muncul di proyek.
4. Coba tugas AI Comparison Writer, Social Writer, dan Content Refresh.
5. Overview: kotak "Konten perlu diperbarui" muncul bila ada artikel lama atau harga produk yang sudah > 30 hari.
6. Studio → Peluang Produk (owner/admin): urutan skor tertinggi, kolom saran tindakan. Login editor → harus ditolak (403).
7. Research Center → proyek → tambah kompetitor (URL harus diawali http/https). Coba tugas AI Competitor Analysis.
8. Buka artikel → isi "Rencana tayang" dan "Penanggung jawab" → simpan. Cek di Studio → Kalender Konten.
9. Analytics: tabel "Perbandingan program affiliate" tampil per program.

## G. Analytics, Pengaturan, Pengguna (owner)

1. Analytics: ganti rentang 7/30/90 hari.
2. Pengaturan: isi email kontak (cek halaman Kontak), GA4 `G-TEST1234`, ID AdSense → `/ads.txt` muncul.
3. Pengguna: buat akun editor baru, ubah perannya, nonaktifkan → akun itu tidak bisa masuk lagi.
   Coba nonaktifkan akun sendiri atau menurunkan owner terakhir → ditolak.

## G2. Captcha, Monitoring, Backup & Restore

1. Buka `/login`: harus ada gambar kode captcha. Tekan tombol ↻ untuk mengganti kode. Kode salah → muncul pesan, login ditolak.
2. Studio → Monitoring (owner/admin): tab **Kondisi sistem** menampilkan database, cache, antrean, penjadwal, disk, RAM, CPU.
   Tab **Keamanan** menampilkan pemeriksaan konfigurasi dan kejadian (login gagal, captcha salah, akses ditolak).
3. Login sebagai editor lalu buka `/studio/monitoring` → harus ditolak (403) dan tercatat di tab Keamanan.
4. Studio → Backup & Restore (hanya owner): tekan "Buat backup sekarang" → tunggu status "Selesai" → file muncul di daftar → coba Unduh.
5. Uji pemulihan **di server uji, bukan server utama**: ubah satu produk → Pulihkan backup tadi (ketik PULIHKAN + password) → produk kembali seperti semula.
   Sistem otomatis membuat backup "pengaman" sebelum memulihkan.
6. Dari terminal: `php artisan syahara:backup` dan `php artisan syahara:pulihkan <nama-file>` (bila halaman web tidak bisa dibuka).

## H. Sebelum peluncuran

Jalankan `php artisan syahara:cek-kesiapan` dan ikuti [`CHECKLIST-PELUNCURAN.md`](CHECKLIST-PELUNCURAN.md).

Temukan masalah? Catat langkah, hasil yang diharapkan, dan yang terjadi (sertakan screenshot), lalu sampaikan.
