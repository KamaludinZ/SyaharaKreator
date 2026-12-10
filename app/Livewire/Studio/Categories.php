<?php

namespace App\Livewire\Studio;

use App\Enums\ActiveStatus;
use App\Livewire\Concerns\HasNotice;
use App\Livewire\Concerns\RequiresCatalogAccess;
use App\Models\ActivityLog;
use App\Models\Category;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.studio')]
#[Title('Kategori')]
class Categories extends Component
{
    use HasNotice, RequiresCatalogAccess;

    public ?string $editingId = null;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public ?string $parent_id = null;

    public int $position = 0;

    public string $status = 'active';

    public function updatedName(string $value): void
    {
        if (! $this->editingId) {
            $this->slug = Str::slug($value);
        }
    }

    public function edit(string $id): void
    {
        $category = Category::findOrFail($id);
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->slug = $category->slug;
        $this->description = (string) $category->description;
        $this->parent_id = $category->parent_id;
        $this->position = $category->position;
        $this->status = $category->status->value;
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->reset(['editingId', 'name', 'slug', 'description', 'parent_id', 'position', 'status']);
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->slug = Str::lower(trim($this->slug));

        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'alpha_dash:ascii', 'max:140', Rule::unique('categories', 'slug')->ignore($this->editingId)],
            'description' => ['nullable', 'string', 'max:2000'],
            // Hanya dua tingkat: induk harus kategori utama, dan kategori yang punya
            // sub-kategori tidak boleh menjadi anak (mencegah lingkaran A→B→A).
            'parent_id' => [
                'nullable',
                Rule::exists('categories', 'id')->whereNull('parent_id'),
                Rule::notIn([$this->editingId]),
                function ($attribute, $value, $fail) {
                    if ($value && $this->editingId && Category::where('parent_id', $this->editingId)->exists()) {
                        $fail('Kategori ini punya sub-kategori, jadi tidak bisa dijadikan sub-kategori.');
                    }
                },
            ],
            'position' => ['integer', 'min:0', 'max:9999'],
            'status' => ['required', Rule::enum(ActiveStatus::class)],
        ], attributes: ['name' => 'nama', 'parent_id' => 'induk', 'position' => 'urutan']);

        $data['slug'] = Str::lower($data['slug']);
        $data['parent_id'] = $data['parent_id'] ?: null;

        $category = Category::updateOrCreate(['id' => $this->editingId], $data);
        ActivityLog::record($this->editingId ? 'category.updated' : 'category.created', $category);

        $this->notify('Kategori "'.$category->name.'" disimpan.');
        $this->cancel();
    }

    /** Kategori tidak dihapus, hanya diarsipkan (nonaktif), agar URL & relasi tetap aman. */
    public function toggleStatus(string $id): void
    {
        $category = Category::findOrFail($id);
        $category->update([
            'status' => $category->status === ActiveStatus::Active ? ActiveStatus::Inactive : ActiveStatus::Active,
        ]);
        ActivityLog::record('category.status', $category);
    }

    public function render()
    {
        return view('livewire.studio.categories', [
            'categories' => Category::with('parent')->withCount('products')->ordered()->get(),
            'parents' => Category::whereNull('parent_id')->where('id', '!=', $this->editingId)->ordered()->get(),
        ]);
    }
}
