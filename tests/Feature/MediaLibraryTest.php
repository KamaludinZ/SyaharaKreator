<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Studio\MediaLibrary;
use App\Models\Article;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs(User::factory()->role(UserRole::Editor)->create());
    }

    public function test_editor_can_upload_image_and_set_alt_text(): void
    {
        Livewire::test(MediaLibrary::class)
            ->set('uploads', [UploadedFile::fake()->image('keyboard.jpg', 800, 600)])
            ->call('save')
            ->assertHasNoErrors();

        $media = Media::first();
        $this->assertSame(800, $media->width);
        Storage::disk('public')->assertExists($media->file_path);
        $this->assertStringNotContainsString('keyboard', $media->file_path);

        Livewire::test(MediaLibrary::class)->call('edit', $media->id)->set('alt_text', 'Keyboard mekanik')->call('saveAlt');
        $this->assertSame('Keyboard mekanik', $media->fresh()->alt_text);
    }

    public function test_svg_and_non_images_are_rejected(): void
    {
        Livewire::test(MediaLibrary::class)
            ->set('uploads', [UploadedFile::fake()->createWithContent('x.svg', '<svg onload="alert(1)"></svg>')])
            ->call('save')
            ->assertHasErrors('uploads.0');

        Livewire::test(MediaLibrary::class)
            ->set('uploads', [UploadedFile::fake()->create('shell.php', 10, 'image/png')])
            ->call('save')
            ->assertHasErrors('uploads.0');

        $this->assertSame(0, Media::count());
    }

    public function test_oversized_upload_is_rejected(): void
    {
        Livewire::test(MediaLibrary::class)
            ->set('uploads', [UploadedFile::fake()->image('besar.jpg')->size(6000)])
            ->call('save')
            ->assertHasErrors('uploads.0');
    }

    public function test_cover_image_cannot_be_deleted(): void
    {
        $media = Media::create(['disk' => 'public', 'file_path' => 'media/a.jpg', 'original_name' => 'a.jpg', 'mime_type' => 'image/jpeg', 'file_size' => 100]);
        Article::factory()->create(['cover_media_id' => $media->id]);

        Livewire::test(MediaLibrary::class)->call('delete', $media->id)->assertSee('dipakai sebagai sampul');
        $this->assertModelExists($media);
    }
}
