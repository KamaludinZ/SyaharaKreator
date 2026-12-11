@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'robots' => 'index, follow',
    'ogType' => 'website',
    'ogImage' => null,
    'ogImageAlt' => null,
])
@php
    $siteName = config('app.name');
    $fullTitle = $title ? $title.' | '.$siteName : $siteName.' — Rekomendasi & Panduan Produk';
    $description ??= 'Panduan belanja, rekomendasi, dan informasi produk yang jujur untuk pembaca Indonesia.';
    // Halaman bernomor (?page=2) punya canonical sendiri agar isinya tetap terindeks.
    $page = (int) request()->query('page', 1);
    $canonical ??= url()->current().($page > 1 ? '?page='.$page : '');
    // Tanpa gambar khusus, pakai kartu pratinjau bergaya Syahara.
    $isCard = $ogImage === null || str_contains($ogImage, '/og/');
    $ogImage ??= route('og.site');
    $ogImageAlt ??= $title ?: $siteName;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $fullTitle }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <meta name="theme-color" content="#f97316">
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonical }}">
    <meta name="robots" content="{{ app()->isProduction() ? $robots : 'noindex, nofollow' }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:alt" content="{{ $ogImageAlt }}">
    @if ($isCard)
        <meta property="og:image:type" content="image/png">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $fullTitle }}">
    <meta name="twitter:description" content="{{ $description }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <link rel="alternate" type="application/rss+xml" title="{{ $siteName }} — Artikel terbaru" href="{{ route('feed') }}">
    {{ $head ?? '' }}
    @php
        $gsc = \App\Models\SiteSetting::get('gsc_verification');
        $ga4 = \App\Models\SiteSetting::get('ga4_measurement_id');
        $adsClient = \App\Models\SiteSetting::get('adsense_enabled') === '1' ? \App\Models\SiteSetting::get('adsense_client') : null;
    @endphp
    @if ($gsc)<meta name="google-site-verification" content="{{ $gsc }}">@endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if (app()->isProduction())
        @if ($ga4 && preg_match('/^G-[A-Z0-9]{4,20}$/', $ga4))
            <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4 }}"></script>
            <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',@json($ga4));</script>
        @endif
        @if ($adsClient && preg_match('/^ca-pub-\d{10,20}$/', $adsClient))
            <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ $adsClient }}" crossorigin="anonymous"></script>
        @endif
    @endif
</head>
<body class="flex min-h-screen flex-col bg-white text-ink antialiased">
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:rounded-lg focus:bg-white focus:p-3 focus:shadow">Lewati ke konten</a>
    @php
        $nav = [
            ['Beranda', route('home'), request()->routeIs('home')],
            ['Panduan', route('article.index'), request()->routeIs('article.*')],
            ['Rekomendasi', route('home').'#rekomendasi', false],
            ['Kategori', route('home').'#kategori', request()->routeIs('category.*')],
            ['Tentang', route('about'), request()->routeIs('about')],
        ];
    @endphp

    <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur" x-data="{ open: false }">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <a href="{{ route('home') }}" aria-label="SYAHARA KREATOR — Beranda"><x-wordmark /></a>
            <nav class="hidden items-center gap-1 text-sm font-semibold md:flex" aria-label="Navigasi utama">
                @foreach ($nav as [$label, $href, $active])
                    <a href="{{ $href }}" @class([
                        'rounded-lg px-3 py-2 transition',
                        'bg-sun-100 text-ink' => $active,
                        'text-slate-600 hover:bg-paper hover:text-ink' => ! $active,
                    ]) @if ($active) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <button type="button" class="-mr-1 rounded-lg p-2 text-ink md:hidden" @click="open = !open" :aria-expanded="open" aria-label="Buka menu">
                <svg x-show="!open" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h10" stroke-linecap="round"/></svg>
                <svg x-show="open" x-cloak class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18" stroke-linecap="round"/></svg>
            </button>
        </div>
        <nav x-show="open" x-cloak x-transition.opacity class="border-t border-slate-100 bg-white px-4 pb-4 md:hidden" aria-label="Navigasi seluler">
            @foreach ($nav as [$label, $href, $active])
                <a href="{{ $href }}" @click="open = false" @class([
                    'flex items-center justify-between border-b border-dashed border-slate-200 py-3 font-semibold',
                    'text-brand-orange' => $active, 'text-slate-700' => ! $active,
                ])>{{ $label }} <span class="text-slate-300" aria-hidden="true">→</span></a>
            @endforeach
        </nav>
    </header>

    <main id="konten" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="relative mt-20 overflow-hidden border-t-4 border-brand-orange bg-ink text-slate-300">
        <div class="rays pointer-events-none absolute -right-40 -bottom-56 h-[520px] w-[520px] opacity-40" aria-hidden="true"></div>
        <div class="relative mx-auto grid max-w-6xl gap-10 px-4 py-12 md:grid-cols-[1.4fr_1fr_1.2fr]">
            <div>
                <div class="flex items-center gap-4">
                    <img src="{{ asset('images/syahara-maskot-320.webp') }}" alt="" width="88" height="88" loading="lazy" class="h-[88px] w-[88px]">
                    <x-wordmark dark :tagline="null" />
                </div>
                <p class="mt-4 max-w-xs text-sm leading-relaxed text-slate-400">Rekomendasi dan panduan produk untuk pembaca Indonesia.</p>
            </div>
            <div class="text-sm">
                <p class="mb-3 text-xs font-bold tracking-[0.14em] text-white uppercase">Informasi</p>
                <ul class="space-y-2">
                    <li><a class="hover:text-white" href="{{ route('about') }}">Tentang</a></li>
                    <li><a class="hover:text-white" href="{{ route('contact') }}">Kontak</a></li>
                    <li><a class="hover:text-white" href="{{ route('privacy') }}">Kebijakan Privasi</a></li>
                    <li><a class="hover:text-white" href="{{ route('disclaimer') }}">Disclaimer &amp; Affiliate</a></li>
                    <li><a class="hover:text-white" href="{{ route('terms') }}">Ketentuan Penggunaan</a></li>
                </ul>
            </div>
            <div class="rounded-xl border border-dashed border-white/20 p-4 text-xs leading-relaxed text-slate-400">
                <p class="mb-1 font-bold text-sun">Pengungkapan affiliate</p>
                Beberapa tautan di situs ini adalah tautan affiliate. Kami dapat memperoleh komisi jika Anda membeli melalui tautan tersebut,
                tanpa biaya tambahan untuk Anda.
            </div>
        </div>
        <p class="relative border-t border-white/10 py-5 text-center text-xs text-slate-500">&copy; {{ date('Y') }} SYAHARA KREATOR</p>
    </footer>
    {{-- Memuat Alpine.js (lewat Livewire) untuk menu ponsel dan tombol Bandingkan. --}}
    @livewireScripts
</body>
</html>
