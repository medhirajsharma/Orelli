<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_posts', function (Blueprint $table) {
            $table->id();
            $table->string('title', 180);
            $table->string('slug', 180)->unique();
            $table->string('excerpt', 300)->nullable();
            $table->longText('content')->nullable();
            $table->string('cover_image', 500)->nullable();
            $table->string('cover_alt', 180)->nullable();
            $table->string('category', 60)->nullable()->index();
            $table->string('author', 80)->nullable();
            $table->string('seo_title', 120)->nullable();
            $table->string('seo_keywords', 300)->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at']);
        });

        $this->addMenuLink();
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
    }

    /**
     * Adds "Blog" to the saved header menu (before FAQs when present). The admin can rename, hide or move it.
     */
    private function addMenuLink(): void
    {
        $menu = json_decode((string) DB::table('site_settings')->where('key', 'header_menu_json')->value('value'), true);
        if (! is_array($menu) || $menu === [] || in_array('/blog', array_column($menu, 'href'), true)) {
            return;
        }

        $position = count($menu);
        foreach (array_values($menu) as $idx => $item) {
            if (in_array($item['href'] ?? '', ['/faqs', '#faqs'], true)) {
                $position = $idx;
                break;
            }
        }
        array_splice($menu, $position, 0, [['label' => 'Blog', 'href' => '/blog', 'visible' => true, 'is_quiz' => false]]);

        DB::table('site_settings')->where('key', 'header_menu_json')->update([
            'value' => json_encode($menu, JSON_UNESCAPED_UNICODE),
        ]);
    }
};
