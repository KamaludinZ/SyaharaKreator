<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\SecurityHeaders;
use App\Models\Redirect;
use App\Models\SecurityEvent;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['active' => EnsureActiveUser::class]);
        $middleware->redirectUsersTo(fn () => route('studio.dashboard'));
        // Aplikasi hanya bisa dicapai lewat proxy Coolify (Traefik/Caddy) karena compose tidak membuka port ke host,
        // jadi '*' aman. Bisa dipersempit dengan TRUSTED_PROXIES=10.0.0.0/8,172.16.0.0/12 (dipisah koma).
        $proxies = (string) env('TRUSTED_PROXIES', '*');
        $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Sebelum menampilkan 404, cek apakah alamat ini sudah dipindah (redirect 301).
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! in_array($request->method(), ['GET', 'HEAD'], true) || $request->is('studio*', 'livewire*')) {
                return null;
            }

            $redirect = Redirect::where('old_path', Redirect::normalize($request->path()))->first();

            if (! $redirect) {
                return null;
            }

            $redirect->increment('hits');

            // new_path selalu path internal ("/..."), jadi tidak bisa mengalihkan ke situs lain.
            return redirect(url($redirect->new_path), $redirect->status_code);
        });

        // Catat setiap akses yang ditolak (403) untuk Monitoring Keamanan. Halaman error tetap tampil seperti biasa.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() === 403) {
                SecurityEvent::record(SecurityEvent::ACCESS_DENIED, $request, $request->user()?->email);
            }

            return null;
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
