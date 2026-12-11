<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HeroSliderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OrelliDataSeeder::class);
    }

    private function setSlides(array $slides): void
    {
        SiteSetting::query()->where('key', 'hero_slides_json')->update(['value' => json_encode($slides)]);
    }

    public function test_classic_hero_is_shown_when_there_are_no_slides(): void
    {
        $this->setSlides([]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('id="heroSlider"', false)
            ->assertSee('img-hero', false);
    }

    public function test_active_slides_render_a_full_width_slider_with_mobile_images(): void
    {
        $this->setSlides([
            ['desktop_image' => '/storage/hero/one-d.jpg', 'mobile_image' => '/storage/hero/one-m.jpg', 'title' => 'Fresh Roast', 'title_italic' => 'daily.', 'subtitle' => 'Small batch coffee', 'button_label' => 'Shop Now', 'button_link' => '/blends', 'text_position' => 'center', 'text_theme' => 'light', 'active' => true],
            ['desktop_image' => '/storage/hero/two-d.jpg', 'mobile_image' => '', 'title' => '', 'button_link' => '/custom-pack', 'active' => true],
            ['desktop_image' => '/storage/hero/hidden.jpg', 'title' => 'Hidden slide', 'active' => false],
            ['desktop_image' => '', 'title' => 'No image slide', 'active' => true],
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('id="heroSlider"', $html);
        $this->assertStringContainsString('srcset="/storage/hero/one-m.jpg"', $html);
        $this->assertStringContainsString('src="/storage/hero/one-d.jpg"', $html);
        $this->assertStringContainsString('src="/storage/hero/two-d.jpg"', $html);
        $this->assertStringContainsString('Fresh Roast', $html);
        $this->assertStringContainsString('Shop Now', $html);
        $this->assertStringContainsString('href="/custom-pack" class="absolute inset-0"', $html);
        $this->assertStringNotContainsString('Hidden slide', $html);
        $this->assertStringNotContainsString('No image slide', $html);
        $this->assertSame(2, substr_count($html, ' data-hero-slide>'));
        $this->assertStringNotContainsString('class="img-hero', $html);
    }

    public function test_unsafe_slide_links_and_text_are_not_rendered_raw(): void
    {
        $this->setSlides([
            ['desktop_image' => '/storage/hero/a.jpg', 'title' => '<script>alert(1)</script>', 'button_label' => 'Go', 'button_link' => 'javascript:alert(1)', 'active' => true],
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('javascript:alert(1)', $html);
    }

    public function test_admin_can_save_slides_with_uploaded_desktop_and_mobile_images(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $slides = [
            ['desktop_image' => '', 'mobile_image' => '', 'title' => 'Slide A', 'text_position' => 'sideways', 'text_theme' => 'dark', 'active' => true, 'junk' => 'x'],
            ['desktop_image' => '/storage/hero/keep.jpg', 'mobile_image' => '', 'title' => 'Slide B', 'active' => false],
        ];

        $this->actingAs($user)->post(route('admin.settings.update'), [
            'settings' => ['hero_slides_json' => json_encode($slides)],
            'hero_slide_desktop' => [0 => UploadedFile::fake()->image('a-desktop.jpg', 1920, 700)],
            'hero_slide_mobile' => [0 => UploadedFile::fake()->image('a-mobile.jpg', 1080, 1350), 1 => UploadedFile::fake()->image('b-mobile.jpg', 1080, 1350)],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $saved = json_decode((string) SiteSetting::query()->where('key', 'hero_slides_json')->value('value'), true);

        $this->assertCount(2, $saved);
        $this->assertStringStartsWith('/storage/hero/', $saved[0]['desktop_image']);
        $this->assertStringStartsWith('/storage/hero/', $saved[0]['mobile_image']);
        $this->assertSame('/storage/hero/keep.jpg', $saved[1]['desktop_image']);
        $this->assertStringStartsWith('/storage/hero/', $saved[1]['mobile_image']);
        $this->assertSame('left', $saved[0]['text_position']);
        $this->assertSame('dark', $saved[0]['text_theme']);
        $this->assertFalse($saved[1]['active']);
        $this->assertArrayNotHasKey('junk', $saved[0]);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $saved[0]['desktop_image']));
    }

    public function test_slide_uploads_must_be_images(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('admin.settings.update'), [
            'settings' => ['hero_slides_json' => json_encode([['desktop_image' => '', 'active' => true]])],
            'hero_slide_desktop' => [0 => UploadedFile::fake()->create('evil.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrors('hero_slide_desktop.0');
    }
}
