<x-layouts.public title="Bandingkan Produk" description="Bandingkan spesifikasi dan harga produk berdasarkan data yang tercatat." robots="noindex, follow">
    <div class="mx-auto max-w-6xl px-4 py-10">
        <h1 class="display text-4xl leading-[1.05] text-ink md:text-5xl">Bandingkan Produk</h1>

        @if ($products->count() < 2)
            <p class="mt-4 text-slate-600">Pilih minimal 2 produk (maksimal {{ \App\Http\Controllers\Public\CompareController::MAX }}) dari halaman kategori lalu tekan "Bandingkan".</p>
        @else
            <p class="mt-2 text-sm text-slate-500">Data di bawah hanya berasal dari katalog kami. Kolom kosong berarti datanya belum kami miliki, bukan berarti fiturnya tidak ada.</p>
            <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200">
                <table class="w-full min-w-[40rem] text-left text-sm">
                    <thead class="bg-paper">
                        <tr>
                            <th class="w-48 p-3"></th>
                            @foreach ($products as $p)
                                <th class="p-3 align-top">
                                    <a href="{{ route('product.show', $p->slug) }}" class="font-semibold text-ink hover:text-brand-orange">{{ $p->name }}</a>
                                    @if ($p->brand)<div class="text-xs font-normal text-slate-500">{{ $p->brand->name }}</div>@endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr>
                            <th class="p-3 font-medium text-slate-600">Harga</th>
                            @foreach ($products as $p)
                                <td class="p-3">
                                    @if ($p->latestPrice)
                                        <span class="font-bold text-ink">{{ $p->latestPrice->formatted() }}</span>
                                        <span class="block text-xs text-slate-500">dicek {{ $p->latestPrice->checked_at->timezone(config('syahara.timezone'))->translatedFormat('j M Y') }} · {{ $p->latestPrice->source }}</span>
                                    @else
                                        <span class="text-slate-400">Belum ada data</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                        @foreach ($attributeNames as $name)
                            <tr>
                                <th class="p-3 font-medium text-slate-600">{{ $name }}</th>
                                @foreach ($products as $p)
                                    <td class="p-3">{{ $p->attributes->firstWhere('attribute_name', $name)?->attribute_value ?? '—' }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                        <tr>
                            <th class="p-3"></th>
                            @foreach ($products as $p)
                                <td class="p-3">
                                    @if ($link = $links[$p->id] ?? null)
                                        <a href="{{ route('affiliate.go', $link) }}" rel="sponsored nofollow noopener" target="_blank" class="btn-orange w-full">{{ $link->label ?: 'Lihat di '.$link->program->name }}</a>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
            @if ($links->filter()->isNotEmpty())
                <x-affiliate-disclosure class="mt-4" />
            @endif
        @endif
    </div>
</x-layouts.public>
