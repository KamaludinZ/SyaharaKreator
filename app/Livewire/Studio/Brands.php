<?php

namespace App\Livewire\Studio;

use App\Livewire\Concerns\HasNotice;
use App\Livewire\Concerns\RequiresCatalogAccess;
use App\Models\ActivityLog;
use App\Models\Brand;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.studio')]
#[Title('Brand')]
class Brands extends Component
{
    use HasNotice, RequiresCatalogAccess;

    public ?string $editingId = null;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public function updatedName(string $value): void
    {
        if (! $this->editingId) {
            $this->slug = Str::slug($value);
        }
    }

    public function edit(string $id): void
    {
        $brand = Brand::findOrFail($id);
        $this->editingId = $brand->id;
        $this->name = $brand->name;
        $this->slug = $brand->slug;
        $this->description = (string) $brand->description;
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->reset(['editingId', 'name', 'slug', 'description']);
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->slug = Str::lower(trim($this->slug));

        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'alpha_dash:ascii', 'max:140', Rule::unique('brands', 'slug')->ignore($this->editingId)],
            'description' => ['nullable', 'string', 'max:2000'],
        ], attributes: ['name' => 'nama']);

        $data['slug'] = Str::lower($data['slug']);
        $brand = Brand::updateOrCreate(['id' => $this->editingId], $data);
        ActivityLog::record($this->editingId ? 'brand.updated' : 'brand.created', $brand);

        $this->notify('Brand "'.$brand->name.'" disimpan.');
        $this->cancel();
    }

    public function delete(string $id): void
    {
        $brand = Brand::withCount('products')->findOrFail($id);

        if ($brand->products_count > 0) {
            $this->notify('Brand masih dipakai oleh '.$brand->products_count.' produk, jadi tidak dihapus.', 'error');

            return;
        }

        ActivityLog::record('brand.deleted', $brand);
        $brand->delete();
    }

    public function render()
    {
        return view('livewire.studio.brands', [
            'brands' => Brand::withCount('products')->orderBy('name')->get(),
        ]);
    }
}
