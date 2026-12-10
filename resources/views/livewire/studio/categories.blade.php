<div class="grid gap-6 lg:grid-cols-3">
    <x-studio-notice :message="$notice" :type="$noticeType" />
    <form wire:submit="save" class="card space-y-4 self-start">
        <h2 class="font-semibold text-navy">{{ $editingId ? 'Edit kategori' : 'Kategori baru' }}</h2>
        <div>
            <label class="label" for="name">Nama</label>
            <input id="name" wire:model.live.debounce.400ms="name" class="input">
            @error('name')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="slug">Slug (alamat URL)</label>
            <input id="slug" wire:model="slug" class="input font-mono">
            <p class="mt-1 text-xs text-slate-500">/kategori/{{ $slug ?: '...' }}</p>
            @error('slug')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="parent">Induk (opsional)</label>
            <select id="parent" wire:model="parent_id" class="input">
                <option value="">— Tidak ada —</option>
                @foreach ($parents as $parent)
                    <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                @endforeach
            </select>
            @error('parent_id')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="description">Deskripsi</label>
            <textarea id="description" wire:model="description" rows="3" class="input"></textarea>
            @error('description')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="label" for="position">Urutan</label>
                <input id="position" type="number" min="0" wire:model="position" class="input">
            </div>
            <div>
                <label class="label" for="status">Status</label>
                <select id="status" wire:model="status" class="input">
                    @foreach (\App\Enums\ActiveStatus::cases() as $s)
                        <option value="{{ $s->value }}">{{ $s->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="flex gap-2">
            <button class="btn-primary">Simpan</button>
            @if ($editingId)<button type="button" wire:click="cancel" class="btn-ghost">Batal</button>@endif
        </div>
    </form>

    <div class="card overflow-x-auto lg:col-span-2">
        <table class="w-full text-left text-sm">
            <thead class="text-xs uppercase text-slate-500">
                <tr><th class="py-2">Nama</th><th>Induk</th><th>Produk</th><th>Status</th><th></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($categories as $category)
                    <tr wire:key="cat-{{ $category->id }}">
                        <td class="py-2 font-medium">{{ $category->name }}<div class="font-mono text-xs text-slate-400">{{ $category->slug }}</div></td>
                        <td>{{ $category->parent?->name ?? '—' }}</td>
                        <td>{{ $category->products_count }}</td>
                        <td><span class="badge {{ $category->status->value === 'active' ? 'bg-green-100 text-green-800' : 'bg-slate-200 text-slate-600' }}">{{ $category->status->label() }}</span></td>
                        <td class="space-x-2 text-right whitespace-nowrap">
                            <button wire:click="edit('{{ $category->id }}')" class="text-navy hover:underline">Edit</button>
                            <button wire:click="toggleStatus('{{ $category->id }}')"
                                wire:confirm="{{ $category->status->value === 'active' ? 'Nonaktifkan kategori ini? Halamannya tidak akan tampil di website.' : 'Aktifkan kembali kategori ini?' }}"
                                class="text-slate-500 hover:underline">{{ $category->status->value === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-slate-500">Belum ada kategori.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
