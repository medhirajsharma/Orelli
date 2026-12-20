<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FoundersPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_uploads_founder_photos_for_the_story_page(): void
    {
        Storage::fake('public');
        $this->get('/our-story')->assertOk()->assertDontSee('/storage/story/');
        $admin = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.settings.update'), [
            'settings' => ['founders_title' => 'Founders Harsh & Sahil'],
            'founders_photo_file' => UploadedFile::fake()->image('a.jpg', 600, 600),
            'founders_photo_2_file' => UploadedFile::fake()->image('b.jpg', 600, 800),
        ])->assertSessionHasNoErrors();

        $urls = SiteSetting::query()->whereIn('key', ['founders_photo_url', 'founders_photo_2_url'])->pluck('value');
        $this->assertCount(2, $urls);
        $page = $this->get('/our-story')->assertOk();
        foreach ($urls as $url) {
            $this->assertStringStartsWith('/storage/story/', (string) $url);
            $page->assertSee($url);
        }
    }

    public function test_wrong_file_type_is_rejected_with_a_clear_message(): void
    {
        $this->actingAs(User::factory()->create())->post(route('admin.settings.update'), [
            'settings' => ['founders_title' => 'x'],
            'founders_photo_file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors(['founders_photo_file' => 'Founder photos must be JPG, PNG or WEBP.']);
    }
}
