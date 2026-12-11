<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk · Syahara Studio</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css'])
</head>
<body class="relative grid min-h-screen place-items-center overflow-hidden bg-paper px-4 py-10 text-ink">
    <div class="rays pointer-events-none absolute top-1/2 left-1/2 h-[900px] w-[900px] -translate-x-1/2 -translate-y-1/2" aria-hidden="true"></div>
    <div class="relative w-full max-w-sm">
        <img src="{{ asset('images/syahara-maskot-320.webp') }}" alt="SYAHARA KREATOR" width="160" height="160" class="mx-auto h-36 w-36">
        <p class="display mt-2 mb-6 text-center text-2xl uppercase">Syahara <span class="text-brand-orange">Studio</span></p>
        <form method="POST" action="{{ url('/login') }}" class="space-y-4 rounded-2xl border-2 border-ink bg-white p-6 shadow-[5px_5px_0_var(--color-ink)]">
            @csrf
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input">
                @error('email')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="label">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="accent-brand-orange"> Ingat saya</label>
            <button class="btn-orange w-full py-2.5 text-base">Masuk</button>
        </form>
        <p class="mt-4 text-center text-sm"><a href="{{ route('home') }}" class="font-semibold text-slate-600 hover:text-brand-orange">← Kembali ke situs</a></p>
    </div>
</body>
</html>
