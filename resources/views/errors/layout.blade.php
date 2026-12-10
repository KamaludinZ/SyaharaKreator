{{-- Halaman error mandiri: tidak memakai database, agar tetap tampil saat database bermasalah. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <style>
        body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#f6f8fb;color:#1e293b;display:grid;min-height:100vh;place-items:center}
        main{max-width:32rem;padding:2rem;text-align:center}
        .code{font-size:4rem;font-weight:800;color:#0b2545;margin:0}
        h1{font-size:1.4rem;margin:.5rem 0}
        p{color:#475569;line-height:1.6}
        a{display:inline-block;margin-top:1rem;background:#0b2545;color:#fff;padding:.6rem 1.2rem;border-radius:.5rem;text-decoration:none}
    </style>
</head>
<body>
<main>
    <p class="code">@yield('code')</p>
    <h1>@yield('title')</h1>
    <p>@yield('message')</p>
    <a href="{{ url('/') }}">Kembali ke beranda</a>
</main>
</body>
</html>
