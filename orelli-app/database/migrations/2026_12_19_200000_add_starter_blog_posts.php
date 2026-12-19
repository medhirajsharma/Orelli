<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Three starter articles the client can edit, unpublish or delete from Admin → Blog.
 * Skipped when the blog already has any post.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('blog_posts')->exists()) {
            return;
        }

        foreach ($this->posts() as $idx => $post) {
            $at = now()->subMinutes($idx);
            DB::table('blog_posts')->insert([
                ...$post,
                'author' => 'Orelli Team',
                'status' => 'published',
                'published_at' => $at,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('blog_posts')->whereIn('slug', array_column($this->posts(), 'slug'))->delete();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function posts(): array
    {
        return [
            [
                'title' => 'Espresso, Lungo or Ristretto: Which Cup Is Right for You?',
                'slug' => 'espresso-lungo-or-ristretto',
                'category' => 'Coffee Basics',
                'cover_image' => '/images/blog/orelli-blog-cups.jpg',
                'cover_alt' => 'Three coffee cups in small, medium and large sizes',
                'excerpt' => 'Same capsule, three very different cups. Here is what changes when you press a different button.',
                'seo_title' => 'Espresso vs Lungo vs Ristretto: What Is the Difference?',
                'seo_keywords' => 'espresso, lungo, ristretto, coffee capsules, coffee cup sizes',
                'content' => <<<'HTML'
<p>Your capsule machine has at least two buttons, and most of us pick one on day one and never touch the other. The difference is simple: how much water goes through the same coffee.</p>
<h2>The quick answer</h2>
<table><tbody><tr><th><p>Cup</p></th><th><p>Size</p></th><th><p>Taste</p></th></tr><tr><td><p>Ristretto</p></td><td><p>25 ml</p></td><td><p>Thick, sweet and intense</p></td></tr><tr><td><p>Espresso</p></td><td><p>40 ml</p></td><td><p>Balanced, with a full body</p></td></tr><tr><td><p>Lungo</p></td><td><p>110 ml</p></td><td><p>Longer, lighter and a little more bitter</p></td></tr></tbody></table>
<h2>Ristretto: short and bold</h2>
<p>A ristretto stops early, so you get the sweetest and most aromatic part of the coffee. It is a good choice after a meal, or when you want a strong base for a small milk drink.</p>
<h2>Espresso: the everyday classic</h2>
<p>This is the size most capsules are made for. It is also the best place to start with a new blend, because it shows you the flavour the roaster had in mind.</p>
<h2>Lungo: a cup to sit with</h2>
<p>More water pulls out more of the coffee, including some bitterness. If your lungo tastes too sharp, brew an espresso and add hot water instead. You get a long cup with a softer taste.</p>
<blockquote><p>Try one blend all three ways before you decide whether you like it.</p></blockquote>
<h2>Which one should you pick?</h2>
<ul><li><p><strong>You like strong, short coffee:</strong> ristretto with a high-intensity blend.</p></li><li><p><strong>You add milk:</strong> espresso, so the coffee still comes through.</p></li><li><p><strong>You sip slowly at your desk:</strong> lungo with a lighter roast.</p></li></ul>
<p>Not sure where to begin? <a href="/blends">Compare our blends</a> by intensity and suggested cup size.</p>
HTML,
            ],
            [
                'title' => 'How to Make Café-Style Iced Coffee at Home',
                'slug' => 'cafe-style-iced-coffee-at-home',
                'category' => 'Recipes',
                'cover_image' => '/images/blog/orelli-blog-iced.jpg',
                'cover_alt' => 'A tall glass of iced coffee with milk and ice cubes',
                'excerpt' => 'Two capsules, a tall glass and plenty of ice. A cold coffee that does not turn watery.',
                'seo_title' => 'Easy Iced Coffee with Coffee Capsules',
                'seo_keywords' => 'iced coffee at home, cold coffee recipe, iced latte, coffee capsules',
                'content' => <<<'HTML'
<p>Most homemade iced coffee fails for one reason: hot coffee melts the ice and the drink goes thin. The fix is to brew short and strong, and to use more ice than feels right.</p>
<h2>What you need</h2>
<ul><li><p>2 coffee capsules, medium or high intensity</p></li><li><p>1 tall glass filled to the top with ice</p></li><li><p>120 ml cold milk, dairy or plant-based</p></li><li><p>1 to 2 teaspoons sugar or jaggery syrup, if you like it sweet</p></li></ul>
<h2>Method</h2>
<ol><li><p>Brew both capsules as short espressos into a small cup.</p></li><li><p>Stir in the sugar while the coffee is hot, so it dissolves fully.</p></li><li><p>Fill the tall glass with ice and pour in the cold milk.</p></li><li><p>Pour the coffee slowly over the ice and serve straight away.</p></li></ol>
<h2>Three easy changes</h2>
<p><strong>Iced Americano:</strong> use cold water in place of milk.</p>
<p><strong>Mocha:</strong> stir a teaspoon of cocoa powder into the hot coffee with the sugar.</p>
<p><strong>Extra strong:</strong> freeze leftover coffee in an ice tray and use those cubes. The drink gets stronger as they melt, not weaker.</p>
<blockquote><p>Cold drinks mute flavour, so choose a blend one step bolder than your usual.</p></blockquote>
<p>Want a few blends to experiment with? <a href="/custom-pack">Build a custom pack</a> and mix your favourites in one box.</p>
HTML,
            ],
            [
                'title' => 'How to Store and Recycle Your Coffee Capsules',
                'slug' => 'store-and-recycle-coffee-capsules',
                'category' => 'Coffee Basics',
                'cover_image' => '/images/blog/orelli-blog-recycle.jpg',
                'cover_alt' => 'Colourful aluminium coffee capsules on a green background',
                'excerpt' => 'Keep capsules fresh until the last one, then give the aluminium a second life.',
                'seo_title' => 'How to Store and Recycle Aluminium Coffee Capsules',
                'seo_keywords' => 'recycle coffee capsules, aluminium capsules, store coffee capsules',
                'content' => <<<'HTML'
<p>A sealed aluminium capsule protects coffee from its three enemies: air, light and moisture. A little care at home does the rest.</p>
<h2>Storing capsules</h2>
<ul><li><p>Keep them in a cool, dry cupboard, away from the stove and direct sunlight.</p></li><li><p>Skip the fridge. Taking capsules in and out causes condensation.</p></li><li><p>Check the best-before date on the box and use the oldest capsules first.</p></li><li><p>Do not use a capsule with a torn or punctured lid, as the coffee inside will be stale.</p></li></ul>
<h2>Recycling in four steps</h2>
<ol><li><p>Let the used capsule cool down.</p></li><li><p>Peel or cut the lid and tap out the coffee grounds.</p></li><li><p>Rinse the aluminium and let it dry.</p></li><li><p>Collect a bagful and give it to your local scrap dealer or dry-waste collection with your other aluminium.</p></li></ol>
<p>Very small pieces can get lost during sorting, so a full bag is much more useful than single capsules.</p>
<h2>Do not throw away the grounds</h2>
<p>Used coffee grounds can go into your compost, or in a thin layer mixed into garden soil. A small open bowl of dry grounds also helps with smells in the fridge.</p>
<blockquote><p>Aluminium can be recycled again and again without losing its quality.</p></blockquote>
<p>Read more about <a href="/sustainability">our approach to sustainability</a>.</p>
HTML,
            ],
        ];
    }
};
