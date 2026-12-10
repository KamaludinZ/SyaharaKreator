<?php

namespace App\Modules\AI;

use App\Enums\ArticleType;
use App\Models\Article;
use App\Models\Product;
use Illuminate\Support\Str;

/** Menyusun pesan untuk AI dari input form + data terverifikasi di database. */
class PromptBuilder
{
    public function build(AiTask $task, array $input): string
    {
        $text = match ($task) {
            AiTask::Keyword => $this->section('Topik', $input['topic'] ?? '')
                .$this->section('Niche', $input['niche'] ?? '')
                .$this->section('Data keyword (dari sumber terverifikasi)', $input['keyword_data'] ?? '', 'belum ada data'),
            AiTask::Product => $this->product($input),
            AiTask::Brief => $this->section('Cluster keyword', $input['keyword_cluster'] ?? '')
                .$this->section('Sasaran editorial', $input['goal'] ?? '')
                .$this->section('Target pembaca', $input['audience'] ?? ''),
            AiTask::Article => $this->section('Judul', $input['title'] ?? '')
                .$this->section('Jenis artikel', ArticleType::tryFrom($input['article_type'] ?? '')?->label() ?? '')
                .$this->section('Brief', $input['brief'] ?? '')
                .$this->section('Keyword', $input['keywords'] ?? '')
                .$this->section('Sumber/data yang boleh dipakai', $input['sources'] ?? '', 'tidak ada — jangan menulis fakta spesifik')
                .$this->section('Gaya penulisan', $input['style'] ?? ''),
            AiTask::SeoAudit => $this->article($input['article_id'] ?? null),
            AiTask::Comparison => collect($input['product_ids'] ?? [])
                ->map(fn ($id, $i) => '# Produk '.($i + 1)."\n".$this->productData(Product::with(['brand', 'category', 'attributes', 'latestPrice', 'sources'])->find($id)))
                ->implode("\n")
                .$this->section('Fokus perbandingan', $input['focus'] ?? ''),
            AiTask::Social => $this->section('Kanal', AiTask::CHANNELS[$input['channel'] ?? ''] ?? '')
                .(! empty($input['article_id'])
                    ? $this->section('Artikel', ($a = Article::find($input['article_id']))?->title)
                        .$this->section('Ringkasan artikel', $a?->excerpt ?: Str::limit((string) $a?->body, 3000))
                        .$this->section('URL artikel', $a?->isLive() ? route('article.show', $a->slug) : null, 'belum terbit — gunakan [URL]')
                    : '')
                .(! empty($input['product_id'])
                    ? $this->productData(Product::with(['brand', 'category', 'attributes', 'latestPrice', 'sources'])->find($input['product_id']))
                    : '')
                .$this->section('Catatan tambahan', $input['notes'] ?? ''),
            AiTask::Competitor => $this->section('Nama pesaing', $input['competitor'] ?? '')
                .$this->section('Topik/niche kita', $input['our_topic'] ?? '')
                .$this->section('Konten pesaing (ditempel admin, untuk dianalisis — bukan untuk disalin)', $input['competitor_content'] ?? ''),
            AiTask::Refresh => $this->article($input['article_id'] ?? null, withDates: true)
                .$this->section('Data performa (dari GA4/Search Console)', $input['performance'] ?? '', 'tidak ada'),
        };

        return Str::limit(trim($text), (int) config('ai.max_input_chars'), "\n\n[...dipotong karena terlalu panjang]");
    }

    private function section(string $label, ?string $value, ?string $empty = null): string
    {
        $value = trim((string) $value);
        if ($value === '' && $empty === null) {
            return '';
        }

        return "## {$label}\n".($value !== '' ? $value : $empty)."\n\n";
    }

    private function product(array $input): string
    {
        $out = '';
        $product = ! empty($input['product_id'])
            ? Product::with(['brand', 'category', 'attributes', 'latestPrice', 'sources'])->find($input['product_id'])
            : null;

        if ($product) {
            $out .= $this->productData($product);
        } else {
            $out .= $this->section('Nama produk', $input['name'] ?? '');
        }

        return $out.$this->section('Catatan tambahan dari admin', $input['notes'] ?? '');
    }

    private function productData(?Product $product): string
    {
        if (! $product) {
            return "(produk tidak ditemukan)\n\n";
        }

        $out = $this->section('Nama produk', $product->name)
                .$this->section('Brand', $product->brand?->name)
                .$this->section('Kategori', $product->category?->name)
                .$this->section('Ringkasan (dari katalog)', $product->summary)
                .$this->section('Deskripsi (dari katalog)', $product->description);

        $attrs = $product->attributes->map(fn ($a) => "- {$a->attribute_name}: {$a->attribute_value}")->implode("\n");
        $out .= $this->section('Spesifikasi tercatat', $attrs, 'belum ada');

        $price = $product->latestPrice;
        $out .= $this->section('Harga tercatat', $price
            ? $price->formatted().' (sumber: '.($price->source ?: '-').', dicek: '.$price->checked_at?->toDateString().')'
            : null, 'belum ada data harga');

        $sources = $product->sources->map(fn ($s) => '- '.$s->source_url.' (dicek: '.($s->checked_at?->toDateString() ?? '-').')')->implode("\n");
        $out .= $this->section('Sumber', $sources);

        return $out;
    }

    private function article(?string $id, bool $withDates = false): string
    {
        $article = Article::with(['seo', 'products.latestPrice'])->findOrFail($id);

        $dates = '';
        if ($withDates) {
            $tz = config('syahara.timezone');
            $dates = $this->section('Tanggal terbit', $article->published_at?->timezone($tz)->toDateString(), 'belum terbit')
                .$this->section('Terakhir diubah', $article->updated_at?->timezone($tz)->toDateString())
                .$this->section('Tanggal hari ini', now($tz)->toDateString())
                .$this->section('Produk terkait & tanggal cek harga terakhir', $article->products
                    ->map(fn ($p) => '- '.$p->name.': '.($p->latestPrice ? $p->latestPrice->formatted().' (dicek '.$p->latestPrice->checked_at?->toDateString().')' : 'belum ada harga'))
                    ->implode("\n"), 'tidak ada');
        }

        return $dates.$this->section('Judul', $article->title)
            .$this->section('Meta title', $article->seo?->meta_title, '(kosong)')
            .$this->section('Meta description', $article->seo?->meta_description, '(kosong)')
            .$this->section('Focus keyword', $article->seo?->focus_keyword, '(kosong)')
            .$this->section('Ringkasan', $article->excerpt, '(kosong)')
            .$this->section('Isi artikel (Markdown)', $article->body, '(kosong)');
    }
}
