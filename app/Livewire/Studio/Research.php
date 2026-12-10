<?php

namespace App\Livewire\Studio;

use App\Enums\ActiveStatus;
use App\Livewire\Concerns\HasNotice;
use App\Livewire\Concerns\RequiresContentAccess;
use App\Models\ActivityLog;
use App\Models\ResearchKeyword;
use App\Models\ResearchProject;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.studio')]
#[Title('Research Center')]
class Research extends Component
{
    use HasNotice, RequiresContentAccess;

    #[Url(as: 'proyek')]
    public ?string $projectId = null;

    // Proyek baru
    public string $name = '';

    public string $niche = '';

    // Keyword baru
    public string $keyword = '';

    public string $search_intent = '';

    public string $search_volume = '';

    public string $difficulty = '';

    public string $source = '';

    public string $measured_at = '';

    // Catatan manual
    public string $noteTitle = '';

    public string $noteBody = '';

    public string $projectNotes = '';

    // Kompetitor (diamati manual — tidak ada scraping otomatis)
    public string $compName = '';

    public string $compUrl = '';

    public string $compNotes = '';

    public string $compObservedAt = '';

    public function mount(): void
    {
        $this->loadNotes();
    }

    public function updatedProjectId(): void
    {
        $this->resetErrorBag();
        $this->loadNotes();
    }

    private function loadNotes(): void
    {
        $this->projectNotes = (string) $this->project()?->notes;
    }

    private function project(): ?ResearchProject
    {
        return $this->projectId ? ResearchProject::find($this->projectId) : null;
    }

    private function requireProject(): ResearchProject
    {
        return ResearchProject::findOrFail($this->projectId);
    }

    public function createProject(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'niche' => ['nullable', 'string', 'max:150'],
        ], attributes: ['name' => 'nama proyek']);

        $project = ResearchProject::create($data + ['status' => ActiveStatus::Active, 'created_by' => auth()->id()]);
        ActivityLog::record('research.project_created', $project);

        $this->reset('name', 'niche');
        $this->projectId = $project->id;
        $this->loadNotes();
        $this->notify('Proyek riset dibuat.');
    }

    public function toggleProject(): void
    {
        $project = $this->requireProject();
        $project->update(['status' => $project->status === ActiveStatus::Active ? ActiveStatus::Inactive : ActiveStatus::Active]);
        $this->notify($project->status === ActiveStatus::Active ? 'Proyek diaktifkan kembali.' : 'Proyek diarsipkan.');
    }

    public function saveNotes(): void
    {
        $this->validate(['projectNotes' => ['nullable', 'string', 'max:20000']]);
        $this->requireProject()->update(['notes' => $this->projectNotes ?: null]);
        $this->notify('Catatan proyek disimpan.');
    }

    public function addKeyword(): void
    {
        $project = $this->requireProject();
        $this->keyword = Str::lower(trim(preg_replace('/\s+/', ' ', $this->keyword)));
        $hasMetric = $this->search_volume !== '' || $this->difficulty !== '';

        $data = $this->validate([
            'keyword' => ['required', 'string', 'max:200', Rule::unique('research_keywords', 'keyword')->where('project_id', $project->id)],
            'search_intent' => ['nullable', Rule::in(array_keys(ResearchKeyword::INTENTS))],
            'search_volume' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'difficulty' => ['nullable', 'integer', 'min:0', 'max:100'],
            // Metrik wajib disertai sumber dan tanggal ukur agar tidak ada angka karangan.
            'source' => [$hasMetric ? 'required' : 'nullable', 'string', 'max:150'],
            'measured_at' => [$hasMetric ? 'required' : 'nullable', 'date', 'before_or_equal:today'],
        ], [
            'keyword.unique' => 'Keyword ini sudah ada di proyek.',
            'source.required' => 'Volume/difficulty wajib disertai sumber data (mis. Google Search Console).',
            'measured_at.required' => 'Isi tanggal data tersebut diambil.',
        ], ['search_volume' => 'volume', 'difficulty' => 'difficulty', 'source' => 'sumber', 'measured_at' => 'tanggal ukur']);

        $project->keywords()->create(collect($data)->map(fn ($v) => $v === '' ? null : $v)->all());

        $this->reset('keyword', 'search_intent', 'search_volume', 'difficulty', 'source', 'measured_at');
        $this->notify('Keyword ditambahkan.');
    }

    public function deleteKeyword(string $id): void
    {
        $this->requireProject()->keywords()->whereKey($id)->delete();
        $this->notify('Keyword dihapus.');
    }

    public function addCompetitor(): void
    {
        $project = $this->requireProject();
        $data = $this->validate([
            'compName' => ['required', 'string', 'max:150'],
            'compUrl' => ['nullable', 'url:https,http', 'max:2048'],
            'compNotes' => ['nullable', 'string', 'max:10000'],
            'compObservedAt' => ['nullable', 'date', 'before_or_equal:today'],
        ], attributes: ['compName' => 'nama kompetitor', 'compUrl' => 'URL', 'compNotes' => 'catatan', 'compObservedAt' => 'tanggal diamati']);

        $project->competitors()->create([
            'name' => $data['compName'],
            'url' => $data['compUrl'] ?: null,
            'notes' => $data['compNotes'] ?: null,
            'observed_at' => $data['compObservedAt'] ?: now(config('syahara.timezone'))->toDateString(),
        ]);
        $this->reset('compName', 'compUrl', 'compNotes', 'compObservedAt');
        $this->notify('Kompetitor ditambahkan.');
    }

    public function deleteCompetitor(string $id): void
    {
        $this->requireProject()->competitors()->whereKey($id)->delete();
        $this->notify('Kompetitor dihapus.');
    }

    public function addNote(): void
    {
        $project = $this->requireProject();
        $data = $this->validate([
            'noteTitle' => ['required', 'string', 'max:200'],
            'noteBody' => ['required', 'string', 'max:50000'],
        ], attributes: ['noteTitle' => 'judul catatan', 'noteBody' => 'isi catatan']);

        $project->results()->create([
            'result_type' => 'note', 'title' => $data['noteTitle'], 'data' => $data['noteBody'], 'created_by' => auth()->id(),
        ]);
        $this->reset('noteTitle', 'noteBody');
        $this->notify('Catatan riset disimpan.');
    }

    public function deleteResult(string $id): void
    {
        $this->requireProject()->results()->whereKey($id)->delete();
        $this->notify('Hasil riset dihapus.');
    }

    public function render()
    {
        $project = $this->project()?->load([
            'keywords' => fn ($q) => $q->orderBy('keyword'),
            'competitors' => fn ($q) => $q->orderBy('name'),
            'results' => fn ($q) => $q->with('creator')->latest(),
        ]);

        return view('livewire.studio.research', [
            'project' => $project,
            'projects' => ResearchProject::withCount(['keywords', 'results'])->orderBy('status')->latest()->get(),
            'intents' => ResearchKeyword::INTENTS,
        ]);
    }
}
