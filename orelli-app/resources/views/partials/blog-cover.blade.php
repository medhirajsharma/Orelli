@if($card->cover_image)
<img src="{{ $card->cover_image }}" alt="{{ $card->cover_alt ?: $card->title }}" class="absolute inset-0 w-full h-full object-cover transition-transform duration-500 motion-safe:group-hover:scale-[1.03]" @if($eager) fetchpriority="high" @else loading="lazy" @endif>
@else
<div class="absolute inset-0 bg-brand flex items-center justify-center" aria-hidden="true"><span class="pod w-24 h-24 block ring-8 ring-white/10"></span></div>
@endif
