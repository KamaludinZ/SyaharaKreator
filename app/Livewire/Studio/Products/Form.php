<?php

namespace App\Livewire\Studio\Products;

use App\Enums\ActiveStatus;
use App\Enums\PublishStatus;
use App\Enums\ShopBadge;
use App\Enums\SourceType;
use App\Livewire\Concerns\HasNotice;
use App\Livewire\Concerns\RequiresCatalogAccess;
use App\Models\ActivityLog;
use App\Models\AffiliateLink;
use App\Models\AffiliateProgram;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\ProductSource;
use App\Modules\Affiliate\AffiliateLinkActivator;
use App\Modules\Affiliate\AffiliateUrlGuard;
use App\Modules\Import\ImportException;
use App\Modules\Import\ProductLinkImporter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.studio')]
class Form extends Component
{
    use HasNotice, RequiresCatalogAccess;

    public ?Product $product = null;

    // Data utama
    public string $name = '';

    public string $slug = '';

    public ?string $category_id = null;

    public ?string $brand_id = null;

    public string $summary = '';

    public string $description = '';

    public string $image_url = '';

    public string $status = 'draft';

    /** @var array<int, array{name: string, value: string}> */
    public array $specs = [];

    // Form tambah harga
    public string $price = '';

    public string $price_source = '';

    public string $price_checked_at = '';

    // Form tambah sumber
    public string $source_url = '';

    public string $source_type = 'marketplace';

    // Form tambah link affiliate
    public ?string $link_program_id = null;

    public string $link_label = '';

    public string $link_url = '';

    public string $link_shop_name = '';

    public string $link_shop_badge = '';

    public string $link_price = '';

    public string $link_price_checked_at = '';

    /** Link yang sedang diedit (null = tambah link baru). */
    public ?string $editing_link_id = null;

    // Isi otomatis dari link
    public string $import_url = '';

    public string $import_specs_text = '';

    /** Harga & link hasil impor; baru disimpan saat admin menekan Simpan. */
    public ?array $pending_price = null;

    public ?array $pending_link = null;

    /** @var array{via?: string, filled?: array<int, string>, skipped?: array<int, string>, notes?: array<int, string>, url?: string}|null */
    public ?array $import_report = null;

    public function mount(?Product $product = null): void
    {
        if ($product?->exists) {
            $this->product = $product;
            $this->fill($product->only(['name', 'slug', 'category_id', 'brand_id']));
            $this->summary = (string) $product->summary;
            $this->description = (string) $product->description;
            $this->image_url = (string) $product->image_url;
            $this->status = $product->status->value;
            $this->specs = $product->attributes
                ->map(fn ($a) => ['name' => $a->attribute_name, 'value' => $a->attribute_value])->all();
        }

        $this->price_checked_at = now(config('syahara.timezone'))->toDateString();
        $this->link_price_checked_at = $this->price_checked_at;
        $this->link_program_id = AffiliateProgram::where('status', ActiveStatus::Active)->value('id');
    }

    public function updatedName(string $value): void
    {
        if (! $this->product) {
            $this->slug = Str::slug($value);
        }
    }

    public function addSpec(): void
    {
        $this->specs[] = ['name' => '', 'value' => ''];
    }

    public function removeSpec(int $index): void
    {
        unset($this->specs[$index]);
        $this->specs = array_values($this->specs);
    }

    public function importFromLink(ProductLinkImporter $importer): void
    {
        $this->validate(['import_url' => ['required', 'url:https', 'max:2048']], attributes: ['import_url' => 'link produk']);

        $key = 'import-link:'.auth()->id();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('import_url', 'Terlalu sering. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.');

            return;
        }
        RateLimiter::hit($key, 60);

        try {
            $result = $importer->import($this->import_url);
        } catch (ImportException $e) {
            $this->addError('import_url', $e->getMessage());

            return;
        }

        $filled = [];
        $skipped = [];
        // Hanya mengisi kolom yang masih kosong, supaya tulisan admin tidak tertimpa.
        $put = function (string $field, ?string $value, string $label) use (&$filled, &$skipped) {
            if (blank($value)) {
                return;
            }
            if (filled($this->{$field})) {
                $skipped[] = $label;

                return;
            }
            $this->{$field} = $value;
            $filled[] = $label;
        };

        $put('name', $result->name, 'nama');
        if (! $this->product && in_array('nama', $filled, true)) {
            $this->slug = Str::slug($this->name);
        }
        $put('description', $result->description, 'deskripsi');
        $put('summary', $result->description ? Str::limit(Str::before($result->description, "\n"), 200) : null, 'ringkasan');
        $put('image_url', $result->imageUrl, 'URL gambar');

        if ($result->brand) {
            $brandId = Brand::whereRaw('lower(name) = ?', [Str::lower($result->brand)])->value('id');
            if ($brandId && blank($this->brand_id)) {
                $this->brand_id = $brandId;
                $filled[] = 'brand';
            } elseif (! $brandId) {
                $skipped[] = 'brand "'.$result->brand.'" (belum ada di menu Brand)';
            }
        }

        if ($result->specs !== []) {
            $this->mergeSpecs($result->specs);
            $filled[] = count($result->specs).' spesifikasi';
        }

        $this->pending_price = $result->price !== null
            ? ['price' => $result->price, 'source' => $result->priceSource ?: 'Toko', 'checked_at' => now()->toIso8601String()]
            : null;

        $affiliateUrl = $result->affiliateUrl ?? $this->import_url;
        $program = $this->programFor($affiliateUrl);
        $alreadyLinked = $this->product?->affiliateLinks()->where('affiliate_url', $affiliateUrl)->exists();
        $this->pending_link = $program && ! $alreadyLinked
            ? ['program_id' => $program->id, 'program' => $program->name, 'url' => $affiliateUrl, 'shop_name' => $result->shopName, 'price' => $result->price]
            : null;

        $this->import_report = [
            'via' => $result->via,
            'url' => $result->finalUrl,
            'shop' => $result->shopName,
            'filled' => $filled,
            'skipped' => $skipped,
            'notes' => $result->notes,
        ];

        ActivityLog::record('product.imported_from_link', $this->product);
    }

    public function importSpecsFromText(): void
    {
        $this->validate(['import_specs_text' => ['required', 'string', 'max:10000']], attributes: ['import_specs_text' => 'teks spesifikasi']);

        $specs = ProductLinkImporter::parseSpecText($this->import_specs_text);
        if ($specs === []) {
            $this->addError('import_specs_text', 'Tidak ada baris yang bisa dibaca. Gunakan format "Nama: Nilai", satu per baris.');

            return;
        }

        $this->mergeSpecs($specs);
        $this->import_specs_text = '';
        $this->notify(count($specs).' baris spesifikasi ditambahkan. Periksa lagi sebelum menyimpan.');
    }

    public function discardPending(string $what): void
    {
        match ($what) {
            'price' => $this->pending_price = null,
            'link' => $this->pending_link = null,
            default => null,
        };
    }

    /** @param  array<int, array{name: string, value: string}>  $specs */
    private function mergeSpecs(array $specs): void
    {
        $existing = collect($this->specs)->filter(fn ($s) => filled($s['name'] ?? null));
        $names = $existing->pluck('name')->map(fn ($n) => Str::lower($n));

        $this->specs = $existing->concat(
            collect($specs)->reject(fn ($s) => $names->contains(Str::lower($s['name'])))
        )->take(50)->values()->all();
    }

    private function programFor(string $url): ?AffiliateProgram
    {
        $guard = app(AffiliateUrlGuard::class);

        return AffiliateProgram::where('status', ActiveStatus::Active)->get()
            ->first(fn ($p) => $guard->isAllowed($url, $p));
    }

    /** Simpan harga & link hasil impor setelah produk tersimpan. */
    private function savePending(): void
    {
        if ($this->pending_price && is_numeric($this->pending_price['price'] ?? null) && $this->pending_price['price'] >= 0) {
            $price = $this->product->prices()->create([
                'price' => $this->pending_price['price'],
                'currency' => 'IDR',
                'source' => Str::limit($this->pending_price['source'], 250),
                'checked_at' => Carbon::parse($this->pending_price['checked_at'])->utc(),
            ]);
            ActivityLog::record('product.price_added', $price);
        }

        if ($this->pending_link && ($program = AffiliateProgram::find($this->pending_link['program_id']))
            && app(AffiliateUrlGuard::class)->isAllowed($this->pending_link['url'], $program)) {
            $linkPrice = is_numeric($this->pending_link['price'] ?? null) ? $this->pending_link['price'] : null;
            $link = $this->product->affiliateLinks()->create([
                'program_id' => $program->id,
                'affiliate_url' => $this->pending_link['url'],
                'shop_name' => filled($this->pending_link['shop_name'] ?? null) ? Str::limit($this->pending_link['shop_name'], 117) : null,
                'price' => $linkPrice,
                'price_checked_at' => $linkPrice !== null ? now() : null,
                'status' => ActiveStatus::Active,
                'checked_at' => now(),
            ]);
            ActivityLog::record('affiliate_link.created', $link);
        }

        $url = $this->import_report['url'] ?? null;
        if ($url && ! $this->product->sources()->where('source_url', $url)->exists()) {
            $this->product->sources()->create(['source_url' => Str::limit($url, 2040, ''), 'source_type' => SourceType::Marketplace, 'checked_at' => now()]);
        }

        $this->pending_price = null;
        $this->pending_link = null;
    }

    public function save()
    {
        $this->slug = Str::lower(trim($this->slug));

        $data = $this->validate([
            'name' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'alpha_dash:ascii', 'max:220', Rule::unique('products', 'slug')->ignore($this->product?->id)],
            'category_id' => ['nullable', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:20000'],
            'image_url' => ['nullable', 'url:https', 'max:255'],
            'status' => ['required', Rule::enum(PublishStatus::class)],
            'specs' => ['array', 'max:50'],
            'specs.*.name' => ['required_with:specs.*.value', 'nullable', 'string', 'max:100'],
            'specs.*.value' => ['required_with:specs.*.name', 'nullable', 'string', 'max:255'],
        ], attributes: [
            'name' => 'nama produk', 'category_id' => 'kategori', 'brand_id' => 'brand',
            'summary' => 'ringkasan', 'description' => 'deskripsi', 'image_url' => 'URL gambar',
            'specs.*.name' => 'nama spesifikasi', 'specs.*.value' => 'nilai spesifikasi',
        ]);

        $specs = collect($data['specs'] ?? [])->filter(fn ($s) => filled($s['name']) && filled($s['value']));
        unset($data['specs']);
        $data['slug'] = Str::lower($data['slug']);
        $data['category_id'] = $data['category_id'] ?: null;
        $data['brand_id'] = $data['brand_id'] ?: null;

        $isNew = ! $this->product;

        DB::transaction(function () use ($data, $specs) {
            $this->product = Product::updateOrCreate(['id' => $this->product?->id], $data);
            $this->product->attributes()->delete();
            $this->product->attributes()->createMany($specs->map(fn ($s) => [
                'attribute_name' => $s['name'], 'attribute_value' => $s['value'],
            ])->all());
        });

        ActivityLog::record($isNew ? 'product.created' : 'product.updated', $this->product);
        $this->savePending();
        $this->import_report = null;

        if ($isNew) {
            session()->flash('status', 'Produk disimpan. Sekarang tambahkan harga, sumber, dan link affiliate.');

            return $this->redirectRoute('studio.products.edit', $this->product, navigate: true);
        }

        $this->notify('Produk disimpan.');
    }

    public function addPrice(): void
    {
        abort_unless($this->product, 404);

        $data = $this->validate([
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'price_source' => ['required', 'string', 'max:255'],
            'price_checked_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now(config('syahara.timezone'))->toDateString()],
        ], attributes: ['price' => 'harga', 'price_source' => 'sumber harga', 'price_checked_at' => 'tanggal cek']);

        $price = $this->product->prices()->create([
            'price' => $data['price'],
            'currency' => 'IDR',
            'source' => $data['price_source'],
            // Tanggal cek dicatat sebagai tengah hari WIB, lalu disimpan dalam UTC.
            'checked_at' => Carbon::parse($data['price_checked_at'].' 12:00', config('syahara.timezone'))->utc(),
        ]);
        ActivityLog::record('product.price_added', $price);
        $this->reset(['price', 'price_source']);
    }

    public function removePrice(string $id): void
    {
        ProductPrice::where('product_id', $this->product?->id)->findOrFail($id)->delete();
    }

    public function addSource(): void
    {
        abort_unless($this->product, 404);

        $data = $this->validate([
            'source_url' => ['required', 'url:https,http', 'max:2048'],
            'source_type' => ['required', Rule::enum(SourceType::class)],
        ], attributes: ['source_url' => 'URL sumber', 'source_type' => 'jenis sumber']);

        $this->product->sources()->create([...$data, 'checked_at' => now()]);
        $this->reset(['source_url']);
    }

    public function removeSource(string $id): void
    {
        ProductSource::where('product_id', $this->product?->id)->findOrFail($id)->delete();
    }

    public function addLink(AffiliateUrlGuard $guard): void
    {
        abort_unless($this->product, 404);

        $this->validate([
            'link_program_id' => ['required', 'exists:affiliate_programs,id'],
            'link_label' => ['nullable', 'string', 'max:100'],
            'link_url' => ['required', 'url:https', 'max:2048'],
            'link_shop_name' => ['nullable', 'string', 'max:120'],
            'link_shop_badge' => ['nullable', Rule::enum(ShopBadge::class)],
            'link_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'link_price_checked_at' => ['required_with:link_price', 'nullable', 'date_format:Y-m-d', 'before_or_equal:'.now(config('syahara.timezone'))->toDateString()],
        ], attributes: [
            'link_program_id' => 'program', 'link_label' => 'label', 'link_url' => 'URL affiliate',
            'link_shop_name' => 'nama toko', 'link_shop_badge' => 'label toko', 'link_price' => 'harga di toko ini',
            'link_price_checked_at' => 'tanggal cek harga',
        ]);

        $program = AffiliateProgram::findOrFail($this->link_program_id);

        if (! $guard->isAllowed($this->link_url, $program)) {
            $this->addError('link_url', 'Domain URL ini tidak ada dalam daftar domain yang diizinkan untuk program '.$program->name.'.');

            return;
        }

        $existing = $this->editing_link_id
            ? AffiliateLink::where('product_id', $this->product->id)->findOrFail($this->editing_link_id)
            : null;
        $badge = $this->link_shop_badge ?: null;
        $hasPrice = $this->link_price !== '';

        $data = [
            'program_id' => $program->id,
            'label' => $this->link_label ?: null,
            'affiliate_url' => $this->link_url,
            'shop_name' => trim($this->link_shop_name) ?: null,
            'shop_badge' => $badge,
            // Tanggal cek label toko diperbarui hanya jika labelnya berubah atau baru diisi.
            'shop_checked_at' => $badge ? ($existing && $existing->shop_badge?->value === $badge ? $existing->shop_checked_at : now()) : null,
            'price' => $hasPrice ? $this->link_price : null,
            'price_checked_at' => $hasPrice ? Carbon::parse($this->link_price_checked_at.' 12:00', config('syahara.timezone'))->utc() : null,
        ];

        if ($existing) {
            $existing->update($data);
            ActivityLog::record('affiliate_link.updated', $existing);
            $this->notify('Link diperbarui.');
        } else {
            $link = $this->product->affiliateLinks()->create($data + ['status' => ActiveStatus::Active, 'checked_at' => now()]);
            ActivityLog::record('affiliate_link.created', $link);
        }

        $this->resetLinkForm();
    }

    public function editLink(string $id): void
    {
        $link = AffiliateLink::where('product_id', $this->product?->id)->findOrFail($id);

        $this->editing_link_id = $link->id;
        $this->link_program_id = $link->program_id;
        $this->link_label = (string) $link->label;
        $this->link_url = $link->affiliate_url;
        $this->link_shop_name = (string) $link->shop_name;
        $this->link_shop_badge = (string) $link->shop_badge?->value;
        $this->link_price = $link->price === null ? '' : (string) (float) $link->price;
        $this->link_price_checked_at = ($link->price_checked_at ?? now())->timezone(config('syahara.timezone'))->toDateString();
        $this->resetErrorBag();
    }

    public function resetLinkForm(): void
    {
        $this->reset(['link_label', 'link_url', 'link_shop_name', 'link_shop_badge', 'link_price', 'editing_link_id']);
        $this->link_price_checked_at = now(config('syahara.timezone'))->toDateString();
    }

    public function toggleLink(string $id, AffiliateLinkActivator $activator): void
    {
        $link = AffiliateLink::with('program')->where('product_id', $this->product?->id)->findOrFail($id);

        if ($error = $activator->toggle($link)) {
            $this->notify($error, 'error');
        }
    }

    public function render()
    {
        $this->product?->load(['prices', 'sources', 'affiliateLinks' => fn ($q) => $q->with('program')->withCount(['clicks' => fn ($c) => $c->where('clicked_at', '>=', now()->subDays(30))])]);

        return view('livewire.studio.products.form', [
            'categories' => Category::ordered()->get(),
            'brands' => Brand::orderBy('name')->get(),
            'programs' => AffiliateProgram::orderBy('name')->get(),
            'statuses' => PublishStatus::cases(),
            'sourceTypes' => SourceType::cases(),
            'shopeeApi' => ProductLinkImporter::shopeeApiConfigured(),
            'shopBadges' => ShopBadge::cases(),
        ])->title($this->product ? 'Edit: '.$this->product->name : 'Produk baru');
    }
}
