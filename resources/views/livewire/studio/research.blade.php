<div class="space-y-6">
    <x-studio-notice :message="$notice" :type="$noticeType" />

    <div class="grid gap-6 lg:grid-cols-4">
        <div class="space-y-4">
            <form wire:submit="createProject" class="card space-y-2">
                <h2 class="font-semibold text-navy">Proyek riset baru</h2>
                <input wire:model="name" class="input" placeholder="mis. Keyboard kerja 2027" aria-label="Nama proyek">
                @error('name')<p class="field-error">{{ $message }}</p>@enderror
                <input wire:model="niche" class="input" placeholder="Niche (opsional)" aria-label="Niche">
                <button class="btn btn-primary w-full">Buat proyek</button>
            </form>
            <nav class="card space-y-1 text-sm" aria-label="Daftar proyek">
                @forelse ($projects as $p)
                    <button type="button" wire:key="p-{{ $p->id }}" wire:click="$set('projectId', '{{ $p->id }}')"
                        @class(['block w-full rounded-lg px-3 py-2 text-left', 'bg-navy text-white' => $project?->id === $p->id, 'hover:bg-slate-100' => $project?->id !== $p->id, 'opacity-60' => $p->status->value !== 'active'])>
                        <span class="font-medium">{{ $p->name }}</span>
                        <span class="block text-xs opacity-75">{{ $p->keywords_count }} keyword · {{ $p->results_count }} hasil{{ $p->status->value !== 'active' ? ' · arsip' : '' }}</span>
                    </button>
                @empty
                    <p class="text-slate-500">Belum ada proyek.</p>
                @endforelse
            </nav>
        </div>

        <div class="space-y-6 lg:col-span-3">
            @if (! $project)
                <div class="card text-sm text-slate-600">
                    <p>Research Center menyimpan bahan riset per proyek: daftar keyword (metrik hanya dari sumber nyata), hasil AI dari
                        <a href="{{ route('studio.ai') }}" wire:navigate class="text-navy underline">AI Creator Studio</a>, dan catatan Anda sendiri.</p>
                    <p class="mt-2">Buat atau pilih proyek di sebelah kiri.</p>
                </div>
            @else
                <div class="card space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-lg font-bold text-navy">{{ $project->name }}</h2>
                            @if ($project->niche)<p class="text-sm text-slate-500">Niche: {{ $project->niche }}</p>@endif
                        </div>
                        <button wire:click="toggleProject" class="btn-ghost text-sm">{{ $project->status->value === 'active' ? 'Arsipkan' : 'Aktifkan kembali' }}</button>
                    </div>
                    <textarea wire:model="projectNotes" rows="3" class="input" placeholder="Catatan umum proyek: sasaran, ide, kompetitor yang diamati…" aria-label="Catatan proyek"></textarea>
                    <button wire:click="saveNotes" class="btn btn-primary">Simpan catatan</button>
                </div>

                <div class="card overflow-x-auto">
                    <h3 class="mb-3 font-semibold text-navy">Keyword</h3>
                    <form wire:submit="addKeyword" class="mb-4 grid gap-2 sm:grid-cols-6">
                        <input wire:model="keyword" class="input sm:col-span-2" placeholder="keyword" aria-label="Keyword">
                        <select wire:model="search_intent" class="input" aria-label="Intent">
                            <option value="">Intent</option>
                            @foreach ($intents as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
                        </select>
                        <input wire:model="search_volume" type="number" min="0" class="input" placeholder="Volume" aria-label="Volume">
                        <input wire:model="difficulty" type="number" min="0" max="100" class="input" placeholder="KD 0-100" aria-label="Difficulty">
                        <button class="btn btn-primary">Tambah</button>
                        <input wire:model="source" class="input sm:col-span-3" placeholder="Sumber metrik (wajib bila volume/KD diisi)" aria-label="Sumber">
                        <input wire:model="measured_at" type="date" class="input sm:col-span-2" aria-label="Tanggal ukur">
                    </form>
                    @foreach (['keyword', 'search_intent', 'search_volume', 'difficulty', 'source', 'measured_at'] as $f)
                        @error($f)<p class="field-error">{{ $message }}</p>@enderror
                    @endforeach
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2">Keyword</th><th>Intent</th><th>Volume</th><th>KD</th><th>Sumber</th><th></th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($project->keywords as $k)
                                <tr wire:key="k-{{ $k->id }}">
                                    <td class="py-2 font-medium">{{ $k->keyword }}</td>
                                    <td>{{ $intents[$k->search_intent] ?? '—' }}</td>
                                    <td class="tabular-nums">{{ $k->search_volume !== null ? number_format($k->search_volume, 0, ',', '.') : '—' }}</td>
                                    <td class="tabular-nums">{{ $k->difficulty ?? '—' }}</td>
                                    <td class="text-xs text-slate-500">{{ $k->source ? $k->source.' · '.$k->measured_at?->format('d/m/Y') : 'belum ada data' }}</td>
                                    <td class="text-right"><button wire:click="deleteKeyword('{{ $k->id }}')" wire:confirm="Hapus keyword ini?" class="text-slate-500 hover:underline">Hapus</button></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-4 text-center text-slate-500">Belum ada keyword.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="card space-y-3">
                    <h3 class="font-semibold text-navy">Kompetitor</h3>
                    <p class="text-xs text-slate-500">Catat situs/akun pesaing yang Anda amati sendiri. Untuk analisis, tempel isi halaman mereka ke tugas AI "Competitor Analysis" — sistem tidak mengambil data situs lain secara otomatis.</p>
                    <form wire:submit="addCompetitor" class="grid gap-2 sm:grid-cols-6">
                        <input wire:model="compName" class="input sm:col-span-2" placeholder="Nama kompetitor" aria-label="Nama kompetitor">
                        <input wire:model="compUrl" class="input sm:col-span-2" placeholder="https://…" aria-label="URL kompetitor">
                        <input wire:model="compObservedAt" type="date" class="input" aria-label="Tanggal diamati">
                        <button class="btn btn-primary">Simpan</button>
                        <textarea wire:model="compNotes" rows="2" class="input sm:col-span-6" placeholder="Catatan: topik kuat, format konten, kelemahan…" aria-label="Catatan kompetitor"></textarea>
                    </form>
                    @foreach (['compName', 'compUrl', 'compNotes', 'compObservedAt'] as $f)
                        @error($f)<p class="field-error">{{ $message }}</p>@enderror
                    @endforeach
                    <ul class="divide-y divide-slate-100 text-sm">
                        @forelse ($project->competitors as $c)
                            <li class="py-2" wire:key="c-{{ $c->id }}">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-medium">{{ $c->name }}
                                        @if ($c->url)<a href="{{ $c->url }}" target="_blank" rel="noopener noreferrer nofollow" class="ml-1 text-xs text-navy hover:underline">buka ↗</a>@endif
                                    </span>
                                    <span class="text-xs text-slate-500">diamati {{ $c->observed_at?->format('d/m/Y') ?? '-' }}
                                        <button wire:click="deleteCompetitor('{{ $c->id }}')" wire:confirm="Hapus kompetitor ini?" class="ml-2 hover:underline">Hapus</button></span>
                                </div>
                                @if ($c->notes)<p class="mt-1 whitespace-pre-line text-slate-600">{{ $c->notes }}</p>@endif
                            </li>
                        @empty
                            <li class="py-2 text-slate-500">Belum ada kompetitor.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="card space-y-4">
                    <h3 class="font-semibold text-navy">Hasil riset & catatan</h3>
                    <form wire:submit="addNote" class="space-y-2">
                        <input wire:model="noteTitle" class="input" placeholder="Judul catatan (mis. Pengamatan kompetitor)" aria-label="Judul catatan">
                        @error('noteTitle')<p class="field-error">{{ $message }}</p>@enderror
                        <textarea wire:model="noteBody" rows="3" class="input" placeholder="Isi catatan (Markdown)" aria-label="Isi catatan"></textarea>
                        @error('noteBody')<p class="field-error">{{ $message }}</p>@enderror
                        <button class="btn btn-primary">Tambah catatan</button>
                    </form>
                    @forelse ($project->results as $r)
                        <details wire:key="r-{{ $r->id }}" class="rounded-lg border border-slate-200 p-3">
                            <summary class="cursor-pointer text-sm">
                                <span class="font-semibold">{{ $r->title }}</span>
                                <span class="text-xs text-slate-500">· {{ $r->result_type === 'note' ? 'catatan' : 'hasil AI' }} · {{ $r->creator?->name ?? '-' }} · {{ $r->created_at->timezone(config('syahara.timezone'))->format('d/m/Y H:i') }}</span>
                            </summary>
                            <div class="prose-syahara mt-3">{!! $r->dataHtml() !!}</div>
                            <button wire:click="deleteResult('{{ $r->id }}')" wire:confirm="Hapus hasil ini dari proyek?" class="mt-2 text-xs text-slate-500 hover:underline">Hapus dari proyek</button>
                        </details>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada hasil. Simpan hasil AI dari AI Creator Studio dengan tombol "Simpan ke Research".</p>
                    @endforelse
                </div>
            @endif
        </div>
    </div>
</div>
