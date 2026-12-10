<?php

namespace App\Livewire\Studio;

use App\Livewire\Concerns\HasNotice;
use App\Livewire\Concerns\RequiresContentAccess;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.studio')]
#[Title('Media Library')]
class MediaLibrary extends Component
{
    use HasNotice, RequiresContentAccess, WithFileUploads, WithPagination;

    /** @var array<int, TemporaryUploadedFile> */
    public array $uploads = [];

    public ?string $editingId = null;

    public string $alt_text = '';

    public function save(): void
    {
        $this->validate([
            'uploads' => ['required', 'array', 'max:10'],
            // Hanya gambar raster (tanpa SVG, yang bisa berisi script), maks 5 MB.
            'uploads.*' => ['file', 'mimes:jpg,jpeg,png,webp,gif', 'mimetypes:image/jpeg,image/png,image/webp,image/gif', 'max:5120'],
        ], attributes: ['uploads' => 'file', 'uploads.*' => 'file']);

        foreach ($this->uploads as $file) {
            $size = @getimagesize($file->getRealPath()) ?: [null, null];
            $name = Str::ulid()->toBase32().'.'.$file->extension();
            $path = $file->storeAs('media/'.now()->format('Y/m'), Str::lower($name), 'public');

            $media = Media::create([
                'uploaded_by' => auth()->id(),
                'disk' => 'public',
                'file_path' => $path,
                'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'width' => $size[0],
                'height' => $size[1],
            ]);
            ActivityLog::record('media.uploaded', $media);
        }

        $this->notify(count($this->uploads).' file diunggah. Jangan lupa isi teks alternatif (alt text).');
        $this->reset('uploads');
    }

    public function edit(string $id): void
    {
        $media = Media::findOrFail($id);
        $this->editingId = $media->id;
        $this->alt_text = (string) $media->alt_text;
    }

    public function saveAlt(): void
    {
        $this->validate(['alt_text' => ['nullable', 'string', 'max:255']], attributes: ['alt_text' => 'alt text']);
        Media::findOrFail($this->editingId)->update(['alt_text' => $this->alt_text ?: null]);
        $this->reset(['editingId', 'alt_text']);
        $this->notify('Alt text disimpan.');
    }

    public function delete(string $id): void
    {
        $media = Media::findOrFail($id);

        if (Article::where('cover_media_id', $media->id)->exists()) {
            $this->notify('Gambar ini dipakai sebagai sampul artikel, jadi tidak dihapus.', 'error');

            return;
        }

        if (Article::whereLike('body', '%'.$media->file_path.'%')->exists()) {
            $this->notify('Gambar ini dipakai di dalam isi artikel, jadi tidak dihapus.', 'error');

            return;
        }

        Storage::disk($media->disk)->delete($media->file_path);
        ActivityLog::record('media.deleted', $media);
        $media->delete();
        $this->notify('Media dihapus.');
    }

    public function render()
    {
        return view('livewire.studio.media-library', [
            'items' => Media::latest()->paginate(24),
        ]);
    }
}
