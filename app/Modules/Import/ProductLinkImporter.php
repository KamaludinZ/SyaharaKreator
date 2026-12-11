<?php

namespace App\Modules\Import;

use App\Enums\ActiveStatus;
use App\Models\AffiliateProgram;
use App\Modules\Affiliate\AffiliateUrlGuard;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Mengambil data produk dari link toko/affiliate, sekali saja, atas permintaan admin.
 *
 * Urutan:
 *  1. Ikuti pengalihan link pendek (maks. 5 langkah). Setiap langkah wajib https
 *     dan domainnya harus diizinkan oleh salah satu program affiliate aktif
 *     (mencegah server dipakai untuk mengakses alamat internal / SSRF).
 *  2. Jika link Shopee dan kredensial Shopee Affiliate Open API terpasang,
 *     ambil data resmi lewat API (productOfferV2).
 *  3. Jika tidak, baca meta halaman (Open Graph + JSON-LD Product) — satu kali GET,
 *     tanpa merayapi halaman lain.
 *
 * Hasilnya hanya mengisi formulir. Tidak ada yang tersimpan atau terbit sebelum admin menekan Simpan.
 */
class ProductLinkImporter
{
    private const MAX_REDIRECTS = 5;

    private const MAX_BYTES = 3_000_000;

    private const USER_AGENT = 'Mozilla/5.0 (compatible; SyaharaKreatorBot/1.0; +https://syahara.my.id/tentang)';

    public function __construct(private AffiliateUrlGuard $guard) {}

    /** @throws ImportException */
    public function import(string $url): ImportedProduct
    {
        $url = trim($url);
        $this->assertAllowed($url);

        [$finalUrl, $html] = $this->follow($url);

        if ($ids = self::shopeeIds($finalUrl)) {
            if (self::shopeeApiConfigured()) {
                $result = $this->fromShopeeApi($finalUrl, $ids['shop_id'], $ids['item_id']);
                if ($result && ! $result->isEmpty()) {
                    return $result;
                }
            }
        }

        $html ??= $this->fetchHtml($finalUrl);
        $result = $html !== null ? self::fromHtml($finalUrl, $html) : new ImportedProduct($finalUrl, 'halaman');

        if ($result->isEmpty() && self::shopeeIds($finalUrl)) {
            $notes = ['Shopee tidak memberikan data produk lewat halaman biasa. Pasang kredensial Shopee Affiliate Open API (lihat docs/PANDUAN-ISI-OTOMATIS.md), atau tempel teks spesifikasi secara manual.'];

            return new ImportedProduct($finalUrl, 'halaman', notes: $notes);
        }

        return $result;
    }

    public static function shopeeApiConfigured(): bool
    {
        return filled(config('syahara.shopee_affiliate.app_id')) && filled(config('syahara.shopee_affiliate.secret'));
    }

    /**
     * Ambil shop_id & item_id dari URL produk Shopee.
     *
     * @return array{shop_id: string, item_id: string}|null
     */
    public static function shopeeIds(string $url): ?array
    {
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';

        if ($host !== 'shopee.co.id' && ! str_ends_with($host, '.shopee.co.id')) {
            return null;
        }

        foreach (['/-i\.(\d{3,15})\.(\d{3,20})(?:[\/?#]|$)/', '#^/product/(\d{3,15})/(\d{3,20})/?$#', '#^/[^/]+/(\d{3,15})/(\d{3,20})/?$#'] as $re) {
            if (preg_match($re, $path, $m)) {
                return ['shop_id' => $m[1], 'item_id' => $m[2]];
            }
        }

        return null;
    }

    /** @throws ImportException */
    private function assertAllowed(string $url): void
    {
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');

        if (($parts['scheme'] ?? null) !== 'https' || $host === '' || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            throw new ImportException('Link harus diawali https:// dan tidak boleh memuat port atau kata sandi.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP) || ! str_contains($host, '.')) {
            throw new ImportException('Link harus memakai nama domain toko, bukan alamat IP.');
        }

        $allowed = AffiliateProgram::where('status', ActiveStatus::Active)->get()
            ->contains(fn (AffiliateProgram $p) => $this->guard->isAllowed($url, $p));

        if (! $allowed) {
            throw new ImportException("Domain {$host} belum diizinkan. Tambahkan domain ini di menu Program Affiliate (domain yang diizinkan) jika memang toko resmi.");
        }
    }

    /**
     * Ikuti pengalihan secara manual agar setiap langkah ikut diperiksa.
     *
     * @return array{0: string, 1: ?string} URL akhir dan HTML (jika halaman akhir sudah terunduh)
     *
     * @throws ImportException
     */
    private function follow(string $url): array
    {
        if (self::shopeeIds($url) && self::shopeeApiConfigured()) {
            return [$url, null];
        }

        for ($i = 0; $i <= self::MAX_REDIRECTS; $i++) {
            $response = $this->request($url);

            if ($response === null) {
                return [$url, null];
            }

            if ($response->redirect()) {
                $next = (string) $response->header('Location');
                if ($next === '') {
                    return [$url, null];
                }
                $url = $this->absolute($url, $next);
                $this->assertAllowed($url);

                // Link produk Shopee sudah cukup; tidak perlu mengunduh halamannya bila API tersedia.
                if (self::shopeeIds($url) && self::shopeeApiConfigured()) {
                    return [$url, null];
                }

                continue;
            }

            return [$url, $response->successful() ? $this->limitedBody($response) : null];
        }

        throw new ImportException('Link terlalu banyak dialihkan. Coba tempel link produk yang asli.');
    }

    private function request(string $url): ?Response
    {
        try {
            return Http::withHeaders(['User-Agent' => self::USER_AGENT, 'Accept-Language' => 'id-ID,id;q=0.9'])
                ->withOptions(['allow_redirects' => false])
                ->timeout(8)->connectTimeout(5)
                ->get($url);
        } catch (ConnectionException $e) {
            Log::info('Impor link gagal terhubung', ['url' => $url, 'error' => $e->getMessage()]);

            return null;
        }
    }

    private function fetchHtml(string $url): ?string
    {
        $response = $this->request($url);

        return $response?->successful() ? $this->limitedBody($response) : null;
    }

    private function limitedBody(Response $response): ?string
    {
        $type = strtolower((string) $response->header('Content-Type'));
        if ($type !== '' && ! str_contains($type, 'html')) {
            return null;
        }

        return substr($response->body(), 0, self::MAX_BYTES);
    }

    private function absolute(string $base, string $location): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }
        $b = parse_url($base);
        $root = $b['scheme'].'://'.$b['host'];

        return str_starts_with($location, '/') ? $root.$location : $root.'/'.$location;
    }

    private function fromShopeeApi(string $finalUrl, string $shopId, string $itemId): ?ImportedProduct
    {
        $query = sprintf(
            '{productOfferV2(shopId:%d,itemId:%d,limit:1){nodes{itemId productName imageUrl priceMin priceMax shopName offerLink productLink}}}',
            $shopId, $itemId,
        );
        $payload = json_encode(['query' => $query], JSON_UNESCAPED_SLASHES);
        $appId = (string) config('syahara.shopee_affiliate.app_id');
        $timestamp = time();
        $signature = hash('sha256', $appId.$timestamp.$payload.config('syahara.shopee_affiliate.secret'));

        try {
            $response = Http::withHeaders([
                'Authorization' => "SHA256 Credential={$appId}, Timestamp={$timestamp}, Signature={$signature}",
                'Content-Type' => 'application/json',
            ])->timeout(10)->withBody($payload, 'application/json')
                ->post((string) config('syahara.shopee_affiliate.endpoint'));
        } catch (ConnectionException $e) {
            Log::warning('Shopee Affiliate API tidak bisa dihubungi', ['error' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful() || $response->json('errors')) {
            Log::warning('Shopee Affiliate API menolak permintaan', ['status' => $response->status(), 'errors' => $response->json('errors')]);

            return new ImportedProduct($finalUrl, 'api', notes: ['Shopee Affiliate API menolak permintaan: '.Str::limit((string) ($response->json('errors.0.message') ?? 'HTTP '.$response->status()), 160).'. Periksa App ID & Secret.']);
        }

        $node = $response->json('data.productOfferV2.nodes.0');
        if (! is_array($node)) {
            return new ImportedProduct($finalUrl, 'api', notes: ['Produk ini tidak ditemukan di Shopee Affiliate (mungkin tidak ikut program affiliate).']);
        }

        $min = is_numeric($node['priceMin'] ?? null) ? (float) $node['priceMin'] : null;
        $max = is_numeric($node['priceMax'] ?? null) ? (float) $node['priceMax'] : null;
        $notes = [];
        if ($min !== null && $max !== null && $max > $min) {
            $notes[] = 'Harga produk ini bervariasi (Rp'.number_format($min, 0, ',', '.').' – Rp'.number_format($max, 0, ',', '.').'). Yang dicatat harga terendah; sesuaikan bila perlu.';
        }

        return new ImportedProduct(
            finalUrl: $finalUrl,
            via: 'api',
            name: self::clean($node['productName'] ?? null, 200),
            imageUrl: self::httpsUrl($node['imageUrl'] ?? null),
            price: $min,
            priceSource: 'Shopee',
            affiliateUrl: self::httpsUrl($node['offerLink'] ?? null),
            shopName: self::clean($node['shopName'] ?? null, 120),
            notes: $notes,
        );
    }

    /** Baca Open Graph & JSON-LD Product dari HTML. */
    public static function fromHtml(string $finalUrl, string $html): ImportedProduct
    {
        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($dom);

        $meta = function (string $key) use ($xpath): ?string {
            foreach (["//meta[@property='{$key}']", "//meta[@name='{$key}']"] as $q) {
                $node = $xpath->query($q)->item(0);
                if ($node instanceof \DOMElement && filled($node->getAttribute('content'))) {
                    return $node->getAttribute('content');
                }
            }

            return null;
        };

        $product = self::jsonLdProduct($xpath);
        $offer = self::firstOffer($product['offers'] ?? null);

        $price = null;
        $currency = strtoupper((string) ($offer['priceCurrency'] ?? $meta('product:price:currency') ?? 'IDR'));
        $rawPrice = $offer['price'] ?? $offer['lowPrice'] ?? $meta('product:price:amount');
        if ($currency === 'IDR' && is_numeric($rawPrice) && (float) $rawPrice > 0) {
            $price = (float) $rawPrice;
        }

        $brand = $product['brand'] ?? null;
        $brand = is_array($brand) ? ($brand['name'] ?? null) : $brand;

        $specs = collect($product['additionalProperty'] ?? [])
            ->filter(fn ($p) => is_array($p) && filled($p['name'] ?? null) && filled($p['value'] ?? null) && is_scalar($p['value']))
            ->map(fn ($p) => ['name' => self::clean($p['name'], 100), 'value' => self::clean((string) $p['value'], 255)])
            ->take(30)->values()->all();

        $host = (string) parse_url($finalUrl, PHP_URL_HOST);

        return new ImportedProduct(
            finalUrl: $finalUrl,
            via: 'halaman',
            name: self::clean($product['name'] ?? $meta('og:title'), 200),
            description: self::clean($product['description'] ?? $meta('og:description') ?? $meta('description'), 20000, keepLines: true),
            imageUrl: self::httpsUrl(self::firstImage($product['image'] ?? null) ?? $meta('og:image')),
            brand: self::clean(is_string($brand) ? $brand : null, 120),
            price: $price,
            priceSource: $price !== null ? Str::of($host)->replaceStart('www.', '')->value() : null,
            specs: $specs,
        );
    }

    private static function jsonLdProduct(\DOMXPath $xpath): array
    {
        foreach ($xpath->query("//script[@type='application/ld+json']") as $script) {
            $data = json_decode(trim($script->textContent), true);
            if (! is_array($data)) {
                continue;
            }
            $candidates = array_is_list($data) ? $data : [$data, ...($data['@graph'] ?? [])];
            foreach ($candidates as $item) {
                $type = (array) ($item['@type'] ?? []);
                if (is_array($item) && in_array('Product', $type, true)) {
                    return $item;
                }
            }
        }

        return [];
    }

    private static function firstOffer(mixed $offers): array
    {
        if (! is_array($offers)) {
            return [];
        }

        return array_is_list($offers) ? (is_array($offers[0] ?? null) ? $offers[0] : []) : $offers;
    }

    private static function firstImage(mixed $image): ?string
    {
        if (is_string($image)) {
            return $image;
        }
        if (is_array($image)) {
            $first = array_is_list($image) ? ($image[0] ?? null) : $image;

            return is_string($first) ? $first : (is_array($first) ? ($first['url'] ?? null) : null);
        }

        return null;
    }

    private static function httpsUrl(mixed $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }
        $url = trim(html_entity_decode($url));
        if (str_starts_with($url, '//')) {
            $url = 'https:'.$url;
        }

        return str_starts_with($url, 'https://') && strlen($url) <= 255 && filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }

    public static function clean(mixed $text, int $max, bool $keepLines = false): ?string
    {
        if (! is_string($text)) {
            return null;
        }
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = $keepLines
            ? trim(preg_replace("/[ \t]+/u", ' ', preg_replace("/\R{3,}/u", "\n\n", $text)))
            : trim(preg_replace('/\s+/u', ' ', $text));

        return $text === '' ? null : Str::limit($text, $max - 3, '...');
    }

    /**
     * Ubah teks spesifikasi yang ditempel admin menjadi baris nama/nilai.
     * Mendukung "Nama: Nilai", "Nama<TAB>Nilai", atau baris berpasangan (nama di satu baris, nilai di baris berikutnya).
     *
     * @return array<int, array{name: string, value: string}>
     */
    public static function parseSpecText(string $text): array
    {
        $lines = collect(preg_split('/\R/u', $text))->map(fn ($l) => trim($l))->filter()->values();
        $specs = [];

        $separated = $lines->filter(fn ($l) => preg_match('/^[^:\t]{1,100}(:|\t)\s*\S/u', $l))->count();

        if ($separated >= max(1, (int) ceil($lines->count() / 2))) {
            foreach ($lines as $line) {
                if (preg_match('/^([^:\t]{1,100})(?::|\t)\s*(.+)$/u', $line, $m)) {
                    $specs[] = ['name' => self::clean($m[1], 100), 'value' => self::clean($m[2], 255)];
                }
            }
        } else {
            foreach ($lines->chunk(2) as $pair) {
                $pair = $pair->values();
                if ($pair->count() === 2) {
                    $specs[] = ['name' => self::clean($pair[0], 100), 'value' => self::clean($pair[1], 255)];
                }
            }
        }

        return collect($specs)->filter(fn ($s) => filled($s['name']) && filled($s['value']))->take(50)->values()->all();
    }
}
