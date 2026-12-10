@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'robots' => 'index, follow',
    'ogType' => 'website',
    'ogImage' => null,
])
@php
    $siteName = config('app.name');
    $fullTitle = $title ? $title.' | '.$siteName : $siteName.' — Rekomendasi & Panduan Produk';
    $description ??= 'Panduan belanja, rekomendasi, dan informasi produk yang jujur untuk pembaca Indonesia.';
    $canonical ??= url()->current();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonical }}">
    <meta name="robots" content="{{ app()->isProduction() ? $robots : 'noindex, nofollow' }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:locale" content="id_ID">
    @if ($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endif
    <meta name="twitter:card" content="summary_large_image">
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
<body class="flex min-h-screen flex-col bg-white text-slate-800 antialiased">
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:p-2">Lewati ke konten</a>

    <header class="border-b border-slate-200 bg-white" x-data="{ open: false }">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-extrabold tracking-tight text-navy">
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-navy text-sm text-white">SK</span>
                SYAHARA <span class="text-brand-green">KREATOR</span>
            </a>
            <nav class="hidden items-center gap-6 text-sm font-medium md:flex" aria-label="Navigasi utama">
                <a href="{{ route('home') }}" class="hover:text-navy">Beranda</a>
                <a href="{{ route('article.index') }}" class="hover:text-navy">Panduan</a>
                <a href="{{ route('home') }}#rekomendasi" class="hover:text-navy">Rekomendasi</a>
                <a href="{{ route('home') }}#kategori" class="hover:text-navy">Kategori</a>
                <a href="{{ route('about') }}" class="hover:text-navy">Tentang</a>
            </nav>
            <button type="button" class="rounded-lg p-2 md:hidden" @click="open = !open" :aria-expanded="open" aria-label="Buka menu">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
        <nav x-show="open" x-cloak class="border-t border-slate-100 px-4 py-2 md:hidden" aria-label="Navigasi seluler">
            <a href="{{ route('home') }}" class="block py-2">Beranda</a>
            <a href="{{ route('article.index') }}" class="block py-2">Panduan</a>
            <a href="{{ route('home') }}#rekomendasi" class="block py-2">Rekomendasi</a>
            <a href="{{ route('home') }}#kategori" class="block py-2">Kategori</a>
            <a href="{{ route('about') }}" class="block py-2">Tentang</a>
        </nav>
    </header>

    <main id="konten" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="mt-16 bg-navy text-slate-200">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 md:grid-cols-3">
            <div>
                <p class="font-bold text-white">SYAHARA KREATOR</p>
                <p class="mt-2 text-sm text-slate-300">Rekomendasi dan panduan produk untuk pembaca Indonesia.</p>
            </div>
            <div class="text-sm">
                <p class="mb-2 font-semibold text-white">Informasi</p>
                <ul class="space-y-1">
                    <li><a class="hover:underline" href="{{ route('about') }}">Tentang</a></li>
                    <li><a class="hover:underline" href="{{ route('contact') }}">Kontak</a></li>
                    <li><a class="hover:underline" href="{{ route('privacy') }}">Kebijakan Privasi</a></li>
                    <li><a class="hover:underline" href="{{ route('disclaimer') }}">Disclaimer &amp; Affiliate</a></li>
                    <li><a class="hover:underline" href="{{ route('terms') }}">Ketentuan Penggunaan</a></li>
                </ul>
            </div>
            <p class="text-xs text-slate-300">
                Beberapa tautan di situs ini adalah tautan affiliate. Kami dapat memperoleh komisi jika Anda membeli melalui tautan tersebut,
                tanpa biaya tambahan untuk Anda.
            </p>
        </div>
        <p class="border-t border-white/10 py-4 text-center text-xs text-slate-400">&copy; {{ date('Y') }} SYAHARA KREATOR</p>
    </footer>
    {{-- Memuat Alpine.js (lewat Livewire) untuk menu ponsel dan tombol Bandingkan. --}}
    @livewireScripts
</body>
</html>
