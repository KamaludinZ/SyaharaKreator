<?php

namespace App\Http\Controllers\Public;

use App\Enums\ActiveStatus;
use App\Enums\PublishStatus;
use App\Http\Controllers\Controller;
use App\Models\AffiliateLink;
use App\Modules\Affiliate\AffiliateUrlGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AffiliateRedirectController extends Controller
{
    public function __invoke(Request $request, string $link, AffiliateUrlGuard $guard): RedirectResponse
    {
        $affiliateLink = AffiliateLink::with(['program', 'product'])->find($link);

        abort_unless(
            $affiliateLink
            && $affiliateLink->status === ActiveStatus::Active
            && $affiliateLink->program?->status === ActiveStatus::Active
            && $affiliateLink->product?->status === PublishStatus::Published
            && $guard->isAllowed($affiliateLink->affiliate_url, $affiliateLink->program),
            404
        );

        // Klik dari tim internal (sedang login) dan dari bot/crawler tidak dihitung.
        if (! $request->user() && ! $this->looksLikeBot((string) $request->userAgent())) {
            $affiliateLink->clicks()->create([
                'referrer' => Str::limit((string) $request->headers->get('referer'), 2000, ''),
                'clicked_at' => now(),
            ]);
        }

        return redirect()->away($affiliateLink->affiliate_url)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer-when-downgrade');
    }

    private function looksLikeBot(string $userAgent): bool
    {
        return $userAgent === ''
            // Pola khas crawler & pratinjau link ("Googlebot/2.1", "+http://...", WhatsApp, dll.).
            // Sengaja tidak mencocokkan kata "bot" saja agar ponsel seperti "CUBOT" tetap dihitung.
            || (bool) preg_match('~bot[/;]|\+https?://|crawler|spider|slurp|facebookexternalhit|whatsapp|telegram|preview|curl/|wget/|python|httpclient|headlesschrome|okhttp~i', $userAgent);
    }
}
