<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Studio\Articles\Form;
use App\Models\AffiliateLink;
use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ArticleTest extends TestCase
{
    use RefreshDatabase;

    private function longBody(): string
    {
        return "## Cara memilih\n\n".str_repeat('Isi panduan yang bermanfaat untuk pembaca. ', 10);
    }

    public function test_editor_can_write_draft_and_submit_but_not_publish(): void
    {
        $editor = User::factory()->role(UserRole::Editor)->create();
        $this->actingAs($editor);

        Livewire::test(Form::class)
            ->set('title', 'Cara Memilih Keyboard Kerja')
            ->set('body', $this->longBody())
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $article = Article::firstWhere('slug', 'cara-memilih-keyboard-kerja');
        $this->assertSame('draft', $article->status->value);
        $this->assertSame($editor->id, $article->author_id);
        $this->assertSame(1, $article->versions()->count());

        Livewire::test(Form::class, ['article' => $article])->call('submitForReview')->assertHasNoErrors();
        $this->assertSame('review', $article->fresh()->status->value);

        Livewire::test(Form::class, ['article' => $article->fresh()])->call('publish')->assertForbidden();
        $this->assertSame('review', $article->fresh()->status->value);
        $this->get('/artikel/'.$article->slug)->assertNotFound();
    }

    public function test_admin_publishes_and_article_goes_live(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $article = Article::factory()->create(['status' => 'review', 'body' => $this->longBody()]);

        Livewire::actingAs($admin)->test(Form::class, ['article' => $article])->call('publish')->assertHasNoErrors();

        $article->refresh();
        $this->assertTrue($article->isLive());
        $this->assertSame($admin->id, $article->approved_by);
        $this->get('/artikel/'.$article->slug)->assertOk()->assertSee($article->title);
        $this->get('/artikel')->assertSee($article->title);
        $this->get('/')->assertSee($article->title);
    }

    public function test_too_short_article_cannot_be_published(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $article = Article::factory()->create(['body' => 'pendek']);

        Livewire::actingAs($admin)->test(Form::class, ['article' => $article])->call('publish')->assertHasErrors('body');
        $this->assertSame('draft', $article->fresh()->status->value);
    }

    public function test_scheduled_article_is_hidden_until_its_time(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $article = Article::factory()->create(['body' => $this->longBody()]);

        Livewire::actingAs($admin)->test(Form::class, ['article' => $article])
            ->set('publish_at', now(config('syahara.timezone'))->addDay()->format('Y-m-d\TH:i'))
            ->call('publish')->assertHasNoErrors()->assertSee('dijadwalkan');

        $this->assertTrue($article->fresh()->isScheduled());
        $this->get('/artikel/'.$article->slug)->assertNotFound();

        $this->travel(2)->days();
        $this->get('/artikel/'.$article->slug)->assertOk();
    }

    public function test_editor_cannot_edit_published_article(): void
    {
        $article = Article::factory()->published()->create();
        $editor = User::factory()->role(UserRole::Editor)->create();

        Livewire::actingAs($editor)->test(Form::class, ['article' => $article])
            ->set('title', 'Diubah editor')->call('save')->assertForbidden();
        $this->assertNotSame('Diubah editor', $article->fresh()->title);
    }

    public function test_each_change_creates_a_version_and_old_version_can_be_loaded(): void
    {
        $this->actingAs(User::factory()->create());
        $article = Article::factory()->create(['body' => 'versi satu']);

        $component = Livewire::test(Form::class, ['article' => $article])->call('save');
        $component->set('body', 'versi dua')->call('save');
        $component->call('save'); // tanpa perubahan: tidak menambah versi

        $this->assertSame(2, $article->versions()->count());
        $first = $article->versions()->where('version', 1)->first();

        $component->call('restoreVersion', $first->id)->assertSet('body', 'versi satu');
    }

    public function test_changing_slug_of_live_article_creates_301_redirect(): void
    {
        $this->actingAs(User::factory()->create());
        $article = Article::factory()->published()->create(['slug' => 'judul-lama']);

        Livewire::test(Form::class, ['article' => $article])->set('slug', 'judul-baru')->call('save')->assertHasNoErrors();

        auth()->logout();
        $this->get('/artikel/judul-lama')->assertStatus(301)->assertRedirect(route('article.show', 'judul-baru'));
        $this->get('/artikel/judul-baru')->assertOk();
    }

    public function test_markdown_body_cannot_inject_scripts(): void
    {
        $article = Article::factory()->published()->create([
            'body' => "Halo <script>alert('x')</script>\n\n[klik](javascript:alert(1))\n\n<img src=x onerror=alert(1)>",
        ]);

        $this->get('/artikel/'.$article->slug)->assertOk()
            ->assertDontSee("<script>alert('x')</script>", false)
            ->assertDontSee('javascript:alert', false)
            ->assertDontSee('onerror', false);
    }

    public function test_article_with_affiliate_products_shows_disclosure_and_sponsored_link(): void
    {
        $link = AffiliateLink::factory()->create();
        $article = Article::factory()->published()->create();
        $article->products()->attach($link->product_id, ['position' => 1]);

        $this->get('/artikel/'.$article->slug)->assertOk()
            ->assertSee('Pengungkapan:')
            ->assertSee('/go/'.$link->id)
            ->assertSee('rel="sponsored nofollow noopener"', false);
    }

    public function test_seo_metadata_noindex_and_sitemap(): void
    {
        $visible = Article::factory()->published()->create();
        $hidden = Article::factory()->published()->create();
        $hidden->seo()->create(['noindex' => true, 'meta_title' => 'Judul SEO khusus']);
        $draft = Article::factory()->create();

        $this->get('/artikel/'.$hidden->slug)->assertSee('Judul SEO khusus');

        $this->get('/sitemap.xml')
            ->assertSee(route('article.show', $visible->slug))
            ->assertDontSee(route('article.show', $hidden->slug))
            ->assertDontSee(route('article.show', $draft->slug));
    }

    public function test_article_page_has_article_schema(): void
    {
        $article = Article::factory()->published()->create();

        $this->get('/artikel/'.$article->slug)->assertSee('"@type":"Article"', false);
    }

    public function test_unknown_path_is_404(): void
    {
        $this->get('/tidak-pernah-ada')->assertNotFound();
    }
}
