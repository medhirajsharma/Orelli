<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\User;
use App\Services\BlogHtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        BlogPost::query()->delete(); // Remove the starter articles added by the migration.
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makePost(array $attributes = []): BlogPost
    {
        return BlogPost::query()->create([
            'title' => 'My Post',
            'slug' => 'my-post',
            'content' => '<p>Hello coffee</p>',
            'status' => BlogPost::PUBLISHED,
            'published_at' => now(),
            ...$attributes,
        ]);
    }

    public function test_starter_articles_are_complete_and_survive_the_sanitizer(): void
    {
        $migration = require database_path('migrations/2026_12_19_200000_add_starter_blog_posts.php');
        $migration->up();
        $migration->up(); // A second run must not duplicate anything.

        $this->assertSame(3, BlogPost::query()->published()->count());
        foreach (BlogPost::query()->get() as $post) {
            $this->assertFileExists(public_path(ltrim((string) $post->cover_image, '/')));
            $this->assertSame(strip_tags((string) $post->content), strip_tags(html_entity_decode((new BlogHtmlSanitizer)->clean($post->content))));
            $this->get('/blog/'.$post->slug)->assertOk()->assertSee($post->title);
        }
    }

    public function test_listing_shows_published_posts_only(): void
    {
        $this->makePost();
        $this->makePost(['title' => 'Secret Draft', 'slug' => 'secret', 'status' => BlogPost::DRAFT]);

        $this->get('/blog')->assertOk()->assertSee('My Post')->assertDontSee('Secret Draft');
    }

    public function test_listing_filters_by_category_and_paginates(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            $this->makePost(['title' => "Recipe No{$i}.", 'slug' => "recipe-{$i}", 'category' => 'Recipes', 'published_at' => now()->subDays($i)]);
        }
        $this->makePost(['title' => 'Basics One', 'slug' => 'basics', 'category' => 'Basics', 'published_at' => now()->subYear()]);

        $this->get('/blog?category=Basics')->assertOk()->assertSee('Basics One')->assertDontSee('Recipe No1.');
        $this->get('/blog')->assertSee('Recipe No1.')->assertDontSee('Recipe No11.');
        $this->get('/blog?page=2')->assertSee('Recipe No11.')->assertSee('/blog?page=2">', false);
    }

    public function test_empty_blog_has_a_friendly_page(): void
    {
        $this->get('/blog')->assertOk()->assertSee('Our first post is on its way');
    }

    public function test_draft_is_hidden_from_visitors_but_previewable_by_admin(): void
    {
        $this->makePost(['status' => BlogPost::DRAFT, 'published_at' => null]);

        $this->get('/blog/my-post')->assertNotFound();
        $this->actingAs(User::factory()->create())->get('/blog/my-post')
            ->assertOk()->assertSee('Draft preview')->assertSee('<meta name="robots" content="noindex">', false);
    }

    public function test_article_uses_seo_title_and_keywords(): void
    {
        $this->makePost(['seo_title' => 'Best Coffee Guide', 'seo_keywords' => 'coffee, capsules', 'excerpt' => 'Short summary']);

        $this->get('/blog/my-post')->assertOk()
            ->assertSee('<title>Best Coffee Guide</title>', false)
            ->assertSee('<meta name="keywords" content="coffee, capsules">', false)
            ->assertSee('<meta name="description" content="Short summary">', false)
            ->assertSee('/blog/my-post">', false);

        $this->get('/')->assertDontSee('name="keywords"', false);
    }

    public function test_admin_saves_a_draft_then_publishes_it(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $this->post('/admin/blog', [
            'title' => 'Cold Brew Tips', 'content' => '', 'status' => 'draft',
            'cover' => UploadedFile::fake()->image('cover.jpg', 800, 500),
        ])->assertSessionHasNoErrors();

        $post = BlogPost::query()->firstOrFail();
        $this->assertSame('cold-brew-tips', $post->slug);
        $this->assertNull($post->published_at);
        $this->assertStringStartsWith('/storage/blog/', (string) $post->cover_image);
        Storage::disk('public')->assertExists(substr((string) $post->cover_image, strlen('/storage/')));

        $this->post("/admin/blog/{$post->id}", ['title' => 'Cold Brew Tips', 'content' => '<p></p>', 'status' => 'published'])
            ->assertSessionHasErrors('content');

        $this->post("/admin/blog/{$post->id}", ['title' => 'Cold Brew Tips', 'content' => '<p>Use cold water.</p>', 'status' => 'published'])
            ->assertSessionHasNoErrors();
        $post->refresh();
        $this->assertTrue($post->isPublished());
        $this->assertNotNull($post->cover_image);
        $firstPublished = $post->published_at;

        $this->travel(3)->days();
        $this->post("/admin/blog/{$post->id}", ['title' => 'Cold Brew Tips', 'content' => '<p>x</p>', 'status' => 'draft', 'remove_cover' => '1']);
        $this->post("/admin/blog/{$post->id}", ['title' => 'Cold Brew Tips', 'content' => '<p>x</p>', 'status' => 'published']);
        $post->refresh();
        $this->assertNull($post->cover_image);
        $this->assertEquals($firstPublished, $post->published_at);
    }

    public function test_page_links_are_unique_and_work_for_hindi_titles(): void
    {
        $this->actingAs(User::factory()->create());
        $this->makePost();

        $this->post('/admin/blog', ['title' => 'My Post', 'status' => 'draft']);
        $this->assertTrue(BlogPost::query()->where('slug', 'my-post-2')->exists());

        $this->post('/admin/blog', ['title' => 'घर पर कॉफ़ी', 'status' => 'draft'])->assertSessionHasNoErrors();
        $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', BlogPost::query()->latest('id')->firstOrFail()->slug);

        $this->post('/admin/blog', ['title' => 'Other', 'slug' => 'my-post', 'status' => 'draft'])->assertSessionHasErrors('slug');
        $this->post('/admin/blog', ['title' => 'Other', 'slug' => 'Bad Slug!', 'status' => 'draft'])->assertSessionHasErrors('slug');
    }

    public function test_sanitizer_keeps_editor_formatting_and_drops_scripts(): void
    {
        $clean = (new BlogHtmlSanitizer)->clean(
            '<h2 style="text-align: center; position: fixed">Hi</h2><script>alert(1)</script>'
            .'<p><strong>b</strong> <em>i</em> <u>u</u> <s>s</s> <span style="color: #ff0000; font-size: 20px; background: url(//x)">c</span> <mark style="background-color: rgb(255, 229, 138)">m</mark></p>'
            .'<img src="/storage/blog/a.jpg" alt="A" width="300" onerror="alert(1)"><img src="data:image/png;base64,AAAA">'
            .'<a href="javascript:alert(1)">x</a><a href="/blends">y</a><table><tbody><tr><td colspan="2">t</td></tr></tbody></table><iframe src="//x"></iframe>'
        );

        foreach (['text-align: center', '<strong>b</strong>', '<em>i</em>', '<u>u</u>', '<s>s</s>', 'color: #ff0000; font-size: 20px', 'background-color: rgb(255, 229, 138)', 'src="/storage/blog/a.jpg"', 'width="300"', 'href="/blends"', 'colspan="2"'] as $kept) {
            $this->assertStringContainsString($kept, $clean);
        }
        foreach (['script', 'alert', 'onerror', 'javascript', 'position', 'url(', 'iframe', 'data:'] as $dropped) {
            $this->assertStringNotContainsString($dropped, $clean);
        }
    }

    public function test_article_images_upload_for_admin_only(): void
    {
        Storage::fake('public');
        $this->postJson('/admin/blog/images', ['image' => UploadedFile::fake()->image('a.png')])->assertUnauthorized();

        $this->actingAs(User::factory()->create());
        $url = $this->postJson('/admin/blog/images', ['image' => UploadedFile::fake()->image('a.png')])->assertOk()->json('url');
        $this->assertStringStartsWith('/storage/blog/', $url);
        $this->postJson('/admin/blog/images', ['image' => UploadedFile::fake()->create('a.svg', 5, 'image/svg+xml')])->assertUnprocessable();
    }

    public function test_admin_list_and_delete(): void
    {
        $post = $this->makePost();
        $this->get('/admin/blog')->assertRedirect();

        $this->actingAs(User::factory()->create());
        $this->get('/admin/blog')->assertOk();
        $this->get("/admin/blog/{$post->id}/edit")->assertOk();
        $this->delete("/admin/blog/{$post->id}")->assertRedirect('/admin/blog');
        $this->assertSame(0, BlogPost::query()->count());
    }
}
