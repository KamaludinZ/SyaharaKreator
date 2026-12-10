<div class="space-y-6">
    <x-studio-notice :message="$notice" :type="$noticeType" />

    <div class="grid gap-6 lg:grid-cols-3">
        <form wire:submit="create" class="card space-y-3 self-start">
            <h2 class="font-semibold text-navy">Tambah anggota tim</h2>
            <div><label class="label" for="u-name">Nama</label><input id="u-name" wire:model="name" class="input">@error('name')<p class="field-error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="u-email">Email</label><input id="u-email" type="email" wire:model="email" class="input">@error('email')<p class="field-error">{{ $message }}</p>@enderror</div>
            <div>
                <label class="label" for="u-role">Peran</label>
                <select id="u-role" wire:model="role" class="input">@foreach ($roles as $r)<option value="{{ $r->value }}">{{ $r->label() }}</option>@endforeach</select>
                @error('role')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div><label class="label" for="u-pass">Kata sandi awal (min. 12 karakter)</label><input id="u-pass" type="password" wire:model="password" class="input" autocomplete="new-password">@error('password')<p class="field-error">{{ $message }}</p>@enderror</div>
            <button class="btn btn-primary w-full">Buat akun</button>
            <p class="text-xs text-slate-500">Editor: menulis artikel & memakai AI. Admin: + katalog, affiliate, menerbitkan, pengaturan. Owner: + kelola pengguna.</p>
        </form>

        <div class="card overflow-x-auto lg:col-span-2">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2">Nama</th><th>Email</th><th>Peran</th><th>Status</th><th></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($users as $u)
                        <tr wire:key="u-{{ $u->id }}">
                            <td class="py-2 font-medium">{{ $u->name }} @if ($u->is(auth()->user()))<span class="text-xs text-slate-400">(Anda)</span>@endif</td>
                            <td>{{ $u->email }}</td>
                            <td>
                                <select wire:change="changeRole('{{ $u->id }}', $event.target.value)" class="input py-1" aria-label="Peran {{ $u->name }}">
                                    @foreach ($roles as $r)<option value="{{ $r->value }}" @selected($u->role === $r)>{{ $r->label() }}</option>@endforeach
                                </select>
                            </td>
                            <td><span class="badge {{ $u->isActive() ? 'bg-green-100 text-green-800' : 'bg-slate-200 text-slate-600' }}">{{ $u->status->label() }}</span></td>
                            <td class="text-right">
                                @unless ($u->is(auth()->user()))
                                    <button wire:click="toggleStatus('{{ $u->id }}')" wire:confirm="{{ $u->isActive() ? 'Nonaktifkan akun ini? Pengguna langsung tidak bisa masuk.' : 'Aktifkan kembali akun ini?' }}" class="text-navy hover:underline">{{ $u->isActive() ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
