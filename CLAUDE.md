# SYAHARA KREATOR — catatan untuk asisten AI

- Laravel 13 + Livewire 4 (komponen class-based di `app/Livewire`, view di `resources/views/livewire`), Tailwind 4, PostgreSQL.
- Rencana produk: `docs/PERENCANAAN.md`. Status: `docs/ROADMAP.md`. Pemilik proyek pemula: tulis dokumentasi dalam Bahasa Indonesia sederhana.
- Semua tabel domain memakai ULID (`HasUlids`). Uang: `decimal`. Waktu: UTC.
- Teks antarmuka berbahasa Indonesia.
- Jangan pernah membuat fitur yang menerbitkan konten AI otomatis, atau menampilkan harga tanpa sumber + tanggal cek.
- Hak akses dicek di server (Gate `manage-catalog`, middleware `active`).
- Sebelum commit: `vendor/bin/pint` dan `php artisan test`.
