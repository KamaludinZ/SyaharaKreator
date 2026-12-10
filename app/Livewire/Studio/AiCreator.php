<?php

namespace App\Livewire\Studio;

use App\Enums\ArticleType;
use App\Enums\GenerationStatus;
use App\Livewire\Concerns\HasNotice;
use App\Livewire\Concerns\RequiresContentAccess;
use App\Models\AiGeneration;
use App\Models\Article;
use App\Models\Product;
use App\Models\ResearchProject;
use App\Modules\AI\AiBudget;
use App\Modules\AI\AiProviderFactory;
use App\Modules\AI\AiStudio;
use App\Modules\AI\AiTask;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.studio')]
#[Title('AI Creator Studio')]
class AiCreator extends Component
{
    use HasNotice, RequiresContentAccess, WithPagination;

    #[Url]
    public string $task = 'keyword';

    public string $provider = '';

    /** Isi form sesuai jenis tugas. */
    public array $form = [];

    #[Url(as: 'hasil')]
    public ?string $selected = null;

    public function mount(): void
    {
        if (! AiTask::tryFrom($this->task)) {
            $this->task = AiTask::Keyword->value;
        }
        $this->provider = (string) config('ai.default_provider');
        $this->form = ['article_type' => ArticleType::Guide->value, 'product_ids' => []];
    }

    public function updatedTask(): void
    {
        if (! AiTask::tryFrom($this->task)) {
            $this->task = AiTask::Keyword->value;
        }
        $this->resetErrorBag();
    }

    public function generate(AiStudio $studio): void
    {
        $task = AiTask::from($this->task);

        $rules = ['provider' => ['required', Rule::in(array_keys(AiProviderFactory::available()))]];
        foreach ($task->rules() as $field => $r) {
            $rules["form.{$field}"] = array_map(
                fn ($rule) => is_string($rule) && str_starts_with($rule, 'required_without:') ? 'required_without:form.'.substr($rule, 17) : $rule,
                $r,
            );
        }

        $this->validate($rules, attributes: [
            'form.topic' => 'topik', 'form.name' => 'nama produk', 'form.product_id' => 'produk',
            'form.keyword_cluster' => 'cluster keyword', 'form.title' => 'judul', 'form.brief' => 'brief',
            'form.article_id' => 'artikel', 'form.article_type' => 'jenis artikel',
            'form.product_ids' => 'produk yang dibandingkan', 'form.channel' => 'kanal',
            'form.competitor' => 'nama pesaing', 'form.competitor_content' => 'konten pesaing',
        ]);

        // Hanya simpan field milik tugas ini, apa adanya dari form.
        $input = array_intersect_key($this->form, $task->rules());

        $generation = $studio->start(auth()->user(), $task, $this->provider, $input);

        $this->selected = $generation->id;
        $this->notify($generation->status->isPending()
            ? 'Permintaan dikirim ke AI. Hasil akan muncul otomatis di bawah.'
            : 'Permintaan AI selesai diproses.');
    }

    public ?string $researchProject = null;

    /** Simpan hasil AI yang berhasil ke proyek di Research Center. */
    public function saveToResearch(): void
    {
        $generation = $this->visibleGenerations()->where('status', GenerationStatus::Succeeded)->findOrFail($this->selected);
        $this->validate(['researchProject' => ['required', 'exists:research_projects,id']], attributes: ['researchProject' => 'proyek riset']);

        $project = ResearchProject::findOrFail($this->researchProject);
        if ($project->results()->where('generation_id', $generation->id)->exists()) {
            $this->notify('Hasil ini sudah tersimpan di proyek tersebut.', 'error');

            return;
        }

        $project->results()->create([
            'result_type' => $generation->task_type->value,
            'title' => $generation->task_type->label().' · '.$generation->created_at->timezone(config('syahara.timezone'))->format('d/m/Y H:i'),
            'data' => $generation->output,
            'generation_id' => $generation->id,
            'created_by' => auth()->id(),
        ]);
        $this->notify('Hasil disimpan ke proyek riset "'.$project->name.'".');
    }

    public function show(string $id): void
    {
        $this->selected = $id;
    }

    protected function visibleGenerations()
    {
        return AiGeneration::query()
            ->when(! Gate::allows('publish-articles'), fn ($q) => $q->where('user_id', auth()->id()));
    }

    public function render(AiBudget $budget)
    {
        $task = AiTask::from($this->task);
        $generations = $this->visibleGenerations()->with(['user', 'model', 'provider'])->latest()->paginate(10);
        $current = $this->selected
            ? $this->visibleGenerations()->with(['model', 'provider', 'prompt', 'article', 'usage'])->find($this->selected)
            : null;

        $hasPending = $this->visibleGenerations()
            ->whereIn('status', [GenerationStatus::Queued, GenerationStatus::Running])
            ->exists();

        return view('livewire.studio.ai-creator', [
            'currentTask' => $task,
            'tasks' => AiTask::cases(),
            'providers' => collect(AiProviderFactory::available())
                ->map(fn ($name, $key) => ['name' => $name, 'model' => config("ai.providers.{$key}.model"), 'ready' => AiProviderFactory::isConfigured($key)]),
            'generations' => $generations,
            'current' => $current,
            'hasPending' => $hasPending,
            'spent' => $budget->spentThisMonthIdr(),
            'limit' => $budget->limitIdr(),
            'remaining' => $budget->remainingIdr(),
            'articles' => in_array($task, [AiTask::SeoAudit, AiTask::Social, AiTask::Refresh], true) ? Article::latest('updated_at')->limit(100)->get(['id', 'title', 'status']) : collect(),
            'products' => in_array($task, [AiTask::Product, AiTask::Comparison, AiTask::Social], true) ? Product::orderBy('name')->limit(300)->get(['id', 'name']) : collect(),
            'articleTypes' => ArticleType::cases(),
            'researchProjects' => ResearchProject::where('status', 'active')->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
