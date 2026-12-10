<?php

namespace Database\Factories;

use App\Models\AffiliateProgram;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class AffiliateLinkFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'program_id' => AffiliateProgram::factory(),
            'affiliate_url' => 'https://s.shopee.co.id/abc123',
            'status' => 'active',
        ];
    }
}
