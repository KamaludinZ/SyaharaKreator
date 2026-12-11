# Panduan SEO & Berbagi Tulisan

## Yang sudah otomatis dikerjakan aplikasi
| Bagian | Keterangan |
|---|---|
| Judul & deskripsi | Setiap halaman punya `<title>` dan meta description. Di artikel bisa diatur sendiri (Meta title/description di form artikel). |
| Canonical | Setiap halaman punya alamat utama; halaman bernomor (`?page=2`) punya canonical sendiri. |
| Sitemap | `/sitemap.xml` berisi kategori, produk, artikel, dan halaman informasi. Artikel `noindex` tidak dimasukkan. |
| robots.txt | Di production: Studio, login, dan tautan `/go/` tidak dirayapi. Di server uji: semua diblokir (agar tidak terindeks). |
| Data terstruktur (schema.org) | Beranda: Organization + WebSite. Artikel: Article + Breadcrumb. Produk: Product + Offer (hanya harga asli) + Breadcrumb. Tidak ada rating/ulasan karangan. |
| Pratinjau saat dibagikan | Gambar 1200×630 bergaya Syahara dibuat otomatis untuk setiap artikel & produk (`/og/...png`). Muncul di WhatsApp, Facebook, X, Telegram. |
| RSS | `/feed.xml` berisi 30 artikel terbaru (bisa dipakai untuk auto-posting). |
| Checklist SEO | Di form artikel Studio: keyword fokus, panjang judul/deskripsi, tautan internal, dll. |
| Kecepatan | Halaman < 150 ms di server uji, gambar lazy-load, huruf dihosting sendiri. |

## Cara membagikan tulisan
1. **Dari website:** di setiap artikel & produk ada tombol **WhatsApp, Facebook, X, Telegram, Salin tautan**. Di HP muncul juga tombol **Bagikan…** (menu bagikan bawaan HP, termasuk Instagram/TikTok bila terpasang).
2. **Dari Studio:** buka artikel yang sudah terbit → kotak **Bagikan artikel** menampilkan pratinjau gambar dan **teks siap salin** (judul + ringkasan + tautan).
3. **Caption khusus tiap platform:** gunakan **AI Social Writer** di AI Creator Studio (tetap dicek manual sebelum diposting).
4. Semua tautan bagikan memakai penanda UTM (`utm_source=whatsapp`, dll.), sehingga di Google Analytics terlihat pembaca datang dari mana.

## Yang perlu Anda lakukan setelah online
1. **Google Search Console:** tambahkan domain `syahara.my.id`, isi kode verifikasi di Studio → Pengaturan, lalu kirim sitemap `https://syahara.my.id/sitemap.xml`.
2. **Google Analytics 4:** isi Measurement ID (G-XXXX) di Studio → Pengaturan.
3. **Cek pratinjau bagikan:** tempel tautan artikel di [Facebook Sharing Debugger](https://developers.facebook.com/tools/debug/) bila gambar belum muncul (Facebook menyimpan pratinjau lama).
4. **Uji data terstruktur:** [Rich Results Test](https://search.google.com/test/rich-results) dengan tautan produk/artikel.
5. **Konten adalah kunci:** tulis artikel yang benar-benar membantu, isi meta description, kaitkan produk, dan tambahkan tautan internal ke artikel lain. SEO butuh waktu (biasanya beberapa minggu sampai bulan).
