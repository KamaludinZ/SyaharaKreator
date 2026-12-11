const { chromium } = require('playwright');
// Jalankan: php artisan serve --port=8098, lalu: node tests/e2e/smoke.js
// Butuh data dari DemoSeeder + PerformanceSeeder (server uji, BUKAN production).
// Captcha login tidak bisa dibaca robot: jalankan server uji dengan CAPTCHA_ENABLED=false.
const BASE = process.env.BASE_URL || 'http://127.0.0.1:8098';
const results = [];
const STAMP = Date.now().toString(36);
const ok = (name, cond, extra='') => { results.push(`${cond ? 'LULUS' : 'GAGAL'}  ${name}${extra ? ' — ' + extra : ''}`); };
(async () => {
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 } });
  const page = await ctx.newPage();
  const errors = [];
  page.on('pageerror', e => errors.push(e.message));
  page.on('console', m => { if (m.type() === 'error' && !/status of 403/.test(m.text())) errors.push(m.text()); });

  // Publik
  for (const [path, text] of [['/', 'SYAHARA'], ['/kategori/perf-kategori-2', 'Kategori 2'], ['/produk/perf-produk-1', 'Produk 1'], ['/artikel', 'Artikel'], ['/artikel/perf-artikel-1', 'Artikel 1'], ['/tentang', 'Tentang'], ['/kebijakan-privasi', 'Privasi']]) {
    const r = await page.goto(BASE + path); ok(`Publik ${path}`, r.status() === 200 && (await page.content()).includes(text), `HTTP ${r.status()}`);
  }
  // Bandingkan dari kategori
  await page.goto(BASE + '/kategori/perf-kategori-2');
  const boxes = page.locator('input[name="p[]"]');
  await boxes.nth(0).check(); await boxes.nth(1).check();
  await page.getByRole('button', { name: /Bandingkan 2 produk/ }).click();
  await page.waitForURL(/bandingkan/);
  ok('Bandingkan 2 produk dari halaman kategori', (await page.locator('table th').count()) > 2);
  await page.screenshot({ path: '/tmp/syahara-bandingkan.png', fullPage: false });

  // Login owner
  await page.goto(BASE + '/login');
  await page.fill('input[name=email]', 'owner@example.test');
  await page.fill('input[name=password]', 'password-demo-123');
  await page.getByRole('button', { name: 'Masuk' }).click();
  await page.waitForURL(/studio/);
  ok('Login owner', page.url().includes('/studio'));

  for (const path of ['/studio', '/studio/artikel', '/studio/media', '/studio/riset', '/studio/ai', '/studio/produk', '/studio/kategori', '/studio/brand', '/studio/affiliate', '/studio/program-affiliate', '/studio/analytics', '/studio/pengaturan', '/studio/pengguna']) {
    const r = await page.goto(BASE + path); ok(`Studio ${path}`, r.status() === 200, `HTTP ${r.status()}`);
  }

  // Kategori baru
  await page.goto(BASE + '/studio/kategori');
  await page.fill('#name', 'Kategori Uji E2E ' + STAMP);
  await page.waitForTimeout(600);
  await page.getByRole('button', { name: 'Simpan', exact: true }).click();
  await page.waitForTimeout(1000);
  ok('Buat kategori', (await page.content()).includes('Kategori Uji E2E ' + STAMP));

  // Artikel baru → ajukan → terbit
  await page.goto(BASE + '/studio/artikel/baru');
  await page.fill('#title', 'Artikel Uji E2E ' + STAMP);
  await page.waitForTimeout(700);
  await page.fill('#body', '## Pembuka\n\n' + 'Isi artikel uji yang cukup panjang untuk lolos syarat minimal. '.repeat(3));
  await page.waitForTimeout(1300);
  await page.getByRole('button', { name: 'Simpan', exact: true }).click();
  await page.waitForURL(/edit/, { timeout: 10000 }).catch(() => {});
  ok('Simpan draf artikel', page.url().includes('/edit'));
  const sub = page.getByRole('button', { name: /Ajukan review/ });
  if (await sub.count()) { await sub.first().click(); await page.waitForTimeout(800); }
  page.on('dialog', d => d.accept());
  const pub = page.getByRole('button', { name: /Setujui/ });
  if (await pub.count()) { await pub.first().click(); await page.waitForTimeout(1200); }
  const r = await page.goto(BASE + '/artikel/artikel-uji-e2e-' + STAMP);
  ok('Artikel terbit tampil di website', r.status() === 200, `HTTP ${r.status()}`);

  // Research
  await page.goto(BASE + '/studio/riset');
  await page.fill('input[wire\\:model="name"]', 'Riset E2E ' + STAMP);
  await page.getByRole('button', { name: 'Buat proyek' }).click();
  await page.waitForTimeout(800);
  await page.fill('input[wire\\:model="keyword"]', 'keyboard mekanik');
  await page.fill('input[wire\\:model="search_volume"]', '500');
  await page.getByRole('button', { name: 'Tambah', exact: true }).click();
  await page.waitForTimeout(800);
  ok('Research: volume tanpa sumber ditolak', (await page.content()).includes('wajib disertai sumber'));
  await page.fill('input[wire\\:model="source"]', 'Google Search Console');
  await page.fill('input[wire\\:model="measured_at"]', '2026-12-01');
  await page.getByRole('button', { name: 'Tambah', exact: true }).click();
  await page.waitForTimeout(800);
  ok('Research: keyword dengan sumber tersimpan', (await page.content()).includes('Keyword ditambahkan'));

  // AI page tanpa API key
  await page.goto(BASE + '/studio/ai');
  ok('AI Studio: provider tanpa API key ditandai', (await page.content()).includes('API key belum diisi'));
  await page.screenshot({ path: '/tmp/syahara-ai.png' });
  await page.goto(BASE + '/studio/analytics?hari=90');
  await page.screenshot({ path: '/tmp/syahara-analytics.png' });
  await page.goto(BASE + '/studio');
  await page.screenshot({ path: '/tmp/syahara-dashboard.png' });

  // Logout → editor
  await ctx.clearCookies();
  await page.goto(BASE + '/login');
  await page.fill('input[name=email]', 'editor@example.test');
  await page.fill('input[name=password]', 'password-demo-123');
  await page.getByRole('button', { name: 'Masuk' }).click();
  await page.waitForURL(/studio/);
  const nav = await page.locator('nav[aria-label="Menu Studio"]').innerText();
  ok('Editor: menu Produk/Pengaturan/Pengguna tersembunyi', !/Produk|Pengaturan|Pengguna|Analytics/.test(nav), nav.replace(/\n/g, ', '));
  for (const path of ['/studio/produk', '/studio/pengaturan', '/studio/pengguna', '/studio/analytics']) {
    const rr = await page.goto(BASE + path); ok(`Editor ditolak di ${path}`, rr.status() === 403, `HTTP ${rr.status()}`);
  }

  // Mobile
  const m = await browser.newPage({ viewport: { width: 390, height: 844 } });
  await m.goto(BASE + '/'); await m.screenshot({ path: '/tmp/syahara-mobile-home.png' });
  const overflow = await m.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
  ok('Beranda ponsel tanpa geser horizontal', !overflow);

  ok('Tidak ada error JavaScript', errors.length === 0, errors.slice(0, 3).join(' | '));
  console.log(results.join('\n'));
  await browser.close();
})().catch(e => { console.log(results.join('\n')); console.error('FATAL', e.message); process.exit(1); });
