<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AffiliateProgramFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Shopee Affiliate',
            'status' => 'active',
            'allowed_hosts' => ['shopee.co.id', '*.shopee.co.id', 'shope.ee'],
        ];
    }
}
