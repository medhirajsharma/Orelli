<?php

namespace Tests\Feature;

use App\Models\Blend;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeProductPhotosTest extends TestCase
{
    use RefreshDatabase;

    public function test_cards_use_the_first_gallery_photo_until_a_main_photo_is_uploaded(): void
    {
        $this->get('/')->assertOk();
        $blend = Blend::query()->orderBy('id')->firstOrFail();

        $blend->update(['image_url' => '', 'gallery_images' => ['', '/storage/a.webp', '/storage/b.webp']]);
        $this->assertSame('/storage/a.webp', $blend->displayImage());
        $this->get('/product/'.$blend->slug)->assertOk()->assertSee('/storage/a.webp');

        $blend->update(['image_url' => '/storage/main.webp']);
        $this->assertSame('/storage/main.webp', $blend->displayImage());

        $blend->update(['image_url' => null, 'gallery_images' => null]);
        $this->assertNull($blend->displayImage());
    }

    public function test_signature_blends_section_is_gone_and_its_links_reach_the_shop_section(): void
    {
        $html = (string) $this->get('/')->assertOk()->assertDontSee('Our 5 Signature Blends')->getContent();

        $this->assertSame(1, substr_count($html, 'id="series"'));
        $this->assertGreaterThan(strpos($html, 'id="series"'), strpos($html, 'id="homeProductsGrid-v3"'));
    }
}
