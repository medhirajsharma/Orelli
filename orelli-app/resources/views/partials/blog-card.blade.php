<a href="/blog/{{ $card->slug }}" class="group block min-w-0">
  <div class="relative aspect-[16/10] rounded-2xl overflow-hidden bg-surface border border-line">
    @include('partials.blog-cover', ['card' => $card, 'eager' => false])
  </div>
  @if($card->category)<p class="mt-4 text-xs font-bold text-brand">{{ $card->category }}</p>@endif
  <h3 class="{{ $card->category ? 'mt-1' : 'mt-4' }} font-display font-bold text-xl leading-snug text-ink group-hover:text-brand transition-colors break-words">{{ $card->title }}</h3>
  <p class="mt-2 text-sm text-mute leading-relaxed">{{ $card->summary(120) }}</p>
  <p class="mt-3 text-xs text-mute">{{ $card->publishedLabel() }}<span class="mx-1.5" aria-hidden="true">·</span>{{ $card->readingMinutes() }} min read</p>
</a>
