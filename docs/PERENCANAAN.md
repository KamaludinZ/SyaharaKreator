**SYAHARA KREATOR**

**Dokumentasi Lengkap Proyek**

*Business Concept • Product Requirements • Technical Architecture •
Database • UI/UX • Roadmap*

Domain: syahara.my.id  
Hosting: Hostinger VPS  
Model: Affiliate + Advertising + AI Creator Studio  
Dokumen versi 1.0 \| 10 Desember 2026

# Informasi Dokumen

| Nama dokumen   | Dokumentasi Lengkap SYAHARA KREATOR                                              |
|----------------|----------------------------------------------------------------------------------|
| Versi          | 1.0                                                                              |
| Tanggal        | 10 Desember 2026                                                                 |
| Status         | Baseline perencanaan; belum merupakan bukti implementasi                         |
| Pemilik proyek | Pengguna / pemilik SYAHARA KREATOR                                               |
| Domain         | syahara.my.id                                                                    |
| Tujuan         | Menjadi acuan pengembangan MVP, pengujian, deployment, dan pengembangan lanjutan |

Catatan: spesifikasi ini merangkum pembahasan dan keputusan yang
tersedia dalam percakapan. Hal yang belum dikonfirmasi ditandai sebagai
rancangan, asumsi, atau pekerjaan lanjutan.

# 1. Ringkasan Eksekutif

SYAHARA KREATOR adalah rancangan platform bisnis digital berbasis konten
dan affiliate commerce yang menggabungkan website publik berorientasi
SEO dengan dashboard internal bernama Creator Studio. Tujuan utamanya
adalah membangun aset digital jangka panjang yang berpotensi
menghasilkan pendapatan dari program affiliate—dengan Shopee Affiliate
sebagai kanal awal—serta iklan seperti Google AdSense setelah memenuhi
ketentuan platform.

Platform juga dirancang memiliki perangkat bantu riset dan produksi
konten berbasis AI. AI digunakan untuk mempercepat riset kata kunci,
analisis produk, penyusunan brief, pembuatan draf artikel, pemeriksaan
SEO, dan materi distribusi sosial. Konten tetap melalui pemeriksaan dan
persetujuan manusia sebelum dipublikasikan.

Dokumen ini menggabungkan keputusan, rancangan produk, arsitektur
teknis, database, UI/UX, struktur repository, strategi monetisasi,
keamanan, deployment, serta roadmap yang dibahas dalam percakapan.
Dokumen ini adalah baseline perencanaan; beberapa detail masih perlu
diverifikasi sebelum implementasi produksi.

# 2. Keputusan Proyek dan Status

| **Area**               | **Keputusan / Status**                                                                                                 |
|------------------------|------------------------------------------------------------------------------------------------------------------------|
| Nama produk            | SYAHARA KREATOR                                                                                                        |
| Domain                 | syahara.my.id (sudah dimiliki menurut konfirmasi pengguna)                                                             |
| Target pasar           | Indonesia; bahasa utama Bahasa Indonesia                                                                               |
| Model bisnis           | Affiliate commerce + iklan; peluang direct advertising dan produk digital sebagai pengembangan                         |
| Program affiliate awal | Shopee Affiliate; ketentuan, akses data, dan kelayakan media harus diverifikasi pada saat pendaftaran/penggunaan       |
| Hosting                | Hostinger VPS                                                                                                          |
| Deployment             | Docker + Coolify (rencana; konfigurasi aktual belum diverifikasi)                                                      |
| Repository             | GitHub; repository khusus syahara-kreator belum dikonfirmasi sudah dibuat                                              |
| Lingkup                | MVP lengkap secara bertahap: website publik + dashboard + AI tools                                                     |
| Arsitektur             | Modular Monolith                                                                                                       |
| Backend / frontend     | Laravel + Livewire; versi stabil dan kompatibilitas dependency diverifikasi saat bootstrap                             |
| Database               | PostgreSQL                                                                                                             |
| Cache / queue          | Redis (sesuai kebutuhan dan kapasitas VPS)                                                                             |
| AI                     | Integrasi API melalui lapisan provider abstraction; provider/model belum diputuskan                                    |
| Publikasi konten       | AI-assisted, human-reviewed, human-approved                                                                            |
| Sasaran waktu          | Roadmap awal 12 minggu; estimasi, bukan jaminan durasi                                                                 |
| Sasaran bisnis         | Membangun aset digital yang dapat tumbuh menjadi sumber pendapatan semi-pasif/jangka panjang; pendapatan tidak dijamin |

Pemisahan status penting: domain syahara.my.id dan pilihan Hostinger VPS
telah dikonfirmasi oleh pengguna. Detail paket VPS (CPU, RAM, disk),
repository GitHub, konfigurasi DNS, status Coolify, provider AI, serta
status akun affiliate/AdSense belum dikonfirmasi.

# 3. Visi, Tujuan, dan Prinsip Produk

## 3.1 Visi

Membangun media rekomendasi dan panduan produk yang berguna bagi
konsumen Indonesia, didukung sistem internal yang membantu pemilik
mengelola riset, produk, konten, SEO, affiliate link, dan analitik
secara efisien.

## 3.2 Tujuan bisnis

- Mendatangkan pengunjung relevan melalui pencarian organik dan kanal
  distribusi sosial.

- Menghasilkan komisi dari tautan affiliate yang sah dan sesuai
  ketentuan program.

- Membangun kelayakan untuk monetisasi iklan tanpa mengorbankan
  pengalaman pengguna.

- Mengurangi pekerjaan berulang melalui AI dan otomasi yang terukur.

- Membangun fondasi yang kelak dapat diperluas menjadi tools
  berlangganan/SaaS jika ada permintaan pasar.

## 3.3 Prinsip produk

- Utamakan manfaat pembaca, bukan sekadar jumlah artikel atau tautan.

- AI membantu pekerjaan; manusia bertanggung jawab atas fakta,
  rekomendasi, dan publikasi.

- Setiap klaim produk harus memiliki sumber atau status verifikasi.

- Jangan mengarang harga, rating, pengalaman penggunaan, komisi, volume
  pencarian, atau hasil pengujian.

- Bangun sistem sederhana yang dapat dipelihara satu orang; hindari
  microservices pada tahap awal.

- Otomatisasi harus dapat diaudit, dibatasi biayanya, dan dapat
  dihentikan jika terjadi kesalahan.

# 4. Model Bisnis dan Monetisasi

## 4.1 Sumber pendapatan

| **Sumber**         | **Cara kerja**                                                                                                  | **Prioritas**          |
|--------------------|-----------------------------------------------------------------------------------------------------------------|------------------------|
| Shopee Affiliate   | Pengunjung membuka tautan affiliate dan melakukan transaksi sesuai atribusi serta aturan program.               | Utama pada fase awal   |
| Google AdSense     | Pendapatan iklan berdasarkan trafik dan interaksi iklan yang valid setelah persetujuan dan kepatuhan kebijakan. | Setelah fondasi konten |
| Direct advertising | Kerja sama promosi langsung dengan brand/penjual yang relevan.                                                  | Pengembangan           |
| Produk digital     | Panduan, template, atau database pilihan yang dibuat sendiri.                                                   | Pengembangan           |
| SaaS Creator Tools | Menjual akses tools riset/konten kepada publisher lain setelah kebutuhan tervalidasi.                           | Jangka panjang         |

## 4.2 Simulasi ilustratif dari rancangan awal

Contoh asumsi AdSense: 13.000 pageview per bulan dan Page RPM ilustratif
Rp10.000–Rp30.000 menghasilkan sekitar Rp130.000–Rp390.000 per bulan.
Contoh asumsi affiliate: 1.000 klik, konversi 2,5%, nilai transaksi
rata-rata Rp150.000, dan komisi 3% menghasilkan sekitar Rp112.500. Total
ilustratif sekitar Rp242.500–Rp502.500 per bulan sebelum biaya dan
pajak.

Angka tersebut hanya simulasi matematis, bukan benchmark pasar, proyeksi
tervalidasi, atau jaminan. RPM, komisi, conversion rate, atribusi,
kategori produk, dan ketersediaan program dapat berbeda. Model harus
diperbarui menggunakan data aktual.

## 4.3 Rumus pengukuran

> AdSense estimate = (Pageviews / 1.000) × Page RPM\nAffiliate
> commission estimate = Clicks × Conversion Rate × Average Order Value ×
> Commission Rate\nNet profit = Affiliate Income + AdSense Income +
> Other Income − Operating Costs

## 4.4 Strategi pertumbuhan

- Validasi: pastikan niche, konten, dan produk mendapat impresi, klik,
  serta respons pembaca.

- Pertumbuhan: tingkatkan cakupan topik, kualitas konten, trafik
  organik, dan rasio klik affiliate.

- Stabilitas: perbarui konten evergreen, periksa tautan dan informasi
  produk, serta diversifikasi pendapatan.

# 5. Produk dan Ruang Lingkup Fitur

## 5.1 Dua bagian utama

- Syahara Public: website publik untuk artikel, panduan, kategori,
  katalog produk, ulasan, dan rekomendasi.

- Syahara Studio: dashboard privat untuk riset, pengelolaan produk, CMS,
  AI tools, affiliate link, SEO, dan analitik.

## 5.2 Prioritas MVP

| **Prioritas**              | **Fitur**                                                                                                                                                                                                                                                     |
|----------------------------|---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| P0 — wajib MVP             | Homepage, kategori, artikel SEO, katalog/detail produk, affiliate link manager, CMS/media library, autentikasi admin, AI keyword assistant, AI product research berbantuan input manual, AI article writer, SEO metadata, sitemap, backup dan keamanan dasar. |
| P1 — setelah inti stabil   | Perbandingan produk, AI SEO auditor, social media content generator, integrasi Google Search Console dan GA4, click analytics, dashboard performa, pengingat pembaruan konten.                                                                                |
| P2 — pengembangan lanjutan | Product opportunity scoring, rekomendasi refresh konten, multi-affiliate, riset kompetitor lanjutan, penjadwalan workflow, multi-user workspace, fitur SaaS/subscription.                                                                                     |

## 5.3 Batasan MVP

- Tidak melakukan scraping Shopee secara agresif atau melanggar
  ketentuan platform.

- Tidak mengasumsikan adanya API publik untuk komisi, transaksi, atau
  katalog Shopee.

- Tidak menerbitkan artikel AI secara otomatis tanpa persetujuan
  manusia.

- Tidak membuat klaim pengalaman langsung, pengujian, rating, atau
  testimoni yang tidak benar.

- Tidak membangun multi-tenant SaaS sebelum platform internal terbukti
  berguna.

# 6. Persyaratan Fungsional

| **ID** | **Modul**           | **Persyaratan**                                                                                            |
|--------|---------------------|------------------------------------------------------------------------------------------------------------|
| FR-01  | Authentication      | Administrator dapat login/logout; akses dibatasi berdasarkan role.                                         |
| FR-02  | Roles               | Mendukung role owner, admin, dan editor; izin diperiksa di server.                                         |
| FR-03  | Categories          | Admin dapat membuat, mengubah, mengurutkan, dan mengarsipkan kategori.                                     |
| FR-04  | Products            | Admin dapat mengelola produk, brand, atribut, gambar, status, dan sumber.                                  |
| FR-05  | Product data        | Harga dan data produk menyimpan sumber serta waktu verifikasi.                                             |
| FR-06  | Affiliate links     | Admin dapat mengelola program, URL affiliate, status, dan tanggal pemeriksaan.                             |
| FR-07  | Redirect            | Tautan keluar dapat melalui endpoint redirect internal yang aman dan tercatat.                             |
| FR-08  | Articles            | Admin/editor dapat membuat draft, mengedit, meninjau, menjadwalkan, menerbitkan, dan mengarsipkan artikel. |
| FR-09  | Article versions    | Perubahan konten penting dapat ditelusuri melalui histori versi.                                           |
| FR-10  | SEO                 | Artikel/produk memiliki title, description, canonical, robots, Open Graph, dan schema sesuai kebutuhan.    |
| FR-11  | Sitemap             | Sitemap hanya menyertakan URL publik yang canonical dan layak diindeks.                                    |
| FR-12  | AI research         | AI membantu ide keyword, search intent, cluster, dan content brief; metrik harus berasal dari sumber data. |
| FR-13  | AI product research | AI merangkum data yang dimasukkan dan menandai informasi yang belum diverifikasi.                          |
| FR-14  | AI writing          | AI membuat draf dengan konteks, sumber, prompt version, dan status; tidak auto-publish.                    |
| FR-15  | AI usage            | Sistem mencatat provider, model, token, biaya jika tersedia, status, dan error.                            |
| FR-16  | Media               | Upload divalidasi berdasarkan MIME, ukuran, dan izin; alt text dapat dikelola.                             |
| FR-17  | Click analytics     | Klik affiliate dicatat secara minimal dan tidak dianggap sebagai konversi.                                 |
| FR-18  | Analytics           | Dashboard menyajikan metrik internal serta integrasi eksternal jika tersedia.                              |
| FR-19  | Settings            | Admin dapat mengelola pengaturan situs, navigasi, penempatan iklan, dan redirect.                          |
| FR-20  | Backup              | Database dan media memiliki prosedur backup serta uji pemulihan.                                           |

## 6.1 Persyaratan nonfungsional

- SEO: HTML utama dirender di server; URL bersih, metadata unik,
  canonical, sitemap, robots, schema, breadcrumb, dan internal linking.

- Performa: optimasi gambar, caching, query database, asset build, dan
  Core Web Vitals.

- Keamanan: HTTPS, CSRF, validasi input, authorization, rate limiting,
  secret management, dan pembatasan upload.

- Reliabilitas: kegagalan AI tidak boleh menghapus draft atau merusak
  proses CMS.

- Maintainability: modul dipisahkan secara logis, test otomatis,
  dokumentasi, dan dependency terkunci.

- Privasi: kumpulkan data pengunjung seperlunya dan sediakan kebijakan
  privasi serta pengungkapan tracking yang sesuai.

# 7. Strategi SEO dan Editorial

## 7.1 Technical SEO

- URL bersih dan konsisten; slug unik.

- XML sitemap otomatis dan robots.txt.

- Canonical URL dan pengelolaan redirect 301.

- Meta title, meta description, Open Graph, dan schema markup yang
  relevan.

- Breadcrumb dan internal linking.

- Gambar WebP/AVIF, dimensi gambar, lazy loading yang tepat, dan alt
  text.

- Mobile-first responsive dan pemantauan Core Web Vitals.

- Pagination, halaman 404, dan status indexability yang benar.

- Integrasi Google Search Console; GA4 untuk analitik bila digunakan.

## 7.2 On-page SEO checklist

- Focus keyword dan search intent jelas.

- Judul SEO relevan dan tidak clickbait.

- Meta description deskriptif.

- Satu H1 utama dengan hierarki heading logis.

- Gambar memiliki alt text informatif.

- Internal link kontekstual.

- Sumber dan fakta diverifikasi.

- Disclosure affiliate dekat dengan rekomendasi/link.

- Konten menjawab kebutuhan pengguna dan memberi nilai tambah.

## 7.3 Programmatic SEO

Programmatic SEO dapat dipertimbangkan untuk halaman yang memiliki
kombinasi kebutuhan dan data unik, misalnya panduan keyboard untuk kerja
atau aksesori laptop untuk mahasiswa. Jangan menghasilkan halaman massal
yang hanya mengganti nama produk atau keyword. Setiap halaman harus
memiliki tujuan, informasi unik, dan manfaat yang jelas.

## 7.4 Editorial launch plan

| **Jenis konten**       | **Target awal** |
|------------------------|-----------------|
| Artikel pilar          | 3               |
| Panduan pembelian      | 5               |
| Artikel perbandingan   | 4               |
| Artikel rekomendasi    | 5               |
| Ulasan produk          | 3               |
| Total target editorial | 20              |

Target 20 konten adalah rencana editorial awal, bukan syarat resmi
AdSense dan bukan jaminan ranking. Ulasan harus berdasarkan riset dan
bukti yang memadai; jangan mengaku telah menguji produk jika tidak
melakukannya.

## 7.5 Affiliate link dan disclosure

> \<a href="URL_AFFILIATE" rel="sponsored nofollow"\>Lihat produk\</a\>

Gunakan atribut rel sponsored untuk tautan komersial/affiliate sesuai
panduan mesin pencari. Tambahkan pengungkapan bahwa situs dapat
memperoleh komisi di dekat tautan atau rekomendasi. Pastikan bentuk
promosi, penggunaan merek, gambar, dan distribusi tautan mengikuti
ketentuan Shopee Affiliate yang berlaku.

# 8. AI Creator Studio

## 8.1 Modul AI

| **Fitur**            | **Input**                                           | **Output**                                                                          |
|----------------------|-----------------------------------------------------|-------------------------------------------------------------------------------------|
| AI Keyword Assistant | Topik, niche, data keyword jika tersedia            | Ide keyword, intent, cluster, peluang topik; metrik hanya dari sumber terverifikasi |
| AI Product Analyzer  | Nama, spesifikasi, URL/sumber, harga yang diketahui | Ringkasan, target kebutuhan, gap data, ide artikel                                  |
| AI Content Planner   | Cluster keyword dan sasaran editorial               | Kalender/topik dan content brief                                                    |
| AI Article Writer    | Brief, sumber, gaya, keyword                        | Draf artikel dengan bagian fakta yang perlu diperiksa                               |
| AI Comparison Writer | Data terverifikasi beberapa produk                  | Tabel perbandingan dan narasi berbasis data                                         |
| AI SEO Auditor       | Draft artikel dan metadata                          | Checklist dan saran perbaikan                                                       |
| AI Social Writer     | Artikel/produk dan kanal tujuan                     | Caption dan materi promosi                                                          |
| AI Content Refresh   | Artikel lama dan data performa                      | Saran pembaruan dan bagian yang usang                                               |

## 8.2 Prinsip kualitas dan keselamatan konten

- AI harus membedakan fakta terverifikasi, klaim penjual, inferensi, dan
  informasi yang belum tersedia.

- Simpan sumber, waktu pengambilan, prompt version, provider, dan model
  bila relevan.

- Jangan mengarang volume pencarian, keyword difficulty, rating, harga,
  stok, komisi, atau testimoni.

- Gunakan sumber yang boleh diakses dan digunakan; patuhi terms of
  service dan hak cipta.

- Setiap artikel melewati review manusia sebelum publish.

- Terapkan batas biaya, batas token, timeout, retry terbatas, dan
  pencatatan penggunaan.

## 8.3 Integrasi data

- Input manual dari administrator.

- API resmi/berizin jika tersedia dan sesuai ketentuan.

- Google Search Console untuk data performa situs.

- GA4 untuk data analitik jika dipasang.

- Laporan affiliate yang tersedia secara resmi.

- Hindari scraping agresif atau pengambilan data tanpa izin.

# 9. Arsitektur dan Technology Stack

| **Lapisan**    | **Teknologi baseline**     | **Catatan**                                              |
|----------------|----------------------------|----------------------------------------------------------|
| Backend        | Laravel 13                 | Versi stabil/kompatibilitas diverifikasi saat bootstrap. |
| Frontend       | Livewire 4 + Blade         | SSR dan interaksi dashboard.                             |
| CSS            | Tailwind CSS               | Design system konsisten.                                 |
| JavaScript     | Alpine.js                  | Interaksi ringan.                                        |
| Database       | PostgreSQL                 | Data utama relasional.                                   |
| Cache/Queue    | Redis + Laravel Queue      | Aktifkan sesuai kapasitas VPS.                           |
| Web server     | Nginx                      | Reverse proxy/web serving sesuai topologi Coolify.       |
| Container      | Docker                     | Build reproducible.                                      |
| Deployment     | Coolify                    | Environment dan deployment.                              |
| Source control | GitHub                     | Branch, PR, CI.                                          |
| AI             | Provider abstraction + API | Provider/model belum ditentukan.                         |
| Analytics      | GA4 + Search Console       | Integrasi bertahap.                                      |

## 9.1 Pola arsitektur

Gunakan Modular Monolith: satu aplikasi Laravel dengan modul domain yang
terpisah secara logis. Public Website dan Creator Studio berbagi
application core dan database, tetapi dipisahkan melalui route, layout,
middleware, policy, dan hak akses. Queue worker dan scheduler dapat
dijalankan sebagai proses/container terpisah jika kapasitas VPS memadai.

## 9.2 Domain routing

| **Path**                          | **Fungsi**     |
|-----------------------------------|----------------|
| https://syahara.my.id             | Website publik |
| https://syahara.my.id/admin       | Administrasi   |
| https://syahara.my.id/studio      | Creator Studio |
| https://syahara.my.id/sitemap.xml | Sitemap        |
| https://syahara.my.id/robots.txt  | Robots         |

Rute di atas adalah rancangan awal. Admin dan Studio dapat berada dalam
satu area autentikasi dan layout, atau dipisah secara logis. Subdomain
terpisah dapat dipertimbangkan kemudian.

# 10. Rancangan Database

Nama database yang diusulkan: syahara_kreator. Daftar berikut merupakan
rancangan entitas inti. Tipe kolom, constraint, index, dan migrasi rinci
akan ditetapkan saat implementasi.

## 10.1 User dan autentikasi

| **Tabel**        | **Kolom utama**                                     |
|------------------|-----------------------------------------------------|
| users            | id, name, email, password, role, status, timestamps |
| user_preferences | user_id, settings, timezone                         |
| activity_logs    | user_id, action, entity_type, entity_id, created_at |

## 10.2 Product management

| **Tabel**          | **Kolom utama**                                               |
|--------------------|---------------------------------------------------------------|
| categories         | id, parent_id, name, slug, description                        |
| brands             | id, name, slug, description                                   |
| products           | id, category_id, brand_id, name, slug, description, status    |
| product_attributes | id, product_id, attribute_name, attribute_value               |
| product_prices     | id, product_id, price, currency, source, checked_at           |
| product_images     | id, product_id, media_id, alt_text, position                  |
| product_sources    | id, product_id, source_url, source_type, checked_at           |
| affiliate_programs | id, name, status, terms_url                                   |
| affiliate_links    | id, product_id, program_id, affiliate_url, status, checked_at |

## 10.3 Content management

| **Tabel**          | **Kolom utama**                                                         |
|--------------------|-------------------------------------------------------------------------|
| articles           | id, category_id, author_id, title, slug, excerpt, body, status          |
| article_versions   | id, article_id, version, body, created_by                               |
| article_products   | id, article_id, product_id, position                                    |
| article_categories | article_id, category_id                                                 |
| tags               | id, name, slug                                                          |
| article_tags       | article_id, tag_id                                                      |
| media              | id, file_path, mime_type, alt_text, file_size                           |
| seo_metadata       | id, entity_type, entity_id, meta_title, meta_description, canonical_url |

## 10.4 SEO dan research

| **Tabel**             | **Kolom utama**                                        |
|-----------------------|--------------------------------------------------------|
| keywords              | id, keyword, search_intent, source, language           |
| keyword_metrics       | id, keyword_id, search_volume, difficulty, measured_at |
| keyword_clusters      | id, name, pillar_keyword                               |
| keyword_cluster_items | cluster_id, keyword_id                                 |
| research_projects     | id, name, niche, status                                |
| research_results      | id, project_id, result_type, data                      |
| content_briefs        | id, keyword_id, title, outline, status                 |

## 10.5 AI Studio

| **Tabel**      | **Kolom utama**                                              |
|----------------|--------------------------------------------------------------|
| ai_providers   | id, name, status                                             |
| ai_models      | id, provider_id, model_name, capabilities                    |
| ai_prompts     | id, name, version, template                                  |
| ai_generations | id, user_id, task_type, input, output, status                |
| ai_usage_logs  | id, provider_id, model_id, input_tokens, output_tokens, cost |
| ai_jobs        | id, generation_id, job_status, error_message                 |

## 10.6 Affiliate analytics dan site settings

| **Tabel**             | **Kolom utama**                                                  |
|-----------------------|------------------------------------------------------------------|
| affiliate_clicks      | id, affiliate_link_id, article_id, clicked_at, referrer          |
| click_daily_stats     | id, date, link_id, clicks                                        |
| affiliate_conversions | id, program_id, order_reference, commission, status, reported_at |
| site_settings         | key, value                                                       |
| navigation_menus      | id, name, location                                               |
| navigation_items      | id, menu_id, label, url, position                                |
| redirects             | id, old_path, new_path, status_code                              |
| ad_placements         | id, placement_key, status, configuration                         |

## 10.7 Standar database

- Gunakan UUID atau ULID secara konsisten sebagai primary key; pilih
  satu standar sebelum migrasi pertama.

- Foreign key dan unique constraint wajib untuk relasi penting.

- Gunakan decimal/numeric untuk nilai uang, bukan floating point.

- Simpan timestamp dalam UTC dan konversi saat ditampilkan.

- Tambahkan index untuk slug, status, foreign key, dan kolom filter yang
  sering dipakai.

- Gunakan soft delete hanya pada entitas yang memang perlu dipulihkan.

- Simpan API key di environment/secret store atau enkripsi kuat; jangan
  simpan sebagai plaintext.

- Konversi dan laporan affiliate harus merepresentasikan data aktual
  dari laporan resmi; klik bukan transaksi.

# 11. Struktur Repository GitHub

Repository utama yang diusulkan: syahara-kreator. Struktur berikut
merupakan organisasi kode yang direkomendasikan di dalam proyek Laravel.

> syahara-kreator/  
> ├── app/  
> │ ├── Actions/  
> │ ├── Console/  
> │ ├── Enums/  
> │ ├── Events/  
> │ ├── Exceptions/  
> │ ├── Http/  
> │ │ ├── Controllers/  
> │ │ ├── Middleware/  
> │ │ └── Requests/  
> │ ├── Livewire/  
> │ │ ├── Public/  
> │ │ └── Admin/  
> │ ├── Models/  
> │ ├── Modules/  
> │ │ ├── Affiliate/  
> │ │ ├── Analytics/  
> │ │ ├── AI/  
> │ │ ├── Content/  
> │ │ ├── Media/  
> │ │ ├── Products/  
> │ │ ├── Research/  
> │ │ └── SEO/  
> │ ├── Policies/  
> │ ├── Providers/  
> │ └── Services/  
> ├── bootstrap/  
> ├── config/  
> ├── database/  
> │ ├── factories/  
> │ ├── migrations/  
> │ └── seeders/  
> ├── public/  
> ├── resources/  
> │ ├── css/  
> │ ├── js/  
> │ └── views/  
> │ ├── layouts/  
> │ ├── public/  
> │ ├── admin/  
> │ └── components/  
> ├── routes/  
> │ ├── web.php  
> │ ├── admin.php  
> │ └── console.php  
> ├── storage/  
> ├── tests/  
> │ ├── Feature/  
> │ ├── Unit/  
> │ └── Architecture/  
> ├── docs/  
> │ ├── SRS.md  
> │ ├── ARCHITECTURE.md  
> │ ├── DATABASE.md  
> │ ├── API.md  
> │ ├── SEO.md  
> │ ├── DEPLOYMENT.md  
> │ └── ROADMAP.md  
> ├── docker/  
> │ ├── nginx/  
> │ └── php/  
> ├── .github/  
> │ └── workflows/  
> ├── .env.example  
> ├── .gitignore  
> ├── Dockerfile  
> ├── compose.yaml  
> ├── artisan  
> ├── composer.json  
> ├── package.json  
> └── README.md

## 11.1 Branching dan versioning

| **Branch** | **Fungsi**         |
|------------|--------------------|
| main       | Kode production    |
| develop    | Integrasi fitur    |
| feature/\* | Pengembangan fitur |
| fix/\*     | Perbaikan bug      |

> git checkout -b feature/product-management\ngit add .\ngit commit -m
> "feat: implement product management"\ngit push origin
> feature/product-management

Setiap fitur idealnya melalui automated tests, review, merge, staging,
lalu production. Gunakan tag rilis seperti v0.1.0, v0.2.0, dan v1.0.0.

# 12. Desain UI/UX

## 12.1 Identitas visual awal

| **Elemen**       | **Pilihan awal**                                                  |
|------------------|-------------------------------------------------------------------|
| Navy             | \#173B58                                                          |
| Green            | \#16A34A                                                          |
| Orange           | \#F97316                                                          |
| Slate background | \#F1F5F9                                                          |
| Public website   | Putih, navy, hijau, aksen oranye; mobile-first                    |
| Creator Studio   | Sidebar navy, area kerja slate muda, card putih, navigasi ringkas |

Palet warna dan tata letak masih berupa arah desain konseptual. Logo
final, font, spacing, komponen, dan aksesibilitas harus diselaraskan
dalam design system saat implementasi.

## 12.2 Public website

- Header: logo, navigasi Beranda, Rekomendasi, Panduan, Ulasan, menu
  mobile.

- Hero: proposisi nilai dan pencarian produk/panduan.

- Kategori: akses cepat ke topik utama.

- Rekomendasi produk: kartu produk dengan konteks dan disclosure yang
  jelas.

- Artikel terbaru dan artikel pilar.

- Footer: Tentang, Kontak, Kebijakan Privasi, Disclaimer, Ketentuan.

## 12.3 Creator Studio navigation

- Overview

- Research Center: Keyword Research, Product Research, Competitor
  Research, Content Planning

- Product Management

- Content Management

- AI Creator Studio

- Affiliate Manager

- SEO Manager

- Analytics

- Media Library

- Settings

## 12.4 Prinsip UX

- Mobile-first untuk website publik.

- Dashboard desktop-friendly tetapi tetap usable pada tablet/mobile.

- Form memiliki validasi dan pesan error yang jelas.

- Status draft/review/published terlihat konsisten.

- Aksi berisiko seperti publish, delete, atau mengubah link aktif
  memerlukan konfirmasi.

- Data ilustrasi tidak boleh tampil sebagai data produksi.

# 13. Deployment dan Infrastruktur

## 13.1 Baseline VPS untuk perencanaan

| **Komponen** | **Baseline rencana** |
|--------------|----------------------|
| CPU          | 2 vCPU               |
| RAM          | 4 GB                 |
| Disk         | 40 GB SSD            |
| OS           | Ubuntu LTS           |
| Runtime      | Docker               |
| Database     | PostgreSQL           |
| Cache/queue  | Redis                |

Angka di atas adalah baseline awal yang pernah direkomendasikan untuk
perencanaan, bukan paket Hostinger yang sudah dikonfirmasi. Spesifikasi
aktual harus diperiksa sebelum menentukan jumlah container, worker, dan
strategi backup.

## 13.2 Container/service konseptual

> services:  
> app:  
> build: .  
> restart: unless-stopped  
> nginx:  
> image: nginx:stable  
> restart: unless-stopped  
> postgres:  
> image: postgres  
> restart: unless-stopped  
> redis:  
> image: redis  
> restart: unless-stopped  
> worker:  
> build: .  
> command: php artisan queue:work  
> restart: unless-stopped  
> scheduler:  
> build: .  
> command: php artisan schedule:work  
> restart: unless-stopped

Contoh di atas bukan Compose production siap pakai. Sebelum produksi,
image harus dikunci versinya, volume persisten disiapkan, health check
ditambahkan, secret dikelola dengan aman, database tidak diekspos ke
internet, jaringan internal dibatasi, dan backup diuji. Topologi Nginx
juga harus disesuaikan dengan reverse proxy Coolify agar tidak terjadi
konflik port atau TLS.

## 13.3 Keamanan dan operasional

- DNS dan HTTPS/SSL aktif.

- Firewall membatasi port; database hanya dapat diakses dari jaringan
  internal.

- SSH key authentication dan akun non-root untuk administrasi.

- Container berjalan dengan user non-root bila memungkinkan.

- Rate limiting pada login dan endpoint sensitif.

- CSRF protection, validasi request, authorization policy, dan secure
  headers.

- Validasi MIME, ukuran, dan nama file upload.

- API key melalui environment/secrets, bukan repository.

- Log rotation dan monitoring CPU, RAM, disk, serta error.

- Backup database harian dan backup media berkala; simpan salinan
  off-site.

- Lakukan uji restore secara berkala.

## 13.4 Kapasitas

Pada VPS kecil, mulai dengan satu aplikasi, satu database, satu Redis,
satu worker dengan concurrency rendah, dan scheduler. Ukur penggunaan
RAM/CPU sebelum menambah worker atau layanan. Jangan menganggap semua
service harus memiliki container terpisah jika kapasitas terbatas.

# 14. Pengujian dan Kriteria Penerimaan

| **Modul**      | **Kriteria selesai**                                               |
|----------------|--------------------------------------------------------------------|
| Authentication | Login aman, logout, role dan policy bekerja.                       |
| Products       | CRUD, kategori, gambar, atribut, status, sumber data.              |
| Affiliate      | Link tersimpan, redirect aman, status aktif/nonaktif, click event. |
| Articles       | Draft, review, publish, archive, histori versi.                    |
| SEO            | Metadata, canonical, sitemap, schema, robots, internal links.      |
| AI             | Generate, error handling, timeout, usage logging, draft aman.      |
| Media          | Upload tervalidasi, alt text, ukuran, akses.                       |
| Analytics      | Klik dan laporan terpisah dari konversi aktual.                    |
| Deployment     | HTTPS, health check, backup, restore.                              |
| Security       | Authorization, validasi input, rate limit, secret protection.      |

## 14.1 Skenario uji wajib

- Artikel draft tidak dapat diakses publik.

- Pengguna tanpa izin tidak dapat membuka Creator Studio atau endpoint
  admin.

- Affiliate link nonaktif tidak digunakan untuk promosi.

- Redirect hanya mengarah ke URL yang diizinkan dan mencegah open
  redirect.

- Kegagalan AI tidak menghapus draft artikel.

- Sitemap tidak memuat draft, URL noindex, atau canonical yang salah.

- Klik administrator/internal dapat dikecualikan dari statistik publik.

- Website tetap dapat menampilkan konten saat provider AI tidak
  tersedia.

- Backup dapat dipulihkan ke environment uji.

# 15. Roadmap Implementasi

| **Sprint**                     | **Perkiraan** | **Deliverables**                                                                                        |
|--------------------------------|---------------|---------------------------------------------------------------------------------------------------------|
| Sprint 0 — Foundation          | Minggu 1      | Repository, dokumentasi, Laravel, Docker/Coolify, database, authentication, CI dasar.                   |
| Sprint 1 — Public Website      | Minggu 2–3    | Homepage, navigasi, kategori, listing/detail produk, responsive UI.                                     |
| Sprint 2 — CMS & SEO           | Minggu 4–5    | Editor artikel, media library, metadata, sitemap, schema, internal linking.                             |
| Sprint 3 — Affiliate           | Minggu 6      | Program affiliate, link manager, redirect, click tracking, relasi produk-artikel.                       |
| Sprint 4 — AI Studio           | Minggu 7–9    | Provider integration, keyword assistant, product analyzer, content brief, article generator, SEO audit. |
| Sprint 5 — Analytics & Quality | Minggu 10–11  | GA4/Search Console, dashboard, automated tests, security, performance.                                  |
| Sprint 6 — Release             | Minggu 12     | Konten awal, domain/SSL, backup verification, monitoring, launch checklist.                             |

Roadmap 12 minggu adalah target perencanaan awal. Dengan alokasi
pengerjaan sekitar 1–2 jam per hari, durasi realistis dapat lebih
panjang. Prioritas adalah kualitas dan fitur yang selesai, bukan
mengejar tanggal.

## 15.1 Urutan coding

1.  Buat repository syahara-kreator dan dokumentasi awal.

2.  Audit spesifikasi VPS, OS, disk, RAM, CPU, dan status Coolify.

3.  Siapkan DNS domain dan rencana deployment.

4.  Bootstrap Laravel dan kunci dependency.

5.  Siapkan Docker, environment, PostgreSQL, Redis bila diperlukan.

6.  Bangun authentication, roles, dan admin layout.

7.  Bangun kategori dan Product Management.

8.  Bangun Public Website dan CMS artikel.

9.  Bangun SEO foundation.

10. Bangun Affiliate Manager dan redirect tracking.

11. Integrasikan AI provider abstraction dan AI tools.

12. Integrasikan analytics, pengujian, backup, dan monitoring.

13. Staging, UAT, hardening, lalu production release.

# 16. KPI dan Evaluasi Bisnis

| **KPI**              | **Definisi / tujuan**                                                  |
|----------------------|------------------------------------------------------------------------|
| Organic clicks       | Klik dari hasil pencarian organik.                                     |
| Organic impressions  | Seberapa sering halaman tampil di pencarian.                           |
| Average CTR          | Persentase impresi yang menghasilkan klik.                             |
| Average position     | Posisi rata-rata pencarian; interpretasikan dengan hati-hati.          |
| Pageviews            | Jumlah halaman dilihat.                                                |
| Affiliate clicks     | Klik pada tautan affiliate.                                            |
| Conversion rate      | Konversi pembelian dibanding klik, hanya jika data transaksi tersedia. |
| Affiliate commission | Komisi aktual yang dilaporkan platform.                                |
| AdSense RPM          | Pendapatan iklan per 1.000 pageview sesuai definisi laporan AdSense.   |
| AI cost              | Biaya API AI.                                                          |
| Content ROI          | Efisiensi biaya/waktu konten dibanding hasil yang dihasilkan.          |
| Net profit           | Total pendapatan dikurangi biaya operasional.                          |

Evaluasi dilakukan berkala. Jangan mengoptimalkan hanya berdasarkan
jumlah artikel atau pageview; perhatikan kualitas trafik, klik
affiliate, pendapatan aktual, biaya, dan kepuasan pembaca.

# 17. Risiko, Kepatuhan, dan Mitigasi

| **Risiko**                        | **Mitigasi**                                                                                   |
|-----------------------------------|------------------------------------------------------------------------------------------------|
| Trafik organik lambat             | Fokus pada search intent, long-tail, topical coverage, dan kualitas konten.                    |
| Informasi AI keliru               | Verifikasi sumber, label data belum pasti, human review.                                       |
| Perubahan komisi/aturan affiliate | Periksa syarat program secara berkala dan hindari ketergantungan pada satu program.            |
| Link atau produk tidak aktif      | Simpan status, sumber, checked_at, dan lakukan pemeriksaan terjadwal.                          |
| Penolakan AdSense                 | Patuhi kebijakan, perbaiki kualitas konten dan pengalaman pengguna; persetujuan tidak dijamin. |
| Biaya AI membengkak               | Budget cap, token logging, model sesuai tugas, dan persetujuan untuk proses mahal.             |
| Kebocoran data/API key            | Secret management, akses minimum, rotasi key, dan audit log.                                   |
| Kehilangan data                   | Backup off-site dan uji restore.                                                               |
| Konten tipis/berskala tanpa nilai | Editorial review dan larangan publikasi massal otomatis.                                       |
| Hak cipta/merek                   | Gunakan aset berizin, atribusi bila diwajibkan, dan patuhi kebijakan platform.                 |

## 17.1 Dokumen dan kebijakan publik

- Privacy Policy.

- Affiliate Disclosure / Disclaimer.

- Terms of Use.

- Contact page.

- About page.

- Cookie/tracking disclosure bila relevan.

- Prosedur penghapusan atau penanganan data sesuai ketentuan yang
  berlaku.

Persyaratan hukum, pajak, perlindungan data, kebijakan Google, dan
ketentuan Shopee harus diperiksa berdasarkan aturan yang berlaku saat
peluncuran. Dokumen ini bukan nasihat hukum dan tidak menggantikan
pemeriksaan ketentuan resmi.

# 18. Definition of Done — Production Release

- Domain syahara.my.id terhubung ke VPS.

- HTTPS dan SSL aktif.

- Public website responsif pada mobile dan desktop.

- Dashboard administrator dapat digunakan.

- Kategori dan katalog produk berfungsi.

- Affiliate redirect dan click tracking berfungsi.

- CMS artikel dan alur review/publish berfungsi.

- SEO metadata, canonical, robots, sitemap, dan schema diuji.

- AI keyword assistant dan article generator berjalan dengan usage
  logging.

- Artikel hanya diterbitkan setelah persetujuan manusia.

- Google Search Console terhubung.

- Backup dan pemulihan telah diuji.

- Security review dan automated tests lulus.

- Privacy Policy, Disclaimer, Contact, About, dan Terms tersedia.

Semua butir perlu diuji pada environment staging/production. Checklist
ini adalah kriteria internal proyek, bukan persyaratan resmi dari Google
atau Shopee.

# 19. Hal yang Masih Harus Dikonfirmasi

| **Pertanyaan**                                                        | **Mengapa diperlukan**                                               |
|-----------------------------------------------------------------------|----------------------------------------------------------------------|
| Paket VPS Hostinger: CPU, RAM, SSD, OS?                               | Menentukan kapasitas container, worker, database, dan biaya.         |
| Apakah Coolify sudah terpasang pada VPS tersebut?                     | Menentukan strategi deployment dan reverse proxy.                    |
| Apakah repository GitHub syahara-kreator sudah dibuat?                | Menentukan langkah bootstrap dan akses source control.               |
| Apakah DNS syahara.my.id sudah dikelola di Cloudflare atau Hostinger? | Menentukan konfigurasi DNS, proxy, dan SSL.                          |
| Provider AI dan batas anggaran bulanan?                               | Menentukan integrasi, model, rate limit, dan biaya.                  |
| Niche/kategori awal website?                                          | Menentukan struktur kategori, riset keyword, dan kalender editorial. |
| Status pendaftaran Shopee Affiliate dan media yang disetujui?         | Memastikan promosi dan tautan sesuai persyaratan akun.               |
| Status akun AdSense?                                                  | Menentukan tahapan persiapan dan pengajuan.                          |

Jangan memasukkan kredensial, password, private key, atau API key ke
percakapan atau repository. Informasi konfigurasi sensitif harus
dikelola melalui secret/environment yang aman.

# 20. Langkah Kerja Berikutnya

14. Konfirmasi spesifikasi VPS Hostinger dan status Coolify.

15. Konfirmasi repository GitHub baru atau repository yang akan
    digunakan.

16. Audit domain/DNS syahara.my.id.

17. Tentukan niche dan 2–3 kategori awal agar MVP tidak terlalu luas.

18. Buat repository dan masukkan dokumen proyek ke folder docs/.

19. Bootstrap Laravel, database, Docker, dan CI.

20. Mulai Sprint 0 dan lakukan verifikasi setiap langkah sebelum lanjut.

Cara kerja yang disepakati: setiap tahap menghasilkan kode yang dapat
dijalankan dan diuji; perubahan dilakukan bertahap; tidak menjalankan
container baru atau mengubah infrastruktur produksi tanpa memahami
dampaknya dan memperoleh persetujuan yang diperlukan.

# Lampiran A — Istilah

| **Istilah**      | **Arti**                                                                      |
|------------------|-------------------------------------------------------------------------------|
| Affiliate        | Model promosi berbasis komisi dari transaksi yang memenuhi ketentuan program. |
| AdSense          | Program monetisasi iklan Google untuk publisher yang memenuhi syarat.         |
| SEO              | Optimasi agar konten mudah ditemukan melalui mesin pencari.                   |
| SERP             | Halaman hasil pencarian.                                                      |
| RPM              | Pendapatan per seribu unit metrik yang ditentukan platform.                   |
| CTR              | Rasio klik dibanding impresi.                                                 |
| SSR              | Server-side rendering; HTML utama dihasilkan server.                          |
| Modular Monolith | Satu aplikasi dengan modul domain yang dipisahkan secara logis.               |
| Queue            | Antrean pekerjaan latar belakang.                                             |
| ULID/UUID        | Format identifier unik untuk record.                                          |
| Canonical        | URL pilihan untuk menghindari duplikasi URL.                                  |
| Schema markup    | Data terstruktur untuk membantu mesin pencari memahami halaman.               |

# Lampiran B — Catatan Akurasi Dokumen

- Rancangan teknologi adalah rekomendasi teknis dari diskusi, bukan
  bukti bahwa software sudah dibuat atau server sudah dikonfigurasi.

- Domain syahara.my.id dan Hostinger VPS merupakan keputusan yang
  dikonfirmasi pengguna.

- Angka pendapatan merupakan simulasi asumsi.

- Target konten dan roadmap adalah target internal.

- Fitur, integrasi, dan database adalah spesifikasi usulan yang perlu
  divalidasi saat implementasi.

- Ketentuan Shopee Affiliate, Google AdSense, Google Search, Laravel,
  Livewire, dan regulasi Indonesia harus diperiksa ulang dari
  dokumentasi resmi terbaru sebelum rilis.
