<div class="grid gap-6 xl:grid-cols-3">
    <x-studio-notice :message="$notice" :type="$noticeType" />
    @error('status')<div class="col-span-full rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-800">{{ $message }}</div>@enderror

    <form wire:submit="save" class="card space-y-4 xl:col-span-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <a href="{{ route('studio.articles.index') }}" wire:navigate class="text-sm text-slate-500 hover:underline">← Semua artikel</a>
                @if ($article)
                    <span class="badge {{ $article->status->badgeClass() }}">{{ $article->isScheduled() ? 'Terjadwal' : $article->status->label() }}</span>
                    <span class="text-xs text-slate-400">versi {{ $article->version }}</span>
                @endif
            </div>
            <div class="flex rounded-lg border border-slate-200 p-0.5 text-sm">
                <button type="button" wire:click="$set('preview', false)" @class(['rounded-md px-3 py-1', 'bg-ink text-white' => ! $preview])>Tulis</button>
                <button type="button" wire:click="$set('preview', true)" @class(['rounded-md px-3 py-1', 'bg-ink text-white' => $preview])>Pratinjau</button>
            </div>
        </div>

        @unless ($canEdit)
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">Artikel ini sudah terbit/diarsipkan. Hanya admin atau owner yang bisa mengubahnya.</div>
        @endunless

        <fieldset @disabled(! $canEdit) class="space-y-4">
            <div>
                <label class="label" for="title">Judul</label>
                <input id="title" wire:model.live.debounce.500ms="title" class="input text-lg font-semibold">
                @error('title')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label class="label" for="slug">Slug</label>
                    <input id="slug" wire:model="slug" class="input font-mono">
                    @error('slug')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="type">Jenis</label>
                    <select id="type" wire:model="type" class="input">
                        @foreach ($types as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="category_id">Kategori</label>
                    <select id="category_id" wire:model="category_id" class="input">
                        <option value="">— Pilih —</option>
                        @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                    </select>
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="planned_at">Rencana tayang (kalender konten)</label>
                    <input id="planned_at" type="date" wire:model="planned_at" class="input">
                    @error('planned_at')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="assigned_to">Penanggung jawab</label>
                    <select id="assigned_to" wire:model="assigned_to" class="input">
                        <option value="">— Belum ditentukan —</option>
                        @foreach ($team as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                    </select>
                    @error('assigned_to')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label class="label" for="excerpt">Ringkasan</label>
                <textarea id="excerpt" wire:model="excerpt" rows="2" class="input" maxlength="500"></textarea>
                @error('excerpt')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="label" for="body">Isi artikel (Markdown)</label>
                @if ($preview)
                    <div class="prose-syahara min-h-64 rounded-lg border border-slate-200 p-4">{!! (new \App\Models\Article(['body' => $body]))->bodyHtml() !!}</div>
                @else
                    <textarea id="body" wire:model.live.debounce.1000ms="body" rows="22" class="input font-mono text-sm leading-relaxed"
                        placeholder="## Subjudul&#10;&#10;Paragraf...&#10;&#10;- poin&#10;- poin&#10;&#10;[teks link](/produk/slug-produk)"></textarea>
                @endif
                <p class="mt-1 text-xs text-slate-500">Format: <code>## Subjudul</code>, <code>**tebal**</code>, <code>- daftar</code>, <code>[teks](https://alamat)</code>. Cek fakta sebelum diajukan; jangan mengarang harga, rating, atau pengalaman pemakaian.</p>
                @error('body')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="label" for="tags">Tag (pisahkan dengan koma)</label>
                <input id="tags" wire:model="tags" class="input" placeholder="keyboard, kerja dari rumah">
            </div>

            <div>
                <label class="label" for="cover">Gambar sampul</label>
                <select id="cover" wire:model.live="cover_media_id" class="input">
                    <option value="">— Tanpa sampul —</option>
                    @foreach ($images as $img)<option value="{{ $img->id }}">{{ $img->original_name }}{{ $img->alt_text ? '' : ' (alt text kosong!)' }}</option>@endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Unggah gambar di <a href="{{ route('studio.media') }}" class="underline" wire:navigate>Media Library</a>.</p>
            </div>

            <details class="rounded-lg border border-slate-200 p-4" open>
                <summary class="cursor-pointer font-bold text-ink">SEO</summary>
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="label" for="focus_keyword">Focus keyword</label>
                        <input id="focus_keyword" wire:model.live.debounce.500ms="focus_keyword" class="input">
                    </div>
                    <div>
                        <label class="label" for="meta_title">Meta title <span class="text-xs text-slate-400">({{ mb_strlen($meta_title) }}/70)</span></label>
                        <input id="meta_title" wire:model.live.debounce.500ms="meta_title" class="input" maxlength="70" placeholder="Kosong = pakai judul">
                        @error('meta_title')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="md:col-span-2">
                        <label class="label" for="meta_description">Meta description <span class="text-xs text-slate-400">({{ mb_strlen($meta_description) }}/170)</span></label>
                        <textarea id="meta_description" wire:model.live.debounce.500ms="meta_description" rows="2" class="input" maxlength="170"></textarea>
                        @error('meta_description')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label" for="canonical_url">Canonical URL (opsional)</label>
                        <input id="canonical_url" wire:model="canonical_url" class="input" placeholder="Kosong = alamat artikel ini">
                        @error('canonical_url')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <label class="flex items-center gap-2 self-end text-sm"><input type="checkbox" wire:model="noindex"> Jangan tampilkan di Google (noindex)</label>
                </div>
            </details>
        </fieldset>

        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4">
            @if ($article?->isLive())
                <a href="{{ route('article.show', $article->slug) }}" target="_blank" class="mr-auto text-sm text-slate-500 hover:underline">Lihat di website ↗</a>
            @endif
            @if ($canEdit)
                <button class="btn-primary" wire:loading.attr="disabled">Simpan</button>
            @endif
        </div>
    </form>

    <div class="space-y-6">
        @if ($article)
            {{-- Alur terbit --}}
            <section class="card space-y-3">
                <h2 class="font-bold text-ink">Status &amp; persetujuan</h2>
                <p class="text-sm text-slate-600">
                    Penulis: {{ $article->author?->name ?? '—' }}
                    @if ($article->approver)<br>Disetujui: {{ $article->approver->name }}@endif
                    @if ($article->published_at && $article->status->value === 'published')
                        <br>Terbit: {{ $article->published_at->timezone(config('syahara.timezone'))->translatedFormat('j M Y H:i') }} WIB
                    @endif
                </p>

                @if ($article->status->value === 'draft')
                    <button wire:click="submitForReview" class="btn-ghost w-full">Ajukan untuk review</button>
                @endif

                @if ($canPublish && in_array($article->status->value, ['draft', 'review']))
                    <div class="space-y-2 rounded-lg bg-surface p-3">
                        <label class="label" for="publish_at">Jadwal terbit (WIB, opsional)</label>
                        <input id="publish_at" type="datetime-local" wire:model="publish_at" class="input">
                        @error('publish_at')<p class="field-error">{{ $message }}</p>@enderror
                        <button wire:click="publish" wire:confirm="Anda sudah memeriksa fakta, sumber, dan disclosure affiliate di artikel ini? Artikel akan tampil di website." class="btn-green w-full">
                            Setujui &amp; terbitkan
                        </button>
                    </div>
                @elseif (! $canPublish && $article->status->value === 'review')
                    <p class="text-sm text-blue-800">Menunggu persetujuan admin/owner.</p>
                @endif

                @if ($canPublish && $article->status->value === 'published')
                    <button wire:click="unpublish" wire:confirm="Tarik artikel dari website? Artikel kembali menjadi draf." class="btn-ghost w-full">Tarik dari website</button>
                @endif
                @if ($canPublish && $article->status->value !== 'archived')
                    <button wire:click="archive" wire:confirm="Arsipkan artikel ini? Artikel tidak akan tampil di website." class="w-full text-sm text-slate-500 hover:underline">Arsipkan</button>
                @endif
                @if ($canPublish && $article->status->value === 'archived')
                    <button wire:click="restoreToDraft" class="btn-ghost w-full">Kembalikan ke draf</button>
                @endif
            </section>

            {{-- Bagikan (hanya untuk artikel yang sudah tayang) --}}
            @if ($article->isLive())
                @php($shareUrl = route('article.show', $article->slug))
                <section class="card space-y-3" x-data="{ copied: false }">
                    <h2 class="font-bold text-ink">Bagikan artikel</h2>
                    <img src="{{ route('og.article', $article->slug) }}" alt="Pratinjau saat dibagikan" width="1200" height="630" loading="lazy"
                        class="w-full rounded-lg border-2 border-ink">
                    <p class="text-xs text-slate-500">Gambar ini otomatis muncul saat tautan dibagikan di WhatsApp, Facebook, X, dan Telegram.</p>
                    @php($caption = $article->title."\n\n".($article->excerpt ? $article->excerpt."\n\n" : '').$shareUrl.'?utm_source=sosmed&utm_medium=social&utm_campaign=bagikan')
                    <textarea readonly rows="5" class="input text-xs" aria-label="Teks siap dibagikan">{{ $caption }}</textarea>
                    <button type="button" class="btn-ghost w-full"
                        @click="navigator.clipboard.writeText(@js($caption)).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                        <span x-show="! copied">Salin teks + tautan</span><span x-show="copied" x-cloak>✓ Tersalin</span>
                    </button>
                    <x-share-buttons :url="$shareUrl" :title="$article->title" heading="Kirim" />
                    <p class="text-xs text-slate-500">Butuh caption khusus tiap platform? Pakai <a href="{{ route('studio.ai') }}" wire:navigate class="underline">AI Social Writer</a>.</p>
                </section>
            @endif

            {{-- Checklist SEO --}}
            <section class="card">
                <h2 class="font-bold text-ink">Checklist SEO</h2>
                <ul class="mt-3 space-y-1 text-sm">
                    @foreach ($checks as [$label, $ok])
                        <li class="flex gap-2"><span @class(['text-green-600' => $ok, 'text-slate-300' => ! $ok])>{{ $ok ? '✔' : '○' }}</span>{{ $label }}</li>
                    @endforeach
                </ul>
            </section>

            {{-- Produk terkait --}}
            <section class="card space-y-3">
                <h2 class="font-bold text-ink">Produk di artikel ini</h2>
                <ul class="space-y-1 text-sm">
                    @forelse ($article->products as $p)
                        <li class="flex justify-between gap-2" wire:key="ap-{{ $p->id }}">
                            <span>{{ $p->name }}</span>
                            @if ($canEdit)<button wire:click="detachProduct('{{ $p->id }}')" class="text-xs text-red-600">lepas</button>@endif
                        </li>
                    @empty
                        <li class="text-slate-500">Belum ada. Produk yang dikaitkan tampil di bawah artikel bersama disclosure affiliate.</li>
                    @endforelse
                </ul>
                @if ($canEdit)
                    <form wire:submit="attachProduct" class="flex gap-2 border-t border-slate-100 pt-3">
                        <select wire:model="attach_product_id" class="input" aria-label="Pilih produk">
                            <option value="">— Pilih produk —</option>
                            @foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                        </select>
                        <button class="btn-ghost">Tambah</button>
                    </form>
                    @error('attach_product_id')<p class="field-error">{{ $message }}</p>@enderror
                @endif
            </section>

            {{-- Riwayat versi --}}
            <section class="card">
                <h2 class="font-bold text-ink">Riwayat versi</h2>
                <ul class="mt-3 max-h-64 space-y-1 overflow-y-auto text-sm">
                    @foreach ($article->versions as $v)
                        <li class="flex justify-between gap-2" wire:key="v-{{ $v->id }}">
                            <span>v{{ $v->version }} · {{ $v->created_at->timezone(config('syahara.timezone'))->format('d/m H:i') }} · {{ $v->author?->name ?? '—' }}</span>
                            @if ($canEdit && $v->version !== $article->version)
                                <button wire:click="restoreVersion('{{ $v->id }}')" class="text-xs text-ink hover:underline">muat</button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @else
            <div class="card text-sm text-slate-600">Simpan draf terlebih dahulu. Setelah itu Anda bisa mengaitkan produk, melihat checklist SEO, dan mengajukan review.</div>
        @endif
    </div>
</div>
