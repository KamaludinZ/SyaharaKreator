<?php

namespace App\Livewire\Studio\Products;

use App\Enums\ActiveStatus;
use App\Enums\PublishStatus;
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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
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
        ], attributes: ['link_program_id' => 'program', 'link_label' => 'label', 'link_url' => 'URL affiliate']);

        $program = AffiliateProgram::findOrFail($this->link_program_id);

        if (! $guard->isAllowed($this->link_url, $program)) {
            $this->addError('link_url', 'Domain URL ini tidak ada dalam daftar domain yang diizinkan untuk program '.$program->name.'.');

            return;
        }

        $link = $this->product->affiliateLinks()->create([
            'program_id' => $program->id,
            'label' => $this->link_label ?: null,
            'affiliate_url' => $this->link_url,
            'status' => ActiveStatus::Active,
            'checked_at' => now(),
        ]);
        ActivityLog::record('affiliate_link.created', $link);
        $this->reset(['link_label', 'link_url']);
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
        ])->title($this->product ? 'Edit: '.$this->product->name : 'Produk baru');
    }
}
