<div class="space-y-6">
    <div class="card text-sm text-slate-600">
        <p><strong>Skor peluang (0–100)</strong> hanya dihitung dari data Anda sendiri:
            <strong>Minat</strong> (maks 40, dari klik affiliate 30 hari) +
            <strong>Celah konten</strong> (maks 20, diminati tapi belum dibahas artikel) +
            <strong>Kesiapan</strong> (maks 40: link aktif, harga baru dicek, spesifikasi, gambar, sumber, ringkasan).</p>
        <p class="mt-1 text-xs text-slate-500">Skor ini alat bantu prioritas, bukan perkiraan penjualan. Produk tanpa klik tetap punya skor kesiapan.</p>
    </div>

    <div class="flex items-center gap-2">
        <label class="text-sm text-slate-600" for="cat">Kategori</label>
        <select id="cat" wire:model.live="categoryId" class="input w-auto">
            <option value="">Semua</option>
            @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
        </select>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-xs uppercase text-slate-500">
                <tr><th class="py-2">Produk</th><th class="text-right">Skor</th><th class="text-right">Minat</th><th class="text-right">Celah</th><th class="text-right">Siap</th><th class="text-right">Klik 30h</th><th class="text-right">Artikel</th><th>Saran tindakan</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $r)
                    <tr wire:key="o-{{ $r['id'] }}">
                        <td class="py-2"><a href="{{ route('studio.products.edit', $r['id']) }}" wire:navigate class="font-medium text-navy hover:underline">{{ $r['name'] }}</a></td>
                        <td class="text-right"><span @class(['badge tabular-nums', 'bg-green-100 text-green-800' => $r['score'] >= 70, 'bg-amber-100 text-amber-800' => $r['score'] >= 40 && $r['score'] < 70, 'bg-slate-200 text-slate-700' => $r['score'] < 40])>{{ $r['score'] }}</span></td>
                        <td class="text-right tabular-nums">{{ $r['demand'] }}</td>
                        <td class="text-right tabular-nums">{{ $r['gap'] }}</td>
                        <td class="text-right tabular-nums">{{ $r['readiness'] }}</td>
                        <td class="text-right tabular-nums">{{ number_format($r['clicks'], 0, ',', '.') }}</td>
                        <td class="text-right tabular-nums">{{ $r['articles'] }}</td>
                        <td class="text-xs text-slate-600">{{ implode(' · ', array_slice($r['actions'], 0, 3)) ?: 'Siap' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-6 text-center text-slate-500">Belum ada produk terbit.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $rows->links() }}</div>
    </div>
</div>
