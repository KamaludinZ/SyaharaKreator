{{-- Kartu kecil "tambahkan ke perbandingan". Butuh: $suggestions, $products. --}}
@php $current = $products->pluck('slug'); @endphp
@if ($suggestions->isNotEmpty())
    <ul class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($suggestions as $s)
            <li class="flex items-center gap-3 rounded-xl border-2 border-ink bg-white p-3">
                <div class="min-w-0 flex-1">
                    <a href="{{ route('product.show', $s->slug) }}" class="line-clamp-2 text-sm leading-snug font-bold text-ink hover:text-brand-orange">{{ $s->name }}</a>
                    @if ($s->latestPrice)
                        <p class="mt-0.5 text-xs text-slate-500">{{ $s->latestPrice->formatted() }} · dicek {{ $s->latestPrice->checked_at->timezone(config('syahara.timezone'))->translatedFormat('j M Y') }}</p>
                    @endif
                </div>
                <a href="{{ \App\Http\Controllers\Public\CompareController::url($current->concat([$s->slug])) }}"
                    class="shrink-0 rounded-full border-2 border-ink bg-sun px-3 py-1 text-xs font-bold text-ink shadow-[2px_2px_0_var(--color-ink)] hover:-translate-y-px"
                    aria-label="Tambahkan {{ $s->name }} ke perbandingan">+ Tambah</a>
            </li>
        @endforeach
    </ul>
@else
    <p class="mt-3 text-sm text-slate-500">Belum ada produk lain di kategori ini.</p>
@endif
