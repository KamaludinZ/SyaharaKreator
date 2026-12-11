<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Product;
use App\Modules\Seo\OgImage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Gambar pratinjau saat tautan dibagikan (Open Graph). */
class OgImageController extends Controller
{
    private const HEADERS = ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=86400'];

    public function site(OgImage $og): BinaryFileResponse
    {
        return $this->send($og, 'situs', 'Temukan produk yang tepat sebelum Anda membeli.', 'Panduan belanja yang jujur',
            'Rekomendasi · Perbandingan · Tips & Trik');
    }

    public function article(string $slug, OgImage $og): BinaryFileResponse
    {
        $article = Article::live()->where('slug', $slug)->firstOrFail();

        return $this->send($og, 'artikel-'.$article->id, $article->title, $article->type->label(),
            $article->readingMinutes().' menit baca');
    }

    public function product(string $slug, OgImage $og): BinaryFileResponse
    {
        $product = Product::published()->with(['latestPrice', 'category'])->where('slug', $slug)->firstOrFail();
        $price = $product->latestPrice;
        // Harga hanya ditampilkan bersama sumber dan tanggal cek.
        $note = $price
            ? $price->formatted().' · dicek '.$price->checked_at->timezone(config('syahara.timezone'))->translatedFormat('j M Y').' di '.$price->source
            : null;

        return $this->send($og, 'produk-'.$product->id, $product->name, $product->publicCategory()?->name, $note);
    }

    private function send(OgImage $og, string $key, string $title, ?string $label, ?string $note): BinaryFileResponse
    {
        if (! OgImage::supported()) {
            return response()->file(resource_path('images/maskot-og.png'), self::HEADERS);
        }

        return response()->file($og->path($key, $title, $label, $note), self::HEADERS);
    }
}
