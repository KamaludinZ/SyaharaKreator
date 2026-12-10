<?php

namespace App\Modules\AI;

use App\Enums\ArticleType;
use Illuminate\Validation\Rule;

/**
 * Jenis pekerjaan AI. Setiap jenis punya instruksi sistem (prompt) sendiri.
 * Teks prompt disimpan di tabel ai_prompts; versinya naik otomatis bila diubah.
 */
enum AiTask: string
{
    case Keyword = 'keyword';
    case Product = 'product';
    case Brief = 'brief';
    case Article = 'article';
    case SeoAudit = 'seo_audit';

    public function label(): string
    {
        return match ($this) {
            self::Keyword => 'Keyword Assistant',
            self::Product => 'Product Analyzer',
            self::Brief => 'Content Brief',
            self::Article => 'Article Writer (draf)',
            self::SeoAudit => 'SEO Audit',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Keyword => 'Ide keyword, intent, dan cluster topik. AI tidak boleh mengarang volume atau difficulty.',
            self::Product => 'Ringkasan produk, kebutuhan yang cocok, data yang masih kurang, dan ide artikel.',
            self::Brief => 'Content brief dari cluster keyword: struktur, poin wajib, dan data yang perlu dicari.',
            self::Article => 'Menulis DRAF artikel. Hasil masuk ke daftar Artikel sebagai draf dan wajib direview manusia.',
            self::SeoAudit => 'Checklist dan saran perbaikan SEO untuk artikel yang sudah ada (artikel tidak diubah).',
        };
    }

    /** Aturan validasi input form (nama field => aturan). */
    public function rules(): array
    {
        return match ($this) {
            self::Keyword => [
                'topic' => ['required', 'string', 'max:200'],
                'niche' => ['nullable', 'string', 'max:200'],
                'keyword_data' => ['nullable', 'string', 'max:10000'],
            ],
            self::Product => [
                'product_id' => ['nullable', 'exists:products,id'],
                'name' => ['required_without:product_id', 'nullable', 'string', 'max:200'],
                'notes' => ['nullable', 'string', 'max:10000'],
            ],
            self::Brief => [
                'keyword_cluster' => ['required', 'string', 'max:5000'],
                'goal' => ['nullable', 'string', 'max:500'],
                'audience' => ['nullable', 'string', 'max:300'],
            ],
            self::Article => [
                'title' => ['required', 'string', 'max:200'],
                'article_type' => ['required', Rule::enum(ArticleType::class)],
                'brief' => ['required', 'string', 'max:20000'],
                'keywords' => ['nullable', 'string', 'max:300'],
                'sources' => ['nullable', 'string', 'max:10000'],
                'style' => ['nullable', 'string', 'max:300'],
            ],
            self::SeoAudit => [
                'article_id' => ['required', 'exists:articles,id'],
            ],
        };
    }

    /** Batas token keluaran per jenis (artikel butuh paling banyak). */
    public function maxOutputTokens(): int
    {
        $cap = (int) config('ai.max_output_tokens');

        return min($cap, match ($this) {
            // Termasuk token "berpikir" model, jadi diberi ruang lebih.
            self::Article => 16000,
            default => 8000,
        });
    }

    public function systemPrompt(): string
    {
        $rules = <<<'TXT'
Anda adalah asisten editorial untuk SYAHARA KREATOR, situs rekomendasi produk dan panduan belanja berbahasa Indonesia.
Aturan wajib:
- Tulis dalam Bahasa Indonesia yang jelas dan natural. Format jawaban: Markdown.
- Bedakan dengan tegas: (1) fakta dari data yang diberikan, (2) klaim penjual, (3) inferensi/pendapat Anda, (4) informasi yang belum tersedia.
- JANGAN mengarang angka atau fakta: volume pencarian, keyword difficulty, CPC, harga, stok, rating, jumlah terjual, komisi, testimoni, atau hasil uji. Jika data tidak diberikan, tulis "[PERLU DATA: ...]".
- Tandai setiap klaim yang harus dicek manusia dengan "[CEK FAKTA]".
- Jangan menyalin teks dari situs lain. Jangan menyebut produk sebagai "terbaik" tanpa dasar data.
- Anda hanya membuat bahan kerja/draf. Manusia yang memutuskan apa yang diterbitkan.
TXT;

        $task = match ($this) {
            self::Keyword => 'Tugas: susun ide keyword untuk topik yang diberikan. Untuk tiap ide beri: keyword, search intent (informational/commercial/transactional/navigational), cluster/kelompok, dan ide judul. Metrik (volume, difficulty) hanya boleh dikutip dari "Data keyword" yang diberikan; jika tidak ada, tulis "belum ada data". Akhiri dengan 3 peluang topik prioritas beserta alasannya.',
            self::Product => 'Tugas: analisis produk dari data yang diberikan. Bagian: Ringkasan, Cocok untuk siapa/kebutuhan apa, Kelebihan & kekurangan (sebutkan dasarnya), Data yang masih kurang (gap data), Pertanyaan yang perlu dicek, dan 3-5 ide artikel.',
            self::Brief => 'Tugas: buat content brief. Bagian: Judul usulan (3 opsi), Search intent, Target pembaca, Outline H2/H3, Poin wajib di tiap bagian, Data/sumber yang harus dikumpulkan sebelum menulis, Internal link yang disarankan (jenis halaman), FAQ, dan Meta title (maks 60 karakter) + meta description (maks 155 karakter).',
            self::Article => 'Tugas: tulis DRAF artikel lengkap berdasarkan brief. Mulai langsung dari paragraf pembuka (tanpa judul H1, judul sudah ada). Gunakan H2/H3. Jangan menulis harga atau spesifikasi yang tidak ada di brief/sumber. Akhiri dengan bagian "## Catatan untuk editor" berisi daftar fakta yang harus dicek dan data yang masih kurang.',
            self::SeoAudit => 'Tugas: audit SEO on-page untuk artikel yang diberikan. Beri checklist (✅/⚠️/❌) untuk: judul, meta title, meta description, focus keyword, struktur heading, keterbacaan, internal link, kelengkapan jawaban atas intent, E-E-A-T, dan disclosure affiliate bila ada link produk. Lalu beri daftar saran perbaikan berurutan dari yang paling berdampak. Jangan menulis ulang seluruh artikel.',
        };

        return $rules."\n\n".$task;
    }
}
