<div class="space-y-6">
    <x-studio-notice :message="$notice" :type="$noticeType" />

    <form wire:submit="save" class="card flex flex-wrap items-end gap-3">
        <div class="flex-1">
            <label class="label" for="uploads">Unggah gambar (JPG, PNG, WebP, GIF · maks 5 MB · maks 10 file)</label>
            <input id="uploads" type="file" wire:model="uploads" multiple accept="image/jpeg,image/png,image/webp,image/gif" class="input">
            <div wire:loading wire:target="uploads" class="mt-1 text-xs text-slate-500">Mengunggah...</div>
            @error('uploads')<p class="field-error">{{ $message }}</p>@enderror
            @error('uploads.*')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <button class="btn-primary" wire:loading.attr="disabled">Simpan ke library</button>
        <p class="w-full text-xs text-slate-500">Pastikan Anda berhak memakai gambar (milik sendiri, berlisensi, atau diizinkan pemiliknya).</p>
    </form>

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
        @forelse ($items as $m)
            <figure class="card p-2" wire:key="m-{{ $m->id }}">
                <img src="{{ $m->url() }}" alt="{{ $m->alt_text }}" loading="lazy" class="aspect-square w-full rounded-lg bg-surface object-cover">
                <figcaption class="mt-2 space-y-1 text-xs">
                    <p class="truncate font-medium" title="{{ $m->original_name }}">{{ $m->original_name }}</p>
                    <p class="text-slate-500">{{ $m->width }}×{{ $m->height }} · {{ $m->humanSize() }}</p>
                    @if ($editingId === $m->id)
                        <form wire:submit="saveAlt" class="space-y-1">
                            <input wire:model="alt_text" class="input py-1 text-xs" placeholder="Deskripsi gambar" autofocus>
                            <button class="btn-primary w-full py-1 text-xs">Simpan</button>
                        </form>
                    @else
                        <p @class(['text-slate-600' => $m->alt_text, 'text-red-600' => ! $m->alt_text])>{{ $m->alt_text ?: 'Alt text kosong' }}</p>
                        <div class="flex justify-between">
                            <button wire:click="edit('{{ $m->id }}')" class="text-navy hover:underline">Edit alt</button>
                            <button wire:click="delete('{{ $m->id }}')" wire:confirm="Hapus gambar ini secara permanen?" class="text-red-600 hover:underline">Hapus</button>
                        </div>
                    @endif
                </figcaption>
            </figure>
        @empty
            <p class="col-span-full text-slate-500">Belum ada media.</p>
        @endforelse
    </div>
    {{ $items->links() }}
</div>
