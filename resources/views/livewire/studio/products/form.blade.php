<div class="grid gap-6 xl:grid-cols-3">
    <x-studio-notice :message="$notice" :type="$noticeType" />
    {{-- Isi otomatis dari link toko/affiliate --}}
    <section class="card xl:col-span-3" x-data="{ manual: false }">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="font-bold text-ink">Isi otomatis dari link</h2>
                <p class="mt-0.5 text-sm text-slate-600">Tempel link produk atau link affiliate (mis. <span class="font-mono text-xs">s.shopee.co.id/…</span>). Kolom yang masih kosong akan terisi. Tidak ada yang tersimpan sebelum Anda menekan <strong>Simpan produk</strong>.</p>
            </div>
            <span @class(['badge', 'bg-green-100 text-green-800' => $shopeeApi, 'bg-slate-200 text-slate-600' => ! $shopeeApi])>
                {{ $shopeeApi ? 'Shopee API aktif' : 'Shopee API belum dipasang' }}
            </span>
        </div>
        <form wire:submit="importFromLink" class="mt-3 flex flex-col gap-2 sm:flex-row">
            <input wire:model="import_url" class="input flex-1" placeholder="https://s.shopee.co.id/…" aria-label="Link produk" inputmode="url">
            <button class="btn-orange shrink-0" wire:loading.attr="disabled" wire:target="importFromLink">
                <span wire:loading.remove wire:target="importFromLink">Ambil data</span>
                <span wire:loading wire:target="importFromLink">Mengambil…</span>
            </button>
        </form>
        @error('import_url')<p class="field-error">{{ $message }}</p>@enderror

        @if ($import_report)
            <div class="mt-4 space-y-2 rounded-xl border-2 border-dashed border-ink/30 bg-paper p-3 text-sm">
                <p class="font-semibold text-ink">
                    {{ $import_report['via'] === 'api' ? 'Data dari Shopee Affiliate API' : 'Data dari halaman toko' }}
                    @if (! empty($import_report['shop']))<span class="font-normal text-slate-500">· toko {{ $import_report['shop'] }}</span>@endif
                </p>
                @if (! empty($import_report['filled']))
                    <p>✓ Terisi: {{ implode(', ', $import_report['filled']) }}.</p>
                @endif
                @if (! empty($import_report['skipped']))
                    <p class="text-slate-600">Tidak diubah (sudah terisi / perlu tindakan): {{ implode(', ', $import_report['skipped']) }}.</p>
                @endif
                @if ($pending_price)
                    <p class="flex flex-wrap items-center gap-2">
                        <span>💰 Harga <strong>Rp{{ number_format($pending_price['price'], 0, ',', '.') }}</strong> · sumber {{ $pending_price['source'] }} · dicek hari ini — akan dicatat saat disimpan.</span>
                        <button type="button" wire:click="discardPending('price')" class="text-xs text-red-600 hover:underline">jangan catat</button>
                    </p>
                @endif
                @if ($pending_link)
                    <p class="flex flex-wrap items-center gap-2">
                        <span>🔗 Link affiliate ({{ $pending_link['program'] }}) akan ditambahkan saat disimpan.</span>
                        <button type="button" wire:click="discardPending('link')" class="text-xs text-red-600 hover:underline">jangan tambahkan</button>
                    </p>
                @endif
                @foreach ($import_report['notes'] ?? [] as $note)
                    <p class="text-amber-800">⚠ {{ $note }}</p>
                @endforeach
                @if (empty($import_report['filled']) && ! $pending_price)
                    <p class="text-slate-600">Tidak ada data yang bisa diambil otomatis. Isi manual, atau tempel teks spesifikasi di bawah.</p>
                @endif
                <p class="text-xs text-slate-500">Periksa kembali semua isian. Jangan menambahkan klaim, rating, atau ulasan yang tidak ada sumbernya.</p>
            </div>
        @endif

        <button type="button" @click="manual = ! manual" class="mt-3 text-sm font-semibold text-ink hover:underline" :aria-expanded="manual">
            <span x-text="manual ? '− Tutup' : '+ Tempel teks spesifikasi dari halaman toko'"></span>
        </button>
        <form wire:submit="importSpecsFromText" x-show="manual" x-cloak class="mt-2 space-y-2">
            <textarea wire:model="import_specs_text" rows="5" class="input font-mono text-xs" placeholder="Merek: Xiaomi&#10;Berat: 1,2 kg&#10;Garansi: 1 tahun"></textarea>
            <p class="text-xs text-slate-500">Salin bagian "Spesifikasi" dari halaman toko lalu tempel di sini. Format: <span class="font-mono">Nama: Nilai</span> per baris, atau nama dan nilai bergantian per baris.</p>
            @error('import_specs_text')<p class="field-error">{{ $message }}</p>@enderror
            <button class="btn-ghost">Tambahkan ke spesifikasi</button>
        </form>
    </section>

    <form wire:submit="save" class="card space-y-4 xl:col-span-2">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-ink">Data produk</h2>
            <a href="{{ route('studio.products.index') }}" wire:navigate class="text-sm text-slate-500 hover:underline">← Semua produk</a>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="label" for="name">Nama produk</label>
                <input id="name" wire:model.live.debounce.400ms="name" class="input">
                @error('name')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="slug">Slug</label>
                <input id="slug" wire:model="slug" class="input font-mono">
                @error('slug')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="category_id">Kategori</label>
                <select id="category_id" wire:model="category_id" class="input">
                    <option value="">— Pilih —</option>
                    @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                </select>
                @error('category_id')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="brand_id">Brand</label>
                <select id="brand_id" wire:model="brand_id" class="input">
                    <option value="">— Pilih —</option>
                    @foreach ($brands as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="label" for="summary">Ringkasan singkat</label>
            <input id="summary" wire:model="summary" class="input" maxlength="500">
            @error('summary')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="description">Deskripsi</label>
            <textarea id="description" wire:model="description" rows="6" class="input"></textarea>
            <p class="mt-1 text-xs text-slate-500">Tulis berdasarkan sumber yang jelas. Jangan mengarang klaim, rating, atau pengalaman pemakaian.</p>
            @error('description')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="image_url">URL gambar (https)</label>
            <input id="image_url" wire:model="image_url" class="input" placeholder="https://...">
            <p class="mt-1 text-xs text-slate-500">Pastikan Anda berhak memakai gambar ini. Media library menyusul di tahap berikutnya.</p>
            @error('image_url')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div>
            <div class="flex items-center justify-between">
                <span class="label">Spesifikasi</span>
                <button type="button" wire:click="addSpec" class="text-sm text-ink hover:underline">+ Tambah baris</button>
            </div>
            <div class="space-y-2">
                @foreach ($specs as $i => $spec)
                    <div class="flex gap-2" wire:key="spec-{{ $i }}">
                        <input wire:model="specs.{{ $i }}.name" class="input" placeholder="Nama (mis. Berat)">
                        <input wire:model="specs.{{ $i }}.value" class="input" placeholder="Nilai (mis. 1,2 kg)">
                        <button type="button" wire:click="removeSpec({{ $i }})" class="px-2 text-red-600" aria-label="Hapus baris">✕</button>
                    </div>
                    @error("specs.$i.name")<p class="field-error">{{ $message }}</p>@enderror
                    @error("specs.$i.value")<p class="field-error">{{ $message }}</p>@enderror
                @endforeach
            </div>
        </div>

        <div class="flex flex-wrap items-end justify-between gap-3 border-t border-slate-100 pt-4">
            <div>
                <label class="label" for="status">Status</label>
                <select id="status" wire:model="status" class="input">
                    @foreach ($statuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
                </select>
            </div>
            <div class="flex items-center gap-3">
                @if ($product && $product->status->value === 'published')
                    <a href="{{ route('product.show', $product->slug) }}" target="_blank" class="text-sm text-slate-500 hover:underline">Lihat di website ↗</a>
                @endif
                <button class="btn-primary" wire:loading.attr="disabled">Simpan produk</button>
            </div>
        </div>
    </form>

    <div class="space-y-6">
        @if (! $product)
            <div class="card text-sm text-slate-600">Simpan produk terlebih dahulu, lalu Anda bisa menambahkan harga, sumber data, dan link affiliate.</div>
        @else
            {{-- Link affiliate --}}
            <section class="card space-y-3">
                <h2 class="font-bold text-ink">Link affiliate & toko</h2>
                <p class="text-xs text-slate-500">Barang yang sama di toko berbeda? Tambahkan satu link per toko. Di website akan tampil daftar "Pilihan toko".</p>
                <ul class="space-y-2 text-sm">
                    @forelse ($product->affiliateLinks as $link)
                        <li class="rounded-lg border border-slate-200 p-2" wire:key="link-{{ $link->id }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="min-w-0 font-medium">
                                    {{ $link->displayName() }}
                                    @if ($link->shop_badge)<span class="badge ml-1 bg-sun-100 text-ink">✓ {{ $link->shop_badge->label() }}</span>@endif
                                </span>
                                <span class="badge {{ $link->status->value === 'active' ? 'bg-green-100 text-green-800' : 'bg-slate-200 text-slate-600' }}">{{ $link->status->label() }}</span>
                            </div>
                            @if ($link->price !== null)
                                <p class="text-xs text-slate-600"><strong>{{ $link->formattedPrice() }}</strong> · dicek {{ $link->price_checked_at?->timezone(config('syahara.timezone'))->format('d/m/Y') }}</p>
                            @endif
                            <p class="truncate font-mono text-xs text-slate-500" title="{{ $link->affiliate_url }}">{{ $link->affiliate_url }}</p>
                            <div class="mt-1 flex justify-between text-xs text-slate-500">
                                <span>{{ $link->clicks_count }} klik (30 hari)</span>
                                <span class="flex gap-3">
                                <button type="button" wire:click="editLink('{{ $link->id }}')" class="text-ink hover:underline">Edit</button>
                                <button wire:click="toggleLink('{{ $link->id }}')"
                                    wire:confirm="{{ $link->status->value === 'active' ? 'Nonaktifkan link ini? Tombol beli akan hilang dari website.' : 'Aktifkan link ini?' }}"
                                    class="text-ink hover:underline">{{ $link->status->value === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </span>
                            </div>
                        </li>
                    @empty
                        <li class="text-slate-500">Belum ada link.</li>
                    @endforelse
                </ul>
                <form wire:submit="addLink" class="space-y-2 border-t border-slate-100 pt-3">
                    <select wire:model="link_program_id" class="input" aria-label="Program">
                        <option value="">— Program —</option>
                        @foreach ($programs as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                    </select>
                    @error('link_program_id')<p class="field-error">{{ $message }}</p>@enderror
                    <input wire:model="link_label" class="input" placeholder="Label tombol (opsional)">
                    <input wire:model="link_url" class="input" placeholder="https://s.shopee.co.id/...">
                    @error('link_url')<p class="field-error">{{ $message }}</p>@enderror
                    <p class="pt-1 text-xs font-bold tracking-wide text-slate-500 uppercase">Info toko (opsional)</p>
                    <input wire:model="link_shop_name" class="input" placeholder="Nama toko (mis. Xiaomi Official Store)">
                    @error('link_shop_name')<p class="field-error">{{ $message }}</p>@enderror
                    <select wire:model="link_shop_badge" class="input" aria-label="Label toko">
                        <option value="">— Label toko: tidak ada —</option>
                        @foreach ($shopBadges as $b)<option value="{{ $b->value }}">{{ $b->label() }}</option>@endforeach
                    </select>
                    <p class="text-xs text-slate-500">Pilih label hanya jika terlihat di halaman toko. Tanggal cek dicatat otomatis.</p>
                    <div class="grid grid-cols-2 gap-2">
                        <input wire:model="link_price" type="number" min="0" step="1" class="input" placeholder="Harga di toko ini">
                        <input wire:model="link_price_checked_at" type="date" class="input" aria-label="Tanggal cek harga toko">
                    </div>
                    @error('link_price')<p class="field-error">{{ $message }}</p>@enderror
                    @error('link_price_checked_at')<p class="field-error">{{ $message }}</p>@enderror
                    <button class="btn-orange w-full">{{ $editing_link_id ? 'Simpan perubahan link' : 'Tambah link' }}</button>
                    @if ($editing_link_id)
                        <button type="button" wire:click="resetLinkForm" class="w-full text-sm text-slate-500 hover:underline">Batal edit</button>
                    @endif
                </form>
            </section>

            {{-- Harga --}}
            <section class="card space-y-3">
                <h2 class="font-bold text-ink">Riwayat harga</h2>
                <ul class="space-y-1 text-sm">
                    @forelse ($product->prices as $price)
                        <li class="flex justify-between gap-2" wire:key="price-{{ $price->id }}">
                            <span><strong>{{ $price->formatted() }}</strong> <span class="text-xs text-slate-500">{{ $price->checked_at->timezone(config('syahara.timezone'))->format('d/m/Y') }} · {{ $price->source }}</span></span>
                            <button wire:click="removePrice('{{ $price->id }}')" wire:confirm="Hapus catatan harga ini?" class="text-xs text-red-600">hapus</button>
                        </li>
                    @empty
                        <li class="text-slate-500">Belum ada harga. Harga tidak akan tampil di website.</li>
                    @endforelse
                </ul>
                <form wire:submit="addPrice" class="space-y-2 border-t border-slate-100 pt-3">
                    <input wire:model="price" type="number" min="0" step="1" class="input" placeholder="Harga (Rp)">
                    @error('price')<p class="field-error">{{ $message }}</p>@enderror
                    <input wire:model="price_source" class="input" placeholder="Sumber (mis. Shopee - Toko Resmi X)">
                    @error('price_source')<p class="field-error">{{ $message }}</p>@enderror
                    <input wire:model="price_checked_at" type="date" class="input" aria-label="Tanggal cek">
                    @error('price_checked_at')<p class="field-error">{{ $message }}</p>@enderror
                    <button class="btn-ghost w-full">Catat harga</button>
                </form>
            </section>

            {{-- Sumber --}}
            <section class="card space-y-3">
                <h2 class="font-bold text-ink">Sumber data</h2>
                <ul class="space-y-1 text-sm">
                    @forelse ($product->sources as $source)
                        <li class="flex justify-between gap-2" wire:key="src-{{ $source->id }}">
                            <span class="min-w-0"><span class="text-xs text-slate-500">{{ $source->source_type->label() }}</span>
                                <a href="{{ $source->source_url }}" target="_blank" rel="noopener noreferrer" class="block truncate text-ink hover:underline">{{ $source->source_url }}</a></span>
                            <button wire:click="removeSource('{{ $source->id }}')" wire:confirm="Hapus sumber ini?" class="text-xs text-red-600">hapus</button>
                        </li>
                    @empty
                        <li class="text-slate-500">Belum ada sumber.</li>
                    @endforelse
                </ul>
                <form wire:submit="addSource" class="space-y-2 border-t border-slate-100 pt-3">
                    <input wire:model="source_url" class="input" placeholder="https://...">
                    @error('source_url')<p class="field-error">{{ $message }}</p>@enderror
                    <select wire:model="source_type" class="input" aria-label="Jenis sumber">
                        @foreach ($sourceTypes as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach
                    </select>
                    <button class="btn-ghost w-full">Tambah sumber</button>
                </form>
            </section>
        @endif
    </div>
</div>
