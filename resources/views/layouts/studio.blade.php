<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) ? $title.' · ' : '' }}Syahara Studio</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-surface text-ink antialiased" x-data="{ nav: false }">
    @php
        // Ikon garis sederhana (path SVG 24x24).
        $i = [
            'home' => 'M3 11.5 12 4l9 7.5M5.5 9.5V20h13V9.5',
            'doc' => 'M7 3.5h7l4 4V20.5H7zM14 3.5V8h4M9.5 12.5h6M9.5 16h6',
            'cal' => 'M4.5 6.5h15v14h-15zM4.5 10.5h15M8.5 4v4M15.5 4v4',
            'img' => 'M4 5h16v14H4zM4 16l4.5-4.5 4 4 3-3L20 17M15.5 9.5h.01',
            'flask' => 'M10 3.5h4M10.5 3.5v6L5 19.5h14l-5.5-10v-6',
            'spark' => 'M12 3.5l1.8 5.2 5.2 1.8-5.2 1.8L12 17.5l-1.8-5.2L5 10.5l5.2-1.8zM18.5 16l.8 2.2 2.2.8-2.2.8-.8 2.2-.8-2.2-2.2-.8 2.2-.8z',
            'box' => 'M4 7.5 12 3.5l8 4v9l-8 4-8-4zM4 7.5l8 4 8-4M12 11.5v9',
            'target' => 'M12 20.5a8.5 8.5 0 1 0 0-17 8.5 8.5 0 0 0 0 17zM12 16a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM12 12h.01',
            'grid' => 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z',
            'tag' => 'M3.5 12.5V4h8.5l8.5 8.5-8.5 8.5zM8 8.5h.01',
            'link' => 'M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1',
            'store' => 'M4 9.5 5.5 4h13L20 9.5M4 9.5h16M4 9.5a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0 2.7 2.7 0 0 0 5.3 0M5.5 12v8.5h13V12',
            'chart' => 'M4 20h16M7 16.5v-5M12 16.5V7M17 16.5v-8',
            'gear' => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19 12l1.5-1-1.5-3-1.8.3-1.3-1.3L16.2 5l-3-1.5-1.2 1.4h-1.9L9 3.5 6 5l.3 1.8L5 8.1l-1.8-.3L2 10.5 3.5 12 2 13.5 3.2 16.2l1.8-.3 1.3 1.3L6 19l3 1.5 1.1-1.4h1.9l1.2 1.4 3-1.5-.3-1.8 1.3-1.3 1.8.3 1.5-3z',
            'pulse' => 'M3 12h4l2.5-6 4 12 2.5-6H21',
            'archive' => 'M3.5 4.5h17v4h-17zM5 8.5v11h14v-11M10 12.5h4',
            'users' => 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM2.5 20a6.5 6.5 0 0 1 13 0M16 4.3a3.5 3.5 0 0 1 0 6.4M18 14.5a6.5 6.5 0 0 1 3.5 5.5',
        ];
        $groups = [
            // [judul grup, [[label, route, hak akses, pola route aktif, ikon], ...]]
            [null, [['Overview', 'studio.dashboard', null, 'studio.dashboard', 'home']]],
            ['Konten', [
                ['Artikel', 'studio.articles.index', 'manage-content', 'studio.articles.*', 'doc'],
                ['Kalender Konten', 'studio.calendar', 'manage-content', 'studio.calendar', 'cal'],
                ['Media Library', 'studio.media', 'manage-content', 'studio.media', 'img'],
                ['Research Center', 'studio.research', 'manage-content', 'studio.research', 'flask'],
                ['AI Creator Studio', 'studio.ai', 'manage-content', 'studio.ai', 'spark'],
            ]],
            ['Katalog', [
                ['Produk', 'studio.products.index', 'manage-catalog', 'studio.products.*', 'box'],
                ['Peluang Produk', 'studio.opportunities', 'manage-catalog', 'studio.opportunities', 'target'],
                ['Kategori', 'studio.categories', 'manage-catalog', 'studio.categories', 'grid'],
                ['Brand', 'studio.brands', 'manage-catalog', 'studio.brands', 'tag'],
            ]],
            ['Affiliate', [
                ['Kelola Affiliate', 'studio.affiliate', 'manage-catalog', 'studio.affiliate', 'link'],
                ['Program Affiliate', 'studio.programs', 'manage-catalog', 'studio.programs', 'store'],
            ]],
            ['Sistem', [
                ['Analytics', 'studio.analytics', 'manage-settings', 'studio.analytics', 'chart'],
                ['Pengaturan', 'studio.settings', 'manage-settings', 'studio.settings', 'gear'],
                ['Monitoring', 'studio.monitoring', 'manage-settings', 'studio.monitoring', 'pulse'],
                ['Backup & Restore', 'studio.backups', 'manage-users', 'studio.backups', 'archive'],
                ['Pengguna', 'studio.users', 'manage-users', 'studio.users', 'users'],
            ]],
        ];
        $user = auth()->user();
        $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    @endphp

    <div class="flex min-h-screen">
        <aside class="fixed inset-y-0 left-0 z-30 flex w-64 -translate-x-full flex-col overflow-y-auto bg-ink text-slate-300 transition md:sticky md:top-0 md:h-screen md:translate-x-0"
            :class="nav && 'translate-x-0'">
            <a href="{{ route('studio.dashboard') }}" wire:navigate class="flex items-center gap-2.5 px-5 pt-5 pb-4">
                <x-logo-mark />
                <span class="leading-none">
                    <span class="display block text-[17px] text-white uppercase">Syahara <span class="text-brand-orange">Studio</span></span>
                    <span class="mt-1 block text-[10px] font-semibold tracking-[0.16em] text-slate-500 uppercase">Ruang kerja kreator</span>
                </span>
            </a>
            <nav class="flex-1 space-y-4 px-3 pb-6 text-sm" aria-label="Menu Studio">
                @foreach ($groups as [$heading, $items])
                    @php($visible = array_filter($items, fn ($m) => ! $m[2] || $user->can($m[2])))
                    @if ($visible)
                        <div>
                            @if ($heading)
                                <p class="px-3 pb-1.5 text-[10px] font-bold tracking-[0.16em] text-slate-500 uppercase">{{ $heading }}</p>
                            @endif
                            <div class="space-y-0.5">
                                @foreach ($visible as [$label, $route, $ability, $pattern, $icon])
                                    @php($active = request()->routeIs($pattern))
                                    <a href="{{ route($route) }}" wire:navigate @if ($active) aria-current="page" @endif
                                        @class([
                                            'relative flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition',
                                            'bg-white/10 text-white before:absolute before:inset-y-1.5 before:-left-3 before:w-1 before:rounded-r-full before:bg-brand-orange' => $active,
                                            'hover:bg-white/5 hover:text-white' => ! $active,
                                        ])>
                                        <svg @class(['h-[18px] w-[18px] shrink-0', 'text-sun' => $active, 'text-slate-500' => ! $active]) fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $i[$icon] }}"/></svg>
                                        {{ $label }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </nav>
            <div class="m-3 rounded-xl border border-dashed border-white/15 p-3 text-[11px] leading-relaxed text-slate-400">
                <span class="font-bold text-sun">Ingat:</span> AI hanya membuat draf. Terbit selalu lewat persetujuan owner/admin.
            </div>
        </aside>
        <div x-show="nav" x-cloak class="fixed inset-0 z-20 bg-ink/50 md:hidden" @click="nav = false"></div>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-slate-200 bg-white/90 px-4 py-3 backdrop-blur md:px-8">
                <div class="flex min-w-0 items-center gap-2">
                    <button class="-ml-1 rounded-lg p-1.5 text-ink md:hidden" @click="nav = true" aria-label="Buka menu">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h10" stroke-linecap="round"/></svg>
                    </button>
                    <h1 class="display truncate text-xl text-ink">{{ $title ?? 'Studio' }}</h1>
                </div>
                <div class="flex items-center gap-3 text-sm">
                    <a href="{{ route('home') }}" target="_blank" class="hidden font-semibold text-slate-500 hover:text-brand-orange lg:inline">Lihat situs ↗</a>
                    <span class="hidden items-center gap-2 sm:flex">
                        <span class="grid h-8 w-8 place-items-center rounded-full border-2 border-ink bg-sun text-xs font-extrabold text-ink" aria-hidden="true">{{ $initials }}</span>
                        <span class="leading-tight"><span class="block font-semibold text-ink">{{ $user->name }}</span><span class="block text-xs text-slate-500">{{ $user->role->label() }}</span></span>
                    </span>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-ghost py-1.5">Keluar</button></form>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-8">
                @if (session('status'))
                    <div class="mb-4 rounded-xl border-2 border-green-600/30 bg-green-50 px-4 py-2.5 text-sm font-medium text-green-800" role="status">{{ session('status') }}</div>
                @endif
                @if (session('error'))
                    <div class="mb-4 rounded-xl border-2 border-red-600/30 bg-red-50 px-4 py-2.5 text-sm font-medium text-red-800" role="alert">{{ session('error') }}</div>
                @endif
                {{ $slot }}
            </main>
        </div>
    </div>
    @livewireScripts
</body>
</html>
