@php
  $post = $blogPage['post'];
  $brandShort = $s('brand_name', 'Orelli');
@endphp
<!-- ========================================== -->
<!-- 8. BLOG (listing and article)              -->
<!-- ========================================== -->
<main id="blogView" class="flex-1 w-full">
@if($post)
  @unless($post->isPublished())
  <div class="bg-accent text-[#11221A] text-center text-xs sm:text-sm font-bold px-4 py-2.5">
    Draft preview. Only admins can see this page. <a href="{{ route('admin.blog.edit', $post) }}" class="underline">Back to editing</a>
  </div>
  @endunless
  <article class="px-5 pt-8 sm:pt-12">
    <header class="max-w-3xl mx-auto text-center">
      <nav class="text-sm text-mute" aria-label="Breadcrumb">
        <a href="/blog" class="hover:text-brand underline underline-offset-4 decoration-line">Blog</a>
        @if($post->category)
        <span class="mx-1.5" aria-hidden="true">/</span><a href="/blog?category={{ urlencode($post->category) }}" class="hover:text-brand underline underline-offset-4 decoration-line">{{ $post->category }}</a>
        @endif
      </nav>
      <h1 class="mt-5 font-display font-bold text-3xl sm:text-5xl leading-[1.12] text-ink break-words" style="text-wrap: balance">{{ $post->title }}</h1>
      @if(trim((string) $post->excerpt) !== '')
      <p class="mt-5 text-base sm:text-xl text-mute leading-relaxed" style="text-wrap: pretty">{{ $post->excerpt }}</p>
      @endif
      <p class="mt-6 text-sm text-mute">
        @if($post->author)<span class="font-bold text-ink">{{ $post->author }}</span><span class="mx-2" aria-hidden="true">·</span>@endif<span>{{ $post->publishedLabel() }}</span><span class="mx-2" aria-hidden="true">·</span><span>{{ $post->readingMinutes() }} min read</span>
      </p>
    </header>

    @if($post->cover_image)
    <img src="{{ $post->cover_image }}" alt="{{ $post->cover_alt ?: $post->title }}" class="mt-8 sm:mt-10 max-w-5xl w-full mx-auto aspect-[4/3] sm:aspect-[16/9] object-cover rounded-3xl" fetchpriority="high">
    @endif

    <div class="blog-prose max-w-[68ch] mx-auto mt-10 sm:mt-12">
      {!! str_replace(['<table', '</table>'], ['<div class="table-scroll" tabindex="0"><table', '</table></div>'], (string) $post->content) !!}
    </div>

    <footer class="text-[1.0625rem] max-w-[68ch] mx-auto mt-12 pt-6 border-t border-line flex flex-wrap items-center justify-between gap-3">
      <a href="/blog" class="text-sm font-bold text-brand hover:underline">&larr; All posts</a>
      @if($post->isPublished())
      <div class="flex items-center gap-2">
        <a href="https://wa.me/?text={{ rawurlencode($post->title.' '.$pageUrl) }}" target="_blank" rel="noopener" class="chip">Share on WhatsApp</a>
        <button type="button" class="chip" onclick="window.copyBlogLink(@js($pageUrl))">Copy link</button>
      </div>
      @endif
    </footer>
  </article>

  <section class="max-w-5xl mx-auto px-5 mt-14">
    <div class="rounded-3xl bg-brand text-brandink px-6 py-9 sm:px-12 sm:py-11 flex flex-col sm:flex-row sm:items-center justify-between gap-6">
      <div>
        <h2 class="font-display font-bold text-2xl sm:text-3xl leading-tight">Brew your next cup with {{ $brandShort }}</h2>
        <p class="mt-2 text-sm opacity-85">Pick a blend, or mix your favourites in one custom pack.</p>
      </div>
      <div class="flex flex-wrap gap-3 shrink-0">
        <a href="/blends" class="bg-accent text-[#11221A] font-bold text-sm rounded-full px-6 py-3 hover:opacity-90 transition">Shop Capsules</a>
        <a href="/custom-pack" class="border border-brandink/50 font-bold text-sm rounded-full px-6 py-3 hover:bg-brandink/10 transition">Build a Pack</a>
      </div>
    </div>
  </section>

  @if($blogPage['related']->isNotEmpty())
  <section class="max-w-6xl mx-auto px-5 mt-16">
    <h2 class="font-display font-bold text-2xl sm:text-3xl text-ink">Keep reading</h2>
    <div class="mt-6 grid gap-x-7 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
      @foreach($blogPage['related'] as $card)
        @include('partials.blog-card', ['card' => $card])
      @endforeach
    </div>
  </section>
  @endif
@else
  @php
    $posts = $blogPage['posts'];
    $category = $blogPage['category'];
    $featured = ($posts->currentPage() === 1 && $category === '') ? $posts->first() : null;
    $cards = $featured ? $posts->getCollection()->slice(1) : $posts->getCollection();
  @endphp
  <div class="max-w-6xl mx-auto px-5 pt-10 sm:pt-14">
    <header class="max-w-2xl">
      <h1 class="font-display font-bold text-4xl sm:text-6xl leading-[1.05] text-ink">{{ $brandShort }} Blog</h1>
      <p class="mt-4 text-base sm:text-lg text-mute leading-relaxed">Brewing tips and coffee guides for a better cup at home.</p>
    </header>

    @if($blogPage['categories']->count() > 1 || $category !== '')
    <nav class="mt-7 flex flex-wrap gap-2" aria-label="Blog categories">
      <a href="/blog" class="chip" @if($category === '') aria-current="true" @endif>All posts</a>
      @foreach($blogPage['categories'] as $cat)
      <a href="/blog?category={{ urlencode($cat) }}" class="chip" @if($category === $cat) aria-current="true" @endif>{{ $cat }}</a>
      @endforeach
    </nav>
    @endif

    @if($posts->isEmpty())
    <div class="mt-12 rounded-3xl border border-line bg-surface px-6 py-16 text-center">
      <p class="font-display font-bold text-2xl text-ink">{{ $category !== '' ? 'No posts in this category yet' : 'Our first post is on its way' }}</p>
      <p class="mt-2 text-sm text-mute">Meanwhile, have a look at our coffee.</p>
      <a href="/blends" class="inline-block mt-6 bg-brand text-brandink font-bold text-sm rounded-full px-6 py-3">Shop Capsules</a>
    </div>
    @endif

    @if($featured)
    <a href="/blog/{{ $featured->slug }}" class="group mt-10 grid md:grid-cols-12 rounded-3xl overflow-hidden bg-surface border border-line hover:border-brand transition-colors">
      <div class="md:col-span-7 aspect-[16/10] md:aspect-auto md:min-h-[420px] overflow-hidden relative">
        @include('partials.blog-cover', ['card' => $featured, 'eager' => true])
      </div>
      <div class="md:col-span-5 p-6 sm:p-9 flex flex-col justify-center min-w-0">
        @if($featured->category)<p class="text-sm font-bold text-brand">{{ $featured->category }}</p>@endif
        <h2 class="mt-2 font-display font-bold text-2xl sm:text-4xl leading-[1.15] text-ink group-hover:text-brand transition-colors break-words">{{ $featured->title }}</h2>
        <p class="mt-4 text-sm sm:text-base text-mute leading-relaxed">{{ $featured->summary(190) }}</p>
        <p class="mt-6 text-xs text-mute">{{ $featured->publishedLabel() }}<span class="mx-2" aria-hidden="true">·</span>{{ $featured->readingMinutes() }} min read</p>
      </div>
    </a>
    @endif

    @if($cards->isNotEmpty())
    <div class="mt-12 grid gap-x-7 gap-y-11 sm:grid-cols-2 lg:grid-cols-3">
      @foreach($cards as $card)
        @include('partials.blog-card', ['card' => $card])
      @endforeach
    </div>
    @endif

    @if($posts->hasPages())
    <nav class="mt-14 flex items-center justify-between gap-4 border-t border-line pt-6 text-sm font-bold" aria-label="Blog pages">
      <span>@if($posts->previousPageUrl())<a href="{{ $posts->previousPageUrl() }}" class="text-brand hover:underline">&larr; Newer posts</a>@endif</span>
      <span class="font-normal text-mute">Page {{ $posts->currentPage() }} of {{ $posts->lastPage() }}</span>
      <span>@if($posts->nextPageUrl())<a href="{{ $posts->nextPageUrl() }}" class="text-brand hover:underline">Older posts &rarr;</a>@endif</span>
    </nav>
    @endif
  </div>
@endif
</main>
