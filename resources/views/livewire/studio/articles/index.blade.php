<div class="space-y-4">
    @if ($reviewCount > 0)
        @can('publish-articles')
            <div class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-2 text-sm text-blue-900">
                Ada <strong>{{ $reviewCount }}</strong> artikel menunggu review Anda.
                <button wire:click="$set('status', 'review')" class="underline">Tampilkan</button>
            </div>
        @endcan
    @endif

    <div class="flex flex-wrap items-end gap-3">
        <div class="min-w-48 flex-1">
            <label class="label" for="search">Cari</label>
            <input id="search" wire:model.live.debounce.400ms="search" class="input" placeholder="Judul artikel...">
        </div>
        <div>
            <label class="label" for="status">Status</label>
            <select id="status" wire:model.live="status" class="input">
                <option value="">Semua</option>
                @foreach ($statuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
            </select>
        </div>
        <a href="{{ route('studio.articles.create') }}" wire:navigate class="btn-green">+ Artikel baru</a>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-xs uppercase text-slate-500">
                <tr><th class="py-2">Judul</th><th>Jenis</th><th>Penulis</th><th>Diubah</th><th>Status</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($articles as $article)
                    <tr wire:key="a-{{ $article->id }}">
                        <td class="py-2">
                            <a href="{{ route('studio.articles.edit', $article) }}" wire:navigate class="font-medium text-navy hover:underline">{{ $article->title }}</a>
                            <div class="text-xs text-slate-400">{{ $article->category?->name }}</div>
                        </td>
                        <td>{{ $article->type->label() }}</td>
                        <td>{{ $article->author?->name ?? '—' }}</td>
                        <td>{{ $article->updated_at->timezone(config('syahara.timezone'))->format('d/m/Y H:i') }}</td>
                        <td>
                            <span class="badge {{ $article->status->badgeClass() }}">{{ $article->isScheduled() ? 'Terjadwal' : $article->status->label() }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-slate-500">Belum ada artikel.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $articles->links() }}</div>
    </div>
</div>
