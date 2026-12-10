<?php

namespace App\Modules\Affiliate;

use App\Models\AffiliateProgram;

/**
 * Memastikan tautan affiliate hanya mengarah ke domain yang diizinkan
 * oleh program affiliate-nya, sehingga endpoint /go tidak bisa
 * disalahgunakan sebagai "open redirect".
 */
class AffiliateUrlGuard
{
    public function isAllowed(string $url, AffiliateProgram $program): bool
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ($parts['scheme'] ?? null) !== 'https' || empty($parts['host'])) {
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $host = strtolower($parts['host']);
        $allowed = array_filter(array_map('strtolower', $program->allowed_hosts ?? []));

        if ($allowed === []) {
            return false;
        }

        foreach ($allowed as $pattern) {
            if ($pattern === $host) {
                return true;
            }

            if (str_starts_with($pattern, '*.') && str_ends_with($host, substr($pattern, 1))) {
                return true;
            }
        }

        return false;
    }
}
