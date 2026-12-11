@php
    use App\Http\Controllers\Public\CompareController;

    $max = CompareController::MAX;
    $slugs = $products->pluck('slug');
    $tz = config('syahara.timezone');

    // Baris spesifikasi: nilai per produk + tanda apakah semua nilainya sama.
    $rows = $attributeNames->map(function ($name) use ($products) {
        $values = $products->map(fn ($p) => $p->attributes->firstWhere('attribute_name', $name)?->attribute_value);
        $known = $values->filter(fn ($v) => $v !== null && $v !== '');

        return [
            'name' => $name,
            'values' => $values,
            'same' => $known->count() === $values->count() && $known->map(fn ($v) => mb_strtolower(trim($v)))->unique()->count() === 1,
        ];
    });
    $diffCount = $rows->where('same', false)->count();
@endphp
<x-layouts.public title="Bandingkan Produk" description="Bandingkan spesifikasi dan harga produk berdasarkan data yang tercatat." robots="noindex, follow">
    <div class="mx-auto max-w-6xl px-4 py-10">
        <nav class="text-sm text-slate-500" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-brand-orange">Beranda</a>
            @if ($category)
                / <a href="{{ route('category.show', $category->slug) }}" class="hover:text-brand-orange">{{ $category->name }}</a>
            @endif
            / <span>Bandingkan</span>
        </nav>
        <h1 class="mt-2 display text-4xl leading-[1.05] text-ink md:text-5xl">Bandingkan <span class="marker">Produk</span></h1>

        @if ($products->count() < 2)
            {{-- Keadaan kosong: jelaskan caranya dan beri jalan pintas. --}}
            <p class="mt-3 max-w-2xl text-slate-600">Pilih minimal 2 produk (maksimal {{ $max }}) dari halaman kategori lalu tekan "Bandingkan". Tabel perbandingan hanya memakai data yang tercatat di katalog kami.</p>

            <ol class="mt-8 grid gap-4 sm:grid-cols-3">
                @foreach ([['Buka kategori', 'Pilih jenis produk yang sedang Anda cari.'], ['Centang "Bandingkan"', 'Pilih 2 sampai '.$max.' produk yang ingin diadu.'], ['Lihat tabelnya', 'Harga, sumber harga, dan spesifikasi tampil berdampingan.']] as $i => [$t, $d])
                    <li class="card-sticker flex gap-3 p-4">
                        <span class="display grid h-9 w-9 shrink-0 place-items-center rounded-full border-2 border-ink bg-sun text-lg text-ink">{{ $i + 1 }}</span>
                        <div><p class="font-bold text-ink">{{ $t }}</p><p class="text-sm text-slate-600">{{ $d }}</p></div>
                    </li>
                @endforeach
            </ol>

            @if ($products->count() === 1)
                @php $only = $products->first(); @endphp
                <div class="mt-10 rounded-2xl border-2 border-dashed border-ink/40 bg-paper p-5">
                    <p class="text-sm text-slate-600">Sudah dipilih: <a href="{{ route('product.show', $only->slug) }}" class="font-bold text-ink hover:text-brand-orange">{{ $only->name }}</a>. Tambahkan satu produk lagi:</p>
                    @include('public.partials.compare-suggestions')
                </div>
            @endif

            @if ($categories->isNotEmpty())
                <h2 class="mt-10 display text-2xl text-ink">Mulai dari kategori</h2>
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($categories as $c)
                        <a href="{{ route('category.show', $c->slug) }}" class="rounded-full border-2 border-ink bg-white px-4 py-2 text-sm font-bold text-ink shadow-[2px_2px_0_var(--color-ink)] transition hover:-translate-y-px hover:bg-sun-100">{{ $c->name }}</a>
                    @endforeach
                </div>
            @endif
        @else
            <p class="mt-3 max-w-3xl text-sm text-slate-600">Data di bawah hanya berasal dari katalog kami. Tanda <span class="text-slate-400">—</span> berarti datanya belum kami miliki, bukan berarti fiturnya tidak ada.</p>

            <div x-data="{ beda: false }" class="mt-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm font-semibold text-ink">{{ $products->count() }} produk · {{ $diffCount }} spesifikasi berbeda</p>
                    @if ($rows->isNotEmpty())
                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-full border-2 border-ink bg-white px-3 py-1.5 text-sm font-bold text-ink has-checked:bg-sun">
                            <input type="checkbox" x-model="beda" class="h-4 w-4 accent-ink"> Hanya yang berbeda
                        </label>
                    @endif
                </div>

                <div class="mt-4 overflow-x-auto rounded-2xl border-2 border-ink bg-white shadow-[4px_4px_0_var(--color-ink)]">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b-2 border-ink bg-paper">
                                <th scope="col" class="sticky left-0 z-10 w-24 bg-paper p-3 text-xs font-bold tracking-wide text-slate-500 uppercase sm:w-40"><span class="sr-only">Spesifikasi</span></th>
                                @foreach ($products as $p)
                                    <th scope="col" class="min-w-[9.5rem] p-3 align-top font-normal sm:min-w-[12rem]">
                                        <div class="flex items-start justify-between gap-2">
                                            <a href="{{ route('product.show', $p->slug) }}" class="block aspect-[4/3] w-28 overflow-hidden rounded-lg border-2 border-ink/80 bg-white sm:w-36">
                                                @if ($p->image_url)
                                                    <img src="{{ $p->image_url }}" alt="" loading="lazy" width="240" height="180" class="h-full w-full object-cover">
                                                @else
                                                    <span class="bg-kawung-light grid h-full place-items-center"><x-logo-mark class="h-8 w-8 opacity-30 grayscale" /></span>
                                                @endif
                                            </a>
                                            <a href="{{ CompareController::url($slugs->reject(fn ($s) => $s === $p->slug)) }}"
                                                class="grid h-7 w-7 shrink-0 place-items-center rounded-full border-2 border-ink bg-white text-ink hover:bg-orange-100"
                                                title="Hapus dari perbandingan" aria-label="Hapus {{ $p->name }} dari perbandingan">
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke-linecap="round"/></svg>
                                            </a>
                                        </div>
                                        <a href="{{ route('product.show', $p->slug) }}" class="mt-2 block leading-snug font-bold text-ink hover:text-brand-orange">{{ $p->name }}</a>
                                        @if ($p->brand)<span class="block text-xs text-slate-500">{{ $p->brand->name }}</span>@endif
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-dashed divide-slate-300">
                            <tr>
                                <th scope="row" class="sticky left-0 z-10 bg-white p-3 font-semibold text-slate-600">Harga</th>
                                @foreach ($products as $p)
                                    <td class="p-3 align-top">
                                        @if ($p->latestPrice)
                                            <span class="display block text-lg text-ink">{{ $p->latestPrice->formatted() }}</span>
                                            <span class="stamp mt-1">✓ dicek {{ $p->latestPrice->checked_at->timezone($tz)->translatedFormat('j M Y') }} · {{ $p->latestPrice->source }}</span>
                                        @else
                                            <span class="text-slate-400">Belum ada data</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            @foreach ($rows as $row)
                                <tr @if ($row['same']) x-show="! beda" @else class="bg-sun-100/40" @endif>
                                    <th scope="row" class="sticky left-0 z-10 p-3 align-top font-semibold text-slate-600 {{ $row['same'] ? 'bg-white' : 'bg-[#fff9e6]' }}">
                                        {{ $row['name'] }}
                                        @unless ($row['same'])<span class="mt-0.5 block text-[10px] font-bold tracking-wide text-brand-orange uppercase">berbeda</span>@endunless
                                    </th>
                                    @foreach ($row['values'] as $value)
                                        <td class="p-3 align-top {{ filled($value) ? 'text-ink' : 'text-slate-400' }}">{{ filled($value) ? $value : '—' }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr class="bg-paper">
                                <th scope="row" class="sticky left-0 z-10 bg-paper p-3"><span class="sr-only">Beli</span></th>
                                @foreach ($products as $p)
                                    <td class="p-3 align-top">
                                        @if ($link = $links[$p->id] ?? null)
                                            <a href="{{ route('affiliate.go', $link) }}" rel="sponsored nofollow noopener" target="_blank" class="btn-orange w-full px-3 text-sm">{{ $link->label ?: 'Lihat di '.$link->program->name }}</a>
                                        @else
                                            <a href="{{ route('product.show', $p->slug) }}" class="btn-outline-ink w-full px-3 text-sm">Lihat detail</a>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p class="mt-2 text-xs text-slate-500 sm:hidden">Geser tabel ke samping untuk melihat produk lainnya →</p>
            </div>

            @if ($links->filter()->isNotEmpty())
                <x-affiliate-disclosure class="mt-6" />
            @endif

            @if ($suggestions->isNotEmpty())
                <section class="mt-10">
                    <h2 class="display text-2xl text-ink">Tambahkan pembanding</h2>
                    <p class="mt-1 text-sm text-slate-600">Produk lain {{ $category ? 'dari kategori '.$category->name : '' }} (maksimal {{ $max }} produk dalam satu tabel).</p>
                    @include('public.partials.compare-suggestions')
                </section>
            @endif

            <x-share-buttons :url="CompareController::url($slugs)" :title="'Perbandingan: '.$products->pluck('name')->implode(' vs ')" heading="Bagikan perbandingan ini" class="mt-10" />
        @endif
    </div>
</x-layouts.public>
