<?php

namespace Tests\Unit;

use App\Models\AffiliateProgram;
use App\Modules\Affiliate\AffiliateUrlGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AffiliateUrlGuardTest extends TestCase
{
    public static function urls(): array
    {
        return [
            'domain utama' => ['https://shopee.co.id/produk-123', true],
            'subdomain wildcard' => ['https://s.shopee.co.id/AbC', true],
            'short link' => ['https://shope.ee/xyz', true],
            'http tidak aman' => ['http://shopee.co.id/x', false],
            'domain lain' => ['https://evil.com/x', false],
            'akhiran mirip' => ['https://fakeshopee.co.id/x', false],
            'domain menyamar' => ['https://shopee.co.id.evil.com/x', false],
            'userinfo trik' => ['https://shopee.co.id@evil.com/x', false],
            'javascript' => ['javascript:alert(1)', false],
            'kosong' => ['', false],
        ];
    }

    #[DataProvider('urls')]
    public function test_url_is_checked_against_allowed_hosts(string $url, bool $expected): void
    {
        $program = new AffiliateProgram(['allowed_hosts' => ['shopee.co.id', '*.shopee.co.id', 'shope.ee']]);

        $this->assertSame($expected, (new AffiliateUrlGuard)->isAllowed($url, $program));
    }

    public function test_program_without_allowed_hosts_allows_nothing(): void
    {
        $program = new AffiliateProgram(['allowed_hosts' => []]);

        $this->assertFalse((new AffiliateUrlGuard)->isAllowed('https://shopee.co.id/x', $program));
    }
}
