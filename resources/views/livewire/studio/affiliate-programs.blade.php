<div class="grid gap-6 lg:grid-cols-3">
    <x-studio-notice :message="$notice" :type="$noticeType" />
    <form wire:submit="save" class="card space-y-4 self-start">
        <h2 class="font-semibold text-navy">{{ $editingId ? 'Edit program' : 'Program baru' }}</h2>
        <div>
            <label class="label" for="name">Nama program</label>
            <input id="name" wire:model="name" class="input" placeholder="Shopee Affiliate">
            @error('name')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="terms_url">URL syarat &amp; ketentuan</label>
            <input id="terms_url" wire:model="terms_url" class="input" placeholder="https://...">
            @error('terms_url')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="allowed_hosts">Domain yang diizinkan (satu per baris)</label>
            <textarea id="allowed_hosts" wire:model="allowed_hosts" rows="4" class="input font-mono" placeholder="shopee.co.id&#10;*.shopee.co.id&#10;shope.ee"></textarea>
            <p class="mt-1 text-xs text-slate-500">Tautan affiliate hanya boleh mengarah ke domain ini. Pakai <code>*.</code> untuk semua subdomain.</p>
            @error('allowed_hosts')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="status">Status</label>
            <select id="status" wire:model="status" class="input">
                @foreach (\App\Enums\ActiveStatus::cases() as $s)
                    <option value="{{ $s->value }}">{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button class="btn-primary">Simpan</button>
            @if ($editingId)<button type="button" wire:click="cancel" class="btn-ghost">Batal</button>@endif
        </div>
    </form>

    <div class="card overflow-x-auto lg:col-span-2">
        <table class="w-full text-left text-sm">
            <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2">Program</th><th>Domain</th><th>Link</th><th>Status</th><th></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($programs as $program)
                    <tr wire:key="prog-{{ $program->id }}">
                        <td class="py-2 font-medium">{{ $program->name }}</td>
                        <td class="font-mono text-xs">{{ implode(', ', $program->allowed_hosts ?? []) }}</td>
                        <td>{{ $program->links_count }}</td>
                        <td><span class="badge {{ $program->status->value === 'active' ? 'bg-green-100 text-green-800' : 'bg-slate-200 text-slate-600' }}">{{ $program->status->label() }}</span></td>
                        <td class="text-right"><button wire:click="edit('{{ $program->id }}')" class="text-navy hover:underline">Edit</button></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-slate-500">Belum ada program affiliate.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
