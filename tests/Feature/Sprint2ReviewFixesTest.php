<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Studio\Articles\Form;
use App\Livewire\Studio\MediaLibrary;
use App\Models\Article;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Tes regresi untuk temuan code review Sprint 2. */
class Sprint2ReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    private function longBody(): string
    {
        return "## Bagian\n\n".str_repeat('Isi panduan yang bermanfaat untuk pembaca. ', 10);
    }

    public function test_uppercase_duplicate_slug_gives_validation_error(): void
    {
        $this->actingAs(User::factory()->create());
        Article::factory()->create(['slug' => 'cara-memilih']);

        Livewire::test(Form::class)->set('title', 'Lain')->set('slug', 'Cara-Memilih')->call('save')
            ->assertHasErrors(['slug' => 'unique']);
    }

    public function test_stale_form_cannot_overwrite_newer_changes(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $article = Article::factory()->create(['status' => 'review', 'body' => $this->longBody()]);
        $this->actingAs($admin);

        $adminForm = Livewire::test(Form::class, ['article' => $article]);
        $editorForm = Livewire::test(Form::class, ['article' => $article]);

        // Admin menyimpan dulu (membuat versi 1), lalu editor masih memakai form lama.
        $adminForm->call('save')->assertHasNoErrors();
        $editorForm->set('body', $this->longBody().' koreksi')->call('save')->assertHasErrors('status');

        // Form admin yang masih baru tetap bisa menerbitkan.
        $adminForm->call('publish')->assertHasNoErrors();
        $this->assertTrue($article->fresh()->isLive());
    }

    public function test_workflow_actions_need_an_existing_article_and_correct_status(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $this->actingAs($admin);

        Livewire::test(Form::class)->call('unpublish')->assertNotFound();

        $archived = Article::factory()->create(['status' => 'archived']);
        Livewire::test(Form::class, ['article' => $archived])->call('unpublish')->assertHasErrors('status');
        $this->assertSame('archived', $archived->fresh()->status->value);
    }

    public function test_odd_tags_are_handled(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Form::class)->set('title', 'Tag Uji')->set('tags', '0, ++, 🙂, Keyboard, keyboard')->call('save')->assertHasNoErrors();

        $tags = Article::firstWhere('slug', 'tag-uji')->tags->pluck('slug')->sort()->values()->all();
        $this->assertSame(['0', 'keyboard'], $tags);
    }

    public function test_image_used_in_article_body_cannot_be_deleted(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Editor)->create());
        $media = Media::create(['disk' => 'public', 'file_path' => 'media/2026/12/abc.jpg', 'original_name' => 'a.jpg', 'mime_type' => 'image/jpeg', 'file_size' => 100]);
        Article::factory()->published()->create(['body' => '![foto](/storage/media/2026/12/abc.jpg)']);

        Livewire::test(MediaLibrary::class)->call('delete', $media->id)->assertSee('dipakai di dalam isi artikel');
        $this->assertModelExists($media);
    }

    public function test_head_request_to_old_slug_redirects(): void
    {
        $this->actingAs(User::factory()->create());
        $article = Article::factory()->published()->create(['slug' => 'lama']);
        Livewire::test(Form::class, ['article' => $article])->set('slug', 'baru')->call('save');
        auth()->logout();

        $this->call('HEAD', '/artikel/lama')->assertStatus(301);
    }
}
