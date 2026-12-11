<?php

namespace App\Modules\Import;

/** Hasil pengambilan data produk dari sebuah link. Semua isian masih harus diperiksa manusia. */
final class ImportedProduct
{
    /**
     * @param  array<int, array{name: string, value: string}>  $specs
     * @param  array<int, string>  $notes
     */
    public function __construct(
        public readonly string $finalUrl,
        public readonly string $via,            // 'api' (Shopee Affiliate API) atau 'halaman' (meta halaman toko)
        public readonly ?string $name = null,
        public readonly ?string $description = null,
        public readonly ?string $imageUrl = null,
        public readonly ?string $brand = null,
        public readonly ?float $price = null,
        public readonly ?string $priceSource = null,
        public readonly ?string $affiliateUrl = null,
        public readonly ?string $shopName = null,
        public readonly array $specs = [],
        public readonly array $notes = [],
    ) {}

    public function isEmpty(): bool
    {
        return blank($this->name) && blank($this->description) && blank($this->imageUrl)
            && $this->price === null && $this->specs === [];
    }
}
