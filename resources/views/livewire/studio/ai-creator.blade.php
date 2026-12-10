<div class="space-y-6" @if ($hasPending) wire:poll.5s @endif>
    <x-studio-notice :message="$notice" :type="$noticeType" />

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card"><p class="text-sm text-slate-500">Biaya AI bulan ini (perkiraan)</p><p class="mt-1 text-2xl font-bold text-navy">{{ \App\Support\Money::idr($spent) }}</p></div>
        <div class="card"><p class="text-sm text-slate-500">Batas bulanan</p><p class="mt-1 text-2xl font-bold text-navy">{{ \App\Support\Money::idr($limit) }}</p></div>
        <div class="card"><p class="text-sm text-slate-500">Sisa anggaran</p><p @class(['mt-1 text-2xl font-bold', 'text-brand-green' => $remaining > 0, 'text-red-600' => $remaining <= 0])>{{ \App\Support\Money::idr($remaining) }}</p></div>
    </div>
    <p class="text-xs text-slate-500">AI hanya membuat bahan kerja dan draf. Tidak ada yang terbit otomatis — setiap artikel tetap harus direview dan diterbitkan oleh owner/admin. Biaya dihitung dari jumlah token × harga di pengaturan, jadi hanya perkiraan.</p>

    <div class="grid gap-6 lg:grid-cols-3">
        <form wire:submit="generate" class="card space-y-3 self-start">
            <h2 class="font-semibold text-navy">Buat permintaan AI</h2>

            <div>
                <label class="label" for="task">Jenis tugas</label>
                <select id="task" wire:model.live="task" class="input">
                    @foreach ($tasks as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">{{ $currentTask->description() }}</p>
            </div>

            <div>
                <label class="label" for="provider">Provider</label>
                <select id="provider" wire:model="provider" class="input">
                    @foreach ($providers as $key => $p)
                        <option value="{{ $key }}" @disabled(! $p['ready'])>{{ $p['name'] }} — {{ $p['model'] }}{{ $p['ready'] ? '' : ' (API key belum diisi)' }}</option>
                    @endforeach
                </select>
                @error('provider')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            @switch($currentTask)
                @case(\App\Modules\AI\AiTask::Keyword)
                    <div><label class="label" for="f-topic">Topik</label><input id="f-topic" wire:model="form.topic" class="input" placeholder="mis. keyboard untuk kerja">@error('form.topic')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="f-niche">Niche (opsional)</label><input id="f-niche" wire:model="form.niche" class="input" placeholder="mis. perlengkapan kerja dari rumah"></div>
                    <div><label class="label" for="f-kd">Data keyword terverifikasi (opsional)</label><textarea id="f-kd" wire:model="form.keyword_data" rows="4" class="input" placeholder="Tempel data dari Search Console / tool resmi. Kosongkan bila belum ada."></textarea></div>
                    @break
                @case(\App\Modules\AI\AiTask::Product)
                    <div>
                        <label class="label" for="f-prod">Produk dari katalog</label>
                        <select id="f-prod" wire:model="form.product_id" class="input">
                            <option value="">— Tidak dari katalog —</option>
                            @foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                        </select>
                        @error('form.product_id')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div><label class="label" for="f-name">Atau nama produk</label><input id="f-name" wire:model="form.name" class="input">@error('form.name')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="f-notes">Spesifikasi / catatan / sumber</label><textarea id="f-notes" wire:model="form.notes" rows="5" class="input" placeholder="Tulis spesifikasi, URL sumber, dan harga beserta tanggal cek bila ada."></textarea></div>
                    @break
                @case(\App\Modules\AI\AiTask::Brief)
                    <div><label class="label" for="f-kc">Cluster keyword</label><textarea id="f-kc" wire:model="form.keyword_cluster" rows="4" class="input" placeholder="Satu keyword per baris"></textarea>@error('form.keyword_cluster')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="f-goal">Sasaran editorial (opsional)</label><input id="f-goal" wire:model="form.goal" class="input"></div>
                    <div><label class="label" for="f-aud">Target pembaca (opsional)</label><input id="f-aud" wire:model="form.audience" class="input" placeholder="mis. mahasiswa, pekerja remote"></div>
                    @break
                @case(\App\Modules\AI\AiTask::Article)
                    <div><label class="label" for="f-title">Judul artikel</label><input id="f-title" wire:model="form.title" class="input">@error('form.title')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div>
                        <label class="label" for="f-type">Jenis artikel</label>
                        <select id="f-type" wire:model="form.article_type" class="input">
                            @foreach ($articleTypes as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach
                        </select>
                        @error('form.article_type')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div><label class="label" for="f-brief">Brief</label><textarea id="f-brief" wire:model="form.brief" rows="6" class="input" placeholder="Tempel content brief di sini"></textarea>@error('form.brief')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="f-kw">Keyword (pisahkan dengan koma)</label><input id="f-kw" wire:model="form.keywords" class="input"></div>
                    <div><label class="label" for="f-src">Sumber & data yang boleh dipakai</label><textarea id="f-src" wire:model="form.sources" rows="4" class="input" placeholder="Spesifikasi resmi, harga + tanggal cek, URL sumber"></textarea></div>
                    <div><label class="label" for="f-style">Gaya penulisan (opsional)</label><input id="f-style" wire:model="form.style" class="input" placeholder="mis. santai, ringkas, praktis"></div>
                    @break
                @case(\App\Modules\AI\AiTask::SeoAudit)
                    <div>
                        <label class="label" for="f-art">Artikel yang diaudit</label>
                        <select id="f-art" wire:model="form.article_id" class="input">
                            <option value="">— Pilih artikel —</option>
                            @foreach ($articles as $a)<option value="{{ $a->id }}">{{ $a->title }} ({{ $a->status->label() }})</option>@endforeach
                        </select>
                        @error('form.article_id')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    @break
                @case(\App\Modules\AI\AiTask::Comparison)
                    <div>
                        <p class="label">Pilih 2–4 produk dari katalog</p>
                        <div class="max-h-56 space-y-1 overflow-y-auto rounded-lg border border-slate-200 p-2 text-sm">
                            @forelse ($products as $p)
                                <label class="flex items-center gap-2"><input type="checkbox" wire:model="form.product_ids" value="{{ $p->id }}"> {{ $p->name }}</label>
                            @empty
                                <p class="text-slate-500">Belum ada produk di katalog.</p>
                            @endforelse
                        </div>
                        @error('form.product_ids')<p class="field-error">{{ $message }}</p>@enderror
                        @error('form.product_ids.*')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div><label class="label" for="f-focus">Fokus perbandingan (opsional)</label><input id="f-focus" wire:model="form.focus" class="input" placeholder="mis. untuk mengetik lama, budget terbatas"></div>
                    @break
                @case(\App\Modules\AI\AiTask::Social)
                    <div>
                        <label class="label" for="f-ch">Kanal</label>
                        <select id="f-ch" wire:model="form.channel" class="input">
                            <option value="">— Pilih kanal —</option>
                            @foreach (\App\Modules\AI\AiTask::CHANNELS as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
                        </select>
                        @error('form.channel')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label" for="f-sa">Artikel</label>
                        <select id="f-sa" wire:model="form.article_id" class="input">
                            <option value="">— Tidak ada —</option>
                            @foreach ($articles as $a)<option value="{{ $a->id }}">{{ $a->title }}</option>@endforeach
                        </select>
                        @error('form.article_id')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label" for="f-sp">Atau produk</label>
                        <select id="f-sp" wire:model="form.product_id" class="input">
                            <option value="">— Tidak ada —</option>
                            @foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                        </select>
                    </div>
                    <div><label class="label" for="f-sn">Catatan (opsional)</label><input id="f-sn" wire:model="form.notes" class="input" placeholder="mis. gaya santai, ajakan baca artikel"></div>
                    @break
                @case(\App\Modules\AI\AiTask::Refresh)
                    <div>
                        <label class="label" for="f-ra">Artikel yang ditinjau</label>
                        <select id="f-ra" wire:model="form.article_id" class="input">
                            <option value="">— Pilih artikel —</option>
                            @foreach ($articles as $a)<option value="{{ $a->id }}">{{ $a->title }} ({{ $a->status->label() }})</option>@endforeach
                        </select>
                        @error('form.article_id')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div><label class="label" for="f-perf">Data performa (opsional)</label><textarea id="f-perf" wire:model="form.performance" rows="4" class="input" placeholder="Tempel angka dari GA4 / Search Console: klik, impresi, posisi, kata kunci."></textarea></div>
                    @break
                @case(\App\Modules\AI\AiTask::Competitor)
                    <div><label class="label" for="f-comp">Nama pesaing</label><input id="f-comp" wire:model="form.competitor" class="input">@error('form.competitor')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="f-topic2">Topik/niche kita (opsional)</label><input id="f-topic2" wire:model="form.our_topic" class="input"></div>
                    <div><label class="label" for="f-cc">Konten pesaing</label><textarea id="f-cc" wire:model="form.competitor_content" rows="8" class="input" placeholder="Salin-tempel isi artikel/halaman pesaing yang ingin dianalisis."></textarea>@error('form.competitor_content')<p class="field-error">{{ $message }}</p>@enderror</div>
                    @break
            @endswitch

            <button type="submit" class="btn btn-primary w-full" wire:loading.attr="disabled" wire:target="generate">
                <span wire:loading.remove wire:target="generate">Kirim ke AI</span>
                <span wire:loading wire:target="generate">Mengirim…</span>
            </button>
        </form>

        <div class="space-y-6 lg:col-span-2">
            @if ($current)
                <div class="card space-y-3" wire:key="current-{{ $current->id }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-semibold text-navy">{{ $current->task_type->label() }}</h2>
                        <span @class(['badge', 'bg-green-100 text-green-800' => $current->status->value === 'succeeded', 'bg-amber-100 text-amber-800' => $current->status->isPending(), 'bg-red-100 text-red-700' => in_array($current->status->value, ['failed', 'refused'])])>{{ $current->status->label() }}</span>
                    </div>
                    <p class="text-xs text-slate-500">
                        {{ $current->provider->name }} · {{ $current->model->model_name }} · prompt v{{ $current->prompt->version }}
                        · {{ $current->created_at->timezone(config('syahara.timezone'))->format('d/m/Y H:i') }}
                        @if ($u = $current->usage->first())
                            · {{ number_format($u->input_tokens + $u->output_tokens, 0, ',', '.') }} token · {{ \App\Support\Money::idr($u->cost_idr) }}
                        @endif
                    </p>

                    @if ($current->status->isPending())
                        <p class="text-sm text-slate-600">AI sedang bekerja… halaman ini akan diperbarui otomatis.</p>
                    @endif
                    @if ($current->error_message)
                        <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">{{ $current->error_message }}</p>
                    @endif
                    @if ($current->article)
                        <p class="rounded-lg bg-green-50 p-3 text-sm text-green-800">
                            Draf artikel dibuat: <a href="{{ route('studio.articles.edit', $current->article) }}" wire:navigate class="font-semibold underline">{{ $current->article->title }}</a>.
                            Periksa semua tanda [CEK FAKTA] dan [PERLU DATA] sebelum mengajukan review.
                        </p>
                    @endif
                    @if ($current->output)
                        <div class="prose-syahara max-h-[36rem] overflow-y-auto rounded-lg border border-slate-200 p-4">{!! $current->outputHtml() !!}</div>
                        @if ($current->status->value === 'succeeded')
                            <form wire:submit="saveToResearch" class="flex flex-wrap items-center gap-2 text-sm">
                                <select wire:model="researchProject" class="input w-auto" aria-label="Proyek riset">
                                    <option value="">— Pilih proyek riset —</option>
                                    @foreach ($researchProjects as $rp)<option value="{{ $rp->id }}">{{ $rp->name }}</option>@endforeach
                                </select>
                                <button class="btn-ghost">Simpan ke Research</button>
                                @error('researchProject')<p class="field-error w-full">{{ $message }}</p>@enderror
                            </form>
                        @endif
                        <details>
                            <summary class="cursor-pointer text-sm text-slate-500">Lihat teks mentah (untuk disalin)</summary>
                            <textarea readonly rows="10" class="input mt-2 font-mono text-xs">{{ $current->output }}</textarea>
                        </details>
                    @endif
                </div>
            @endif

            <div class="card overflow-x-auto">
                <h2 class="mb-3 font-semibold text-navy">Riwayat permintaan</h2>
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2">Waktu</th><th>Tugas</th><th>Model</th><th>Oleh</th><th>Status</th><th></th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($generations as $g)
                            <tr wire:key="g-{{ $g->id }}" @class(['bg-slate-50' => $current?->id === $g->id])>
                                <td class="py-2 whitespace-nowrap">{{ $g->created_at->timezone(config('syahara.timezone'))->format('d/m H:i') }}</td>
                                <td>{{ $g->task_type->label() }}</td>
                                <td class="text-xs text-slate-500">{{ $g->model->model_name }}</td>
                                <td>{{ $g->user?->name ?? '-' }}</td>
                                <td>{{ $g->status->label() }}</td>
                                <td class="text-right"><button type="button" wire:click="show('{{ $g->id }}')" class="text-navy hover:underline">Lihat</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-slate-500">Belum ada permintaan AI.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $generations->links() }}</div>
            </div>
        </div>
    </div>
</div>
