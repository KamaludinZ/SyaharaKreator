<div class="grid gap-6 lg:grid-cols-3">
    <x-studio-notice :message="$notice" :type="$noticeType" />
    <form wire:submit="save" class="card space-y-4 self-start">
        <h2 class="font-semibold text-navy">{{ $editingId ? 'Edit brand' : 'Brand baru' }}</h2>
        <div>
            <label class="label" for="name">Nama</label>
            <input id="name" wire:model.live.debounce.400ms="name" class="input">
            @error('name')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="slug">Slug</label>
            <input id="slug" wire:model="slug" class="input font-mono">
            @error('slug')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="description">Deskripsi</label>
            <textarea id="description" wire:model="description" rows="3" class="input"></textarea>
        </div>
        <div class="flex gap-2">
            <button class="btn-primary">Simpan</button>
            @if ($editingId)<button type="button" wire:click="cancel" class="btn-ghost">Batal</button>@endif
        </div>
    </form>

    <div class="card overflow-x-auto lg:col-span-2">
        <table class="w-full text-left text-sm">
            <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2">Nama</th><th>Produk</th><th></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($brands as $brand)
                    <tr wire:key="brand-{{ $brand->id }}">
                        <td class="py-2 font-medium">{{ $brand->name }}</td>
                        <td>{{ $brand->products_count }}</td>
                        <td class="space-x-2 text-right">
                            <button wire:click="edit('{{ $brand->id }}')" class="text-navy hover:underline">Edit</button>
                            <button wire:click="delete('{{ $brand->id }}')" wire:confirm="Hapus brand {{ $brand->name }}?" class="text-red-600 hover:underline">Hapus</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-6 text-center text-slate-500">Belum ada brand.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
