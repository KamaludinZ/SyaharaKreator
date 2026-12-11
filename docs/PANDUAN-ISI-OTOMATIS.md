# Panduan: Isi otomatis detail produk dari link

Menu: **Studio → Produk → Tambah produk** (atau edit produk). Kartu paling atas bernama **"Isi otomatis dari link"**.

## Cara pakai

1. Salin link produk atau link affiliate. Contoh: `https://s.shopee.co.id/xxxx` atau `https://shopee.co.id/Nama-Produk-i.123.456`.
2. Tempel link di kotak, lalu tekan **Ambil data**.
3. Kolom yang **masih kosong** akan terisi otomatis: nama, slug, ringkasan, deskripsi, gambar, brand (jika sudah ada di menu Brand), dan spesifikasi. Kolom yang sudah Anda isi **tidak ditimpa**.
4. Harga, link affiliate, dan link sumber ditampilkan sebagai "akan dicatat saat disimpan". Jika tidak mau, tekan "jangan catat" atau "jangan tambahkan".
5. Periksa semua isian, pilih kategori, lalu tekan **Simpan produk**. Status produk tetap **Draf**. Tidak ada yang terbit otomatis.

Jika data tidak bisa diambil, buka halaman produk di toko, salin bagian "Spesifikasi", lalu tekan **"+ Tempel teks spesifikasi dari halaman toko"**. Formatnya `Nama: Nilai` per baris, atau nama dan nilai di baris yang bergantian.

## Dari mana datanya?

| Cara | Kapan dipakai | Data yang didapat |
|---|---|---|
| **Shopee Affiliate Open API** (resmi) | Link Shopee **dan** App ID + Secret sudah dipasang | Nama, gambar, harga terendah–tertinggi, nama toko, link affiliate resmi |
| **Data halaman toko** (Open Graph / JSON-LD) | Toko lain, atau Shopee tanpa API | Tergantung toko. Shopee biasanya **tidak** memberi data lewat cara ini |

Aplikasi hanya membuka **satu halaman, sekali**, saat Anda menekan tombol. Aplikasi tidak merayapi toko dan tidak berjalan sendiri di latar belakang.

## Memasang Shopee Affiliate Open API

1. Masuk ke dashboard **Shopee Affiliate** (affiliate.shopee.co.id) dengan akun affiliate yang sudah disetujui.
2. Cari menu **Open API** lalu ajukan akses. Setelah disetujui, Anda mendapat **App ID** dan **Secret**.
3. Masukkan keduanya di **Coolify → aplikasi → Environment Variables**. Jangan taruh di kode atau chat.
   ```
   SHOPEE_AFFILIATE_APP_ID=angka-app-id
   SHOPEE_AFFILIATE_SECRET=secret-anda
   ```
4. Deploy ulang. Di formulir produk, label akan berubah menjadi **"Shopee API aktif"**.

Jika API menolak (misalnya karena Secret salah), pesan galatnya ditampilkan di kartu tersebut.

## Keamanan & kejujuran

- Hanya domain yang terdaftar di **Program Affiliate → domain yang diizinkan** yang bisa dibuka. Setiap pengalihan link pendek juga diperiksa. Alamat IP, `http://`, dan port tidak diterima.
- Maksimal 10 kali ambil data per menit per pengguna.
- Harga dicatat bersama **sumber** dan **tanggal cek (hari ini)**. Jika harga bervariasi, yang dicatat harga terendah dan Anda diberi tahu.
- Rating, jumlah terjual, dan ulasan **tidak** diambil, supaya tidak ada angka yang cepat basi atau menyesatkan.
- Hak pakai gambar tetap tanggung jawab Anda. Untuk gambar produk, sebaiknya unggah sendiri ke Media Library.
