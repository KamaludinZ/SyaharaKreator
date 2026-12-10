<?php

namespace App\Modules\Catalog;

use App\Enums\ActiveStatus;
use App\Enums\ArticleStatus;
use App\Enums\PublishStatus;
use App\Models\AffiliateLink;
use App\Models\Product;
use App\Modules\Analytics\ClickReport;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Skor peluang produk (0–100) yang transparan, hanya dari data internal yang nyata:
 * - Minat (maks 40): klik affiliate 30 hari, dibandingkan produk lain.
 * - Celah konten (maks 20): produk yang diminati tapi belum/sedikit dibahas artikel.
 * - Kesiapan (maks 40): link aktif, harga baru dicek, spesifikasi, gambar, sumber, ringkasan.
 * Tidak memakai data pasar dari luar dan tidak menebak penjualan.
 */
class OpportunityScorer
{
    public const PRICE_FRESH_DAYS = 30;

    /** @return Collection<int, array<string, mixed>> diurutkan dari skor tertinggi */
    public function score(?string $categoryId = null): Collection
    {
        $products = Product::where('status', PublishStatus::Published)
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->toBase()->get(['id', 'name', 'slug', 'summary', 'image_url', 'category_id']);
        if ($products->isEmpty()) {
            return collect();
        }

        $ids = $products->pluck('id');

        // Klik 30 hari per produk (gabungan semua link produk).
        $report = new ClickReport(30);
        $linkToProduct = AffiliateLink::whereIn('product_id', $ids)->toBase()->pluck('product_id', 'id');
        $clicks = [];
        foreach ($report->perLink as $linkId => $n) {
            if ($pid = $linkToProduct[$linkId] ?? null) {
                $clicks[$pid] = ($clicks[$pid] ?? 0) + $n;
            }
        }
        $maxClicks = max([1, ...array_values($clicks)]);

        $articles = DB::table('article_products')
            ->join('articles', 'articles.id', '=', 'article_products.article_id')
            ->where('articles.status', ArticleStatus::Published->value)
            ->whereIn('article_products.product_id', $ids)
            ->groupBy('article_products.product_id')
            ->selectRaw('article_products.product_id as pid, count(*) as total')
            ->pluck('total', 'pid');

        $activeLinks = AffiliateLink::whereIn('product_id', $ids)->where('status', ActiveStatus::Active)
            ->whereHas('program', fn ($q) => $q->where('status', ActiveStatus::Active))
            ->distinct()->pluck('product_id')->flip();
        $freshPrice = DB::table('product_prices')->whereIn('product_id', $ids)
            ->where('checked_at', '>=', now()->subDays(self::PRICE_FRESH_DAYS))
            ->distinct()->pluck('product_id')->flip();
        $attrCount = DB::table('product_attributes')->whereIn('product_id', $ids)->groupBy('product_id')
            ->selectRaw('product_id as pid, count(*) as total')->pluck('total', 'pid');
        $hasSource = DB::table('product_sources')->whereIn('product_id', $ids)->distinct()->pluck('product_id')->flip();

        return $products->map(function ($p) use ($clicks, $maxClicks, $articles, $activeLinks, $freshPrice, $attrCount, $hasSource) {
            $c = $clicks[$p->id] ?? 0;
            $a = (int) ($articles[$p->id] ?? 0);

            $demand = $c > 0 ? round(40 * log(1 + $c) / log(1 + $maxClicks)) : 0;
            // Celah konten hanya berarti bila ada minat.
            $gap = $c > 0 ? ($a === 0 ? 20 : ($a === 1 ? 10 : 0)) : 0;

            $checks = [
                'link' => [isset($activeLinks[$p->id]), 10, 'Tambah/aktifkan link affiliate'],
                'price' => [isset($freshPrice[$p->id]), 10, 'Cek ulang harga'],
                'specs' => [($attrCount[$p->id] ?? 0) >= 3, 5, 'Lengkapi spesifikasi (min. 3)'],
                'image' => [! empty($p->image_url), 5, 'Tambah gambar'],
                'source' => [isset($hasSource[$p->id]), 5, 'Tambah sumber data'],
                'summary' => [! empty($p->summary), 5, 'Isi ringkasan'],
            ];
            $readiness = collect($checks)->sum(fn ($ch) => $ch[0] ? $ch[1] : 0);

            $actions = collect($checks)->reject(fn ($ch) => $ch[0])->map(fn ($ch) => $ch[2])->values()->all();
            if ($gap > 0) {
                array_unshift($actions, $a === 0 ? 'Tulis artikel untuk produk ini' : 'Tambah artikel pendukung (perbandingan/ulasan)');
            }

            return [
                'id' => $p->id, 'name' => $p->name, 'slug' => $p->slug,
                'clicks' => $c, 'articles' => $a,
                'demand' => (int) $demand, 'gap' => $gap, 'readiness' => $readiness,
                'score' => (int) $demand + $gap + $readiness,
                'actions' => $actions,
            ];
        })->sortByDesc('score')->values();
    }
}
