<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BundleBannerPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_banner_switches_to_the_uploaded_desktop_and_mobile_photos(): void
    {
        Storage::fake('public');
        $this->get('/')->assertOk()->assertSee('id="buildPromo"', false)->assertDontSee('/storage/banners/');

        $this->actingAs(User::factory()->create())->post(route('admin.settings.update'), [
            'settings' => ['build_promo_title' => 'Build Your Own Bundle'],
            'build_promo_image_file' => UploadedFile::fake()->image('d.jpg', 1920, 700),
            'build_promo_image_mobile_file' => UploadedFile::fake()->image('m.jpg', 1080, 1350),
        ])->assertSessionHasNoErrors();

        $urls = SiteSetting::query()->whereIn('key', ['build_promo_image_url', 'build_promo_image_mobile_url'])->pluck('value', 'key');
        $html = (string) $this->get('/')->assertOk()->assertSee('Build Your Own Bundle')->getContent();
        $this->assertStringContainsString('<img src="'.$urls['build_promo_image_url'].'"', $html);
        $this->assertStringContainsString('srcset="'.$urls['build_promo_image_mobile_url'].'"', $html);
        $this->assertSame(1, substr_count($html, 'id="buildPromo"'));
    }
}
