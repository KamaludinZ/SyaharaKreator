<?php

// Ukur waktu respons & jumlah query halaman penting. Pakai data PerformanceSeeder.
// Jalankan: php scripts/bench.php $(pwd)
// Usage: php bench.php <app_dir>
$dir = $argv[1];
require $dir.'/vendor/autoload.php';
$app = require $dir.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

$owner = User::where('email', 'perf-owner@example.test')->first();
$prod = DB::table('products')->where('status', 'published')->value('slug');
$art = DB::table('articles')->value('slug');
$cat = DB::table('categories')->where('slug', 'perf-kategori-1')->value('slug');
$p2 = DB::table('products')->where('status', 'published')->skip(5)->value('slug');
$urls = [
    ['/', false], ['/kategori/'.$cat, false], ['/kategori/'.$cat.'?page=5', false], ['/produk/'.$prod, false],
    ['/artikel', false], ['/artikel?page=50', false], ['/artikel/'.$art, false], ['/sitemap.xml', false],
    ['/bandingkan?p[]='.$prod.'&p[]='.$p2, false],
    ['/studio', true], ['/studio/produk', true], ['/studio/produk?page=100', true], ['/studio/artikel', true],
    ['/studio/affiliate', true], ['/studio/affiliate?onlyStale=1', true], ['/studio/analytics?hari=90', true],
    ['/studio/ai', true], ['/studio/riset', true], ['/studio/media', true],
];
printf("%-45s %6s %8s %8s\n", 'URL', 'status', 'queries', 'ms');
foreach ($urls as [$url, $auth]) {
    $best = INF;
    $q = 0;
    $status = 0;
    for ($r = 0; $r < 3; $r++) {
        $app['auth']->forgetGuards();
        if ($auth) {
            $app['auth']->guard('web')->setUser($owner);
        }
        DB::flushQueryLog();
        DB::enableQueryLog();
        $t = microtime(true);
        $req = Request::create($url, 'GET');
        $res = $kernel->handle($req);
        $ms = (microtime(true) - $t) * 1000;
        $q = count(DB::getQueryLog());
        $status = $res->getStatusCode();
        $kernel->terminate($req, $res);
        $best = min($best, $ms);
    }
    printf("%-45s %6d %8d %8.0f\n", substr($url, 0, 45), $status, $q, $best);
}
