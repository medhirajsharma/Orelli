<?php

namespace Tests\Feature;

use App\Models\Blend;
use App\Models\SiteSetting;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StarterContentMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OrelliDataSeeder::class);
    }

    private function runStarterMigration(): void
    {
        $migration = require database_path('migrations/2026_12_12_300000_add_starter_hero_slides_and_discovery_bundle.php');
        $migration->up();
    }

    public function test_it_adds_three_slides_and_a_discovery_bundle_of_all_single_blends(): void
    {
        $singles = Blend::query()->where('product_type', 'single')->where('is_active', true)->get();

        $this->runStarterMigration();

        $slides = json_decode((string) SiteSetting::query()->where('key', 'hero_slides_json')->value('value'), true);
        $this->assertCount(3, $slides);
        foreach ($slides as $slide) {
            $this->assertFileExists(public_path(ltrim($slide['desktop_image'], '/')));
            $this->assertFileExists(public_path(ltrim($slide['mobile_image'], '/')));
        }

        $bundle = Blend::query()->where('slug', 'orelli-discovery-bundle')->firstOrFail();
        $this->assertSame('bundle', $bundle->product_type);
        $this->assertCount($singles->count(), $bundle->bundle_items);
        $this->assertSame($singles->sum('pieces_count'), $bundle->pieces_count);
        $this->assertSame((int) $singles->sum('price'), $bundle->mrp);
        $this->assertLessThan($bundle->mrp, $bundle->price);
        $this->assertFalse($bundle->allow_in_builder);
    }

    public function test_it_never_overwrites_existing_slides_or_duplicates_the_bundle(): void
    {
        $own = [['desktop_image' => '/storage/hero/client.jpg', 'title' => 'Client slide', 'active' => true]];
        SiteSetting::query()->where('key', 'hero_slides_json')->update(['value' => json_encode($own)]);

        $this->runStarterMigration();
        $this->runStarterMigration();

        $slides = json_decode((string) SiteSetting::query()->where('key', 'hero_slides_json')->value('value'), true);
        $this->assertSame('Client slide', $slides[0]['title']);
        $this->assertCount(1, $slides);
        $this->assertSame(1, Blend::query()->where('slug', 'orelli-discovery-bundle')->count());
    }

    public function test_bundle_is_sold_but_kept_out_of_the_signature_blends_strip_and_footer(): void
    {
        $this->runStarterMigration();
        $singleCount = Blend::query()->where('product_type', 'single')->where('is_active', true)->count();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Our '.$singleCount.' Blends', $html);
        $this->assertStringNotContainsString('Discovery Bundle (', $html); // footer list item format "Name (9/13)"
        $this->assertStringContainsString('"Discovery Bundle"', $html); // still in the product data for the shop grid
        $this->get('/product/orelli-discovery-bundle')->assertOk();
    }
}
