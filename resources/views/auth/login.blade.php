<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk · Syahara Studio</title>
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-screen place-items-center bg-surface px-4">
    <div class="w-full max-w-sm">
        <p class="mb-6 text-center text-xl font-extrabold text-navy">SYAHARA <span class="text-brand-green">STUDIO</span></p>
        <form method="POST" action="{{ url('/login') }}" class="card space-y-4">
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
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember"> Ingat saya</label>
            <button class="btn-primary w-full">Masuk</button>
        </form>
        <p class="mt-4 text-center text-sm"><a href="{{ route('home') }}" class="text-slate-500 hover:underline">← Kembali ke situs</a></p>
    </div>
</body>
</html>
