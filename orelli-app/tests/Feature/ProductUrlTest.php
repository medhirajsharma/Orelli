<?php

namespace Tests\Feature;

use App\Models\Blend;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductUrlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OrelliDataSeeder::class);
    }

    public function test_product_page_is_served_at_clean_slug_url_with_its_own_meta(): void
    {
        $blend = Blend::query()->where('is_active', true)->firstOrFail();

        $this->get('/product/'.$blend->slug)
            ->assertOk()
            ->assertSee('<title>'.e($blend->name), false)
            ->assertSee('/product/'.$blend->slug.'"', false);
    }

    public function test_unknown_or_hidden_product_slug_returns_404(): void
    {
        $this->get('/product/does-not-exist')->assertNotFound();

        $blend = Blend::query()->firstOrFail();
        $blend->update(['is_active' => false]);
        $this->get('/product/'.$blend->slug)->assertNotFound();
    }
}
