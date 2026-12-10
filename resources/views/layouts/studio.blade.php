<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) ? $title.' · ' : '' }}Syahara Studio</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-surface text-slate-800 antialiased" x-data="{ nav: false }">
    @php
        $menu = [
            // [label, route, hak akses, pola route aktif]
            ['Overview', 'studio.dashboard', null, 'studio.dashboard'],
            ['Artikel', 'studio.articles.index', 'manage-content', 'studio.articles.*'],
            ['Media Library', 'studio.media', 'manage-content', 'studio.media'],
            ['AI Creator Studio', 'studio.ai', 'manage-content', 'studio.ai'],
            ['Produk', 'studio.products.index', 'manage-catalog', 'studio.products.*'],
            ['Kategori', 'studio.categories', 'manage-catalog', 'studio.categories'],
            ['Brand', 'studio.brands', 'manage-catalog', 'studio.brands'],
            ['Kelola Affiliate', 'studio.affiliate', 'manage-catalog', 'studio.affiliate'],
            ['Program Affiliate', 'studio.programs', 'manage-catalog', 'studio.programs'],
            ['Analytics', 'studio.analytics', 'manage-settings', 'studio.analytics'],
            ['Pengaturan', 'studio.settings', 'manage-settings', 'studio.settings'],
            ['Pengguna', 'studio.users', 'manage-users', 'studio.users'],
        ];
        $soon = ['Research Center'];
    @endphp

    <div class="flex min-h-screen">
        <aside class="fixed inset-y-0 left-0 z-30 w-64 -translate-x-full bg-navy text-slate-200 transition md:static md:translate-x-0"
            :class="nav && 'translate-x-0'">
            <div class="flex items-center gap-2 px-5 py-5 font-extrabold text-white">
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-brand-green text-sm">SK</span> Syahara Studio
            </div>
            <nav class="space-y-1 px-3 text-sm" aria-label="Menu Studio">
                @foreach ($menu as [$label, $route, $ability, $pattern])
                    @if (! $ability || auth()->user()->can($ability))
                        <a href="{{ route($route) }}" wire:navigate
                            @class(['block rounded-lg px-3 py-2', 'bg-white/15 font-semibold text-white' => request()->routeIs($pattern), 'hover:bg-white/10' => ! request()->routeIs($pattern)])>
                            {{ $label }}
                        </a>
                    @endif
                @endforeach
                <p class="px-3 pt-6 pb-1 text-xs uppercase tracking-wider text-slate-400">Segera hadir</p>
                @foreach ($soon as $label)
                    <span class="block cursor-not-allowed px-3 py-1.5 text-slate-400">{{ $label }}</span>
                @endforeach
            </nav>
        </aside>
        <div x-show="nav" x-cloak class="fixed inset-0 z-20 bg-black/40 md:hidden" @click="nav = false"></div>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex items-center justify-between border-b border-slate-200 bg-white px-4 py-3 md:px-8">
                <button class="rounded p-1 md:hidden" @click="nav = true" aria-label="Buka menu">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <h1 class="text-lg font-bold text-navy">{{ $title ?? 'Studio' }}</h1>
                <div class="flex items-center gap-3 text-sm">
                    <a href="{{ route('home') }}" target="_blank" class="hidden text-slate-500 hover:text-navy sm:inline">Lihat situs ↗</a>
                    <span class="hidden text-slate-600 sm:inline">{{ auth()->user()->name }} · {{ auth()->user()->role->label() }}</span>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-ghost py-1.5">Keluar</button></form>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-8">
                @if (session('status'))
                    <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-2 text-sm text-green-800" role="status">{{ session('status') }}</div>
                @endif
                @if (session('error'))
                    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-800" role="alert">{{ session('error') }}</div>
                @endif
                {{ $slot }}
            </main>
        </div>
    </div>
    @livewireScripts
</body>
</html>
