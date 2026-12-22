<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
@php
  $s = fn (string $k, string $default = ''): string => (string) ($settings[$k] ?? $default);
  $sNum = fn (string $k, int $default = 0): int => (int) ($settings[$k] ?? $default);
  $sBool = fn (string $k, bool $default = true): bool => array_key_exists($k, $settings) ? (bool) $settings[$k] : $default;
  $sArr = fn (string $k, array $default = []): array => is_array($settings[$k] ?? null) ? $settings[$k] : $default;
  $waNum = preg_replace('/[^0-9]/', '', $s('whatsapp_number', '918356946128')) ?: '918356946128';
  $freeMin = $sNum('free_shipping_threshold', 899);
  $stdShip = $sNum('standard_shipping_fee', 139);
  $subEnabled = $sBool('subscription_enabled', true);
  $subPct = $sNum('subscription_discount_percent', 10);
  $subGroupPct = $sNum('subscription_group_discount_percent', $subPct);
  $subBuilderFallbackPct = (float) ($settings['subscription_builder_discount_percent'] ?? $subPct);
  $subFreqs = $sArr('subscription_frequencies_json', [
    'Every 2 weeks',
    'Every 4 weeks (Most Popular)',
    'Every 8 weeks',
  ]);
  // Admin may store frequencies as objects ({label, days}) — normalise to plain label strings.
  $toStrList = fn ($list, array $keys = ['label', 'text', 'value']): array => array_values(array_filter(array_map(function ($f) use ($keys) {
    if (is_array($f)) {
      foreach ($keys as $key) {
        if (isset($f[$key]) && is_scalar($f[$key])) return trim((string) $f[$key]);
      }
      return '';
    }
    return is_scalar($f) ? trim((string) $f) : '';
  }, (array) $list), fn ($v) => $v !== ''));
  $subFreqs = $toStrList($subFreqs);
  if (empty($subFreqs)) {
    $subFreqs = ['Every 2 weeks', 'Every 4 weeks (Most Popular)', 'Every 8 weeks'];
  }
  $defaultFreq = \App\Models\Subscription::defaultFrequencyLabel();
  // Custom pack subscription discount per cadence (label => %), same source the server prices orders from.
  $subBuilderPcts = [];
  foreach ($subFreqs as $freqLabel) {
    $subBuilderPcts[$freqLabel] = \App\Models\Subscription::builderDiscountPercent($freqLabel, $subBuilderFallbackPct);
  }
  $subBuilderPct = $subBuilderPcts[$defaultFreq] ?? $subBuilderFallbackPct;
  $sStrArr = fn (string $k): array => $toStrList($sArr($k), ['text', 'body', 'content', 'label', 'value']);
  $supportEmail = $s('support_email', 'info@ecomirai.co');
  $welcomeCoupon = $s('announcement_code', 'WELCOME10');
  $quizDuoEnabled = $sBool('quiz_duo_enabled', true);
  $quizDuoDiscount = $sNum('quiz_duo_discount_percent', 10);
  $builderSizes = $sArr('builder_sizes_json', [
    ['n' => 20, 'd' => 0.05, 'label' => 'Save 5%'],
    ['n' => 30, 'd' => 0.10, 'label' => 'Save 10% (Popular)'],
    ['n' => 50, 'd' => 0.15, 'label' => 'Save 15% (Best Value)'],
  ]);
  $termsSections = $sArr('terms_sections_json', []);
  $privacySections = $sArr('privacy_sections_json', []);
  $hexRgb = function (string $hex, string $fallback): string {
    $c = ltrim(trim($hex), '#');
    if (strlen($c) !== 6 || ! ctype_xdigit($c)) return $fallback;
    return hexdec(substr($c, 0, 2)).' '.hexdec(substr($c, 2, 2)).' '.hexdec(substr($c, 4, 2));
  };
  $logoLight = $s('site_logo_light_url');
  $logoDark = $s('site_logo_dark_url');
  $logoHeight = max(20, min(80, $sNum('site_logo_height', 34)));
  // Only http(s), site-relative and #section links are allowed in admin-entered slide links.
  $safeLink = function ($url): string {
    $url = trim((string) $url);
    if ($url === '') return '';
    if (preg_match('#^(https?://|/(?!/)|\#)#i', $url) === 1) return $url;
    return '';
  };
  $heroSlides = array_values(array_filter($sArr('hero_slides_json'), function ($sl) {
    return is_array($sl) && trim((string) ($sl['desktop_image'] ?? '')) !== '' && filter_var($sl['active'] ?? true, FILTER_VALIDATE_BOOLEAN);
  }));
  $heroInterval = max(2, min(20, $sNum('hero_slide_interval', 5)));
  $faviconUrl = $s('site_favicon_url');
  $defaultTheme = in_array($s('default_theme', 'light'), ['light', 'dark', 'system'], true) ? $s('default_theme', 'light') : 'light';
  $themeToggleEnabled = $sBool('theme_toggle_enabled', true);
  $colorBrand = $s('color_brand', '#154734');
  $colorAccent = $s('color_accent', '#D8A500');
  $colorBrandRed = $s('color_brandred', '#A82B11');
  $colorBgLight = $s('color_bg_light', '#F5F7F3');
  $colorSurfaceLight = $s('color_surface_light', '#FFFFFF');
  $colorInkLight = $s('color_ink_light', '#11221A');
  $colorBrandDark = $s('color_brand_dark', '#62B893');
  $colorBgDark = $s('color_bg_dark', '#0D1913');
  $colorSurfaceDark = $s('color_surface_dark', '#14251D');
  $endpointsMap = [
    'inquiries' => route('storefront.inquiries'),
    'corporate' => route('storefront.corporate'),
    'newsletter' => route('storefront.newsletter'),
    'notify' => route('storefront.notify'),
    'coupon' => route('storefront.coupon'),
    'orders' => route('storefront.orders'),
    'razorpayVerify' => route('storefront.razorpay.verify'),
    'authLookup' => route('storefront.auth.lookup'),
    'authSend' => route('storefront.auth.send'),
    'authVerify' => route('storefront.auth.verify'),
    'authMe' => route('storefront.auth.me'),
    'authProfile' => route('storefront.auth.profile'),
    'authAddressesSave' => route('storefront.auth.addresses.save'),
    'authAddressesDeleteBase' => url('/storefront/auth/addresses'),
    'authSubscriptions' => route('storefront.auth.subscriptions.update'),
    'authOrderCancelBase' => url('/storefront/auth/orders'),
    'orderInvoiceBase' => url('/storefront/orders'),
    'authCart' => route('storefront.auth.cart'),
    'authLogout' => route('storefront.auth.logout'),
  ];
  $razorpayKey = trim($s('razorpay_key_id')) ?: trim((string) config('services.razorpay.key_id', ''));
  $razorpayEnabled = $sBool('razorpay_enabled', true) && $razorpayKey !== '';
@endphp
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
@php
  $baseUrl = rtrim($s('canonical_url', 'https://orellicoffee.com/'), '/');
  $pageTitle = !empty($productPage) ? ($productPage['name'].' | '.$s('brand_full_name', 'Orelli Coffee')) : $s('site_title', 'Orelli Coffee: Nespresso® Compatible Recyclable Aluminium Capsules');
  $pageDesc = !empty($productPage) && $productPage['description'] !== '' ? \Illuminate\Support\Str::limit(strip_tags($productPage['description']), 160) : $s('meta_description');
  $pageUrl = !empty($productPage) ? $baseUrl.'/product/'.$productPage['slug'] : $s('canonical_url', 'https://orellicoffee.com/');
  $pageImage = !empty($productPage) ? (string) ($productPage['image'] ?? '') : '';
  $pageType = !empty($productPage) ? 'product' : 'website';
  $blogPost = $blogPage['post'] ?? null;
  if (!empty($blogPage)) {
    $brandFull = $s('brand_full_name', 'Orelli Coffee');
    if ($blogPost) {
      $pageTitle = trim((string) $blogPost->seo_title) ?: $blogPost->title.' | '.$brandFull;
      $pageDesc = $blogPost->summary(160);
      $pageUrl = $baseUrl.'/blog/'.$blogPost->slug;
      $pageType = 'article';
      $pageImage = (string) $blogPost->cover_image;
    } else {
      $blogNo = $blogPage['posts']->currentPage();
      $blogQuery = http_build_query(array_filter(['category' => $blogPage['category'], 'page' => $blogNo > 1 ? $blogNo : null]));
      $pageTitle = ($blogPage['category'] !== '' ? $blogPage['category'].' | ' : '').'Blog | '.$brandFull;
      $pageDesc = 'Brewing tips and coffee guides from '.$brandFull.' for a better cup at home.';
      $pageUrl = $baseUrl.'/blog'.($blogQuery !== '' ? '?'.$blogQuery : '');
    }
  }
  // Social apps need a full image address.
  if ($pageImage !== '' && !preg_match('#^https?://#i', $pageImage)) $pageImage = $baseUrl.'/'.ltrim($pageImage, '/');
@endphp
<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $pageDesc }}">
@if($blogPost && trim((string) $blogPost->seo_keywords) !== '')
<meta name="keywords" content="{{ $blogPost->seo_keywords }}">
@endif
@if($blogPost && !$blogPost->isPublished())
<meta name="robots" content="noindex">
@endif
<meta name="theme-color" content="{{ $s('color_brand', '#154734') }}">

<!-- OpenGraph / Social Meta -->
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:description" content="{{ $pageDesc }}">
<meta property="og:type" content="{{ $pageType }}">
<meta property="og:url" content="{{ $pageUrl }}">
<meta property="og:site_name" content="{{ $s('brand_full_name', 'Orelli Coffee') }}">
<link rel="canonical" href="{{ $pageUrl }}">
@if($pageImage !== '')
<meta property="og:image" content="{{ $pageImage }}">
@endif

<!-- Favicon -->
@if($faviconUrl !== '')
<link rel="icon" href="{{ $faviconUrl }}">
@else
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23154734'/%3E%3Ccircle cx='16' cy='16' r='9' fill='%23D8A500'/%3E%3Cellipse cx='16' cy='16' rx='5' ry='8' fill='%23F7FAF5' transform='rotate(25 16 16)'/%3E%3Cpath d='M15 8c2 4-2 12 0 16' stroke='%23154734' stroke-width='2' fill='none'/%3E%3C/svg%3E">
@endif
@if($razorpayEnabled)
<script src="https://checkout.razorpay.com/v1/checkout.js" defer></script>
@endif

<!-- Google Fonts: Figtree (Body/Sans) + Gilda Display / Playfair Display (Gilden Serif fallback) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Figtree:ital,wght@0,300..900;1,300..900&family=Gilda+Display&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600;1,700&display=swap">
<script src="https://cdn.tailwindcss.com/3.4.17"></script>
<script>
tailwind.config = {
  theme: {
    extend: {
      colors: {
        bg: 'rgb(var(--bg-rgb) / <alpha-value>)',
        surface: 'rgb(var(--surface-rgb) / <alpha-value>)',
        ink: 'rgb(var(--ink-rgb) / <alpha-value>)',
        mute: 'rgb(var(--mute-rgb) / <alpha-value>)',
        brand: 'rgb(var(--brand-rgb) / <alpha-value>)',
        brandink: 'rgb(var(--brandink-rgb) / <alpha-value>)',
        accent: 'rgb(var(--accent-rgb) / <alpha-value>)',
        brandred: 'rgb(var(--brandred-rgb) / <alpha-value>)',
        line: 'rgb(var(--line-rgb) / <alpha-value>)'
      },
      fontFamily: {
        display: ['"Gilden"', '"Gilda Display"', '"Playfair Display"', 'Georgia', 'serif'],
        body: ['"Figtree"', 'system-ui', '-apple-system', 'sans-serif'],
        sans: ['"Figtree"', 'system-ui', '-apple-system', 'sans-serif']
      }
    }
  }
};
</script>
<style>
@font-face {
  font-family: 'Gilden';
  /* Gilda Display itself is loaded by the Google Fonts stylesheet above; no hardcoded (stale) gstatic URL here. */
  /* Gilden needs a commercial licence. Once bought, upload it as public/fonts/gilden.woff2 and it is used automatically. */
  src: @if(is_file(public_path('fonts/gilden.woff2')))url('/fonts/gilden.woff2') format('woff2'), @endif local('Gilden'), local('Gilda Display');
  font-display: swap;
}

:root {
  --brand-rgb: {{ $hexRgb($colorBrand, '21 71 52') }};
  --accent-rgb: {{ $hexRgb($colorAccent, '216 165 0') }};
  --brandred-rgb: {{ $hexRgb($colorBrandRed, '168 43 17') }};
  --bg-rgb: {{ $hexRgb($colorBgLight, '245 247 243') }};
  --surface-rgb: {{ $hexRgb($colorSurfaceLight, '255 255 255') }};
  --ink-rgb: {{ $hexRgb($colorInkLight, '17 34 26') }};
  --mute-rgb: 84 104 93;
  --brandink-rgb: 247 250 245;
  --line-rgb: 213 223 217;

  --brand: {{ $colorBrand }};
  --accent: {{ $colorAccent }};
  --brandred: {{ $colorBrandRed }};
  --bg: {{ $colorBgLight }};
  --surface: {{ $colorSurfaceLight }};
  --ink: {{ $colorInkLight }};
  --mute: #54685D;
  --brandink: #F7FAF5;
  --line: #D5DFD9;
  --bx: {{ $colorBrand }};
  box-sizing: border-box;
  color-scheme: light;
}

:root[data-theme="dark"] {
  --brand-rgb: {{ $hexRgb($colorBrandDark, '98 184 147') }};
  --accent-rgb: 229 180 37;
  --brandred-rgb: 230 78 48;
  --bg-rgb: {{ $hexRgb($colorBgDark, '13 25 19') }};
  --surface-rgb: {{ $hexRgb($colorSurfaceDark, '20 37 29') }};
  --ink-rgb: 234 242 236;
  --mute-rgb: 148 170 158;
  --brandink-rgb: 7 20 14;
  --line-rgb: 34 56 45;

  --brand: {{ $colorBrandDark }};
  --accent: #E5B425;
  --brandred: #E64E30;
  --bg: {{ $colorBgDark }};
  --surface: {{ $colorSurfaceDark }};
  --ink: #EAF2EC;
  --mute: #94AA9E;
  --brandink: #07140E;
  --line: #22382D;
  --bx: {{ $colorBrandDark }};
  color-scheme: dark;
}

.orelli-logo-dark { display: none; }
:root[data-theme="dark"] .orelli-logo-light { display: none; }
:root[data-theme="dark"] .orelli-logo-dark { display: block; }

@media (prefers-color-scheme: dark) {
  :root:not([data-theme="light"]) {
    --brand-rgb: {{ $hexRgb($colorBrandDark, '98 184 147') }};
    --accent-rgb: 229 180 37;
    --brandred-rgb: 230 78 48;
    --bg-rgb: {{ $hexRgb($colorBgDark, '13 25 19') }};
    --surface-rgb: {{ $hexRgb($colorSurfaceDark, '20 37 29') }};
    --ink-rgb: 234 242 236;
    --mute-rgb: 148 170 158;
    --brandink-rgb: 7 20 14;
    --line-rgb: 34 56 45;

    --brand: {{ $colorBrandDark }};
    --accent: #E5B425;
    --brandred: #E64E30;
    --bg: {{ $colorBgDark }};
    --surface: {{ $colorSurfaceDark }};
    --ink: #EAF2EC;
    --mute: #94AA9E;
    --brandink: #07140E;
    --line: #22382D;
    --bx: {{ $colorBrandDark }};
    color-scheme: dark;
  }
}

html {
  scroll-padding-top: 5.5rem;
  scroll-behavior: smooth;
}

body {
  background-color: var(--bg);
  color: var(--ink);
  font-family: 'Figtree', -apple-system, BlinkMacSystemFont, sans-serif;
  transition: background-color 0.2s ease, color 0.2s ease;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.pod {
  border-radius: 9999px;
  background: radial-gradient(circle at 35% 30%, var(--accent) 0 14%, var(--brand) 15% 55%, var(--ink) 56% 100%);
  box-shadow: 0 4px 14px rgba(21, 71, 52, 0.2);
}

.chip {
  border: 1.5px solid var(--line);
  border-radius: 9999px;
  padding: 0.25rem 0.75rem;
  font-size: 0.8rem;
  font-weight: 700;
  background: var(--surface);
  color: var(--ink);
  transition: all 0.15s ease;
}
.chip:hover {
  border-color: var(--brand);
}
.chip[aria-pressed="true"], .chip[aria-current="true"] {
  background: var(--ink);
  color: var(--bg);
  border-color: var(--ink);
}

.opt {
  border: 2px solid var(--line);
  background: var(--surface);
  border-radius: 14px;
  padding: 0.75rem 1rem;
  text-align: left;
  transition: all 0.15s ease;
  cursor: pointer;
}
.opt:hover:not([disabled]) {
  border-color: var(--brand);
}
.opt[aria-pressed="true"] {
  border-color: var(--brand);
  box-shadow: inset 0 0 0 1px var(--brand);
}
.opt[disabled] {
  opacity: 0.5;
  cursor: not-allowed;
}

:focus-visible {
  outline: 3px solid var(--accent);
  outline-offset: 3px;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(6px); }
  to { opacity: 1; transform: translateY(0); }
}
.animate-fade-in {
  animation: fadeIn 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

::-webkit-scrollbar {
  width: 8px;
  height: 8px;
}
::-webkit-scrollbar-track {
  background: var(--bg);
}
::-webkit-scrollbar-thumb {
  background: var(--line);
  border-radius: 4px;
}
::-webkit-scrollbar-thumb:hover {
  background: var(--mute);
}

/* Hero banner slider */
.hero-track { transition: transform .7s cubic-bezier(.22,.61,.36,1); }
@media (prefers-reduced-motion: reduce) { .hero-track { transition: none; } }
.hero-dot { width: 8px; height: 8px; border-radius: 9999px; background: rgba(255,255,255,.6); box-shadow: 0 0 0 1px rgba(0,0,0,.18); transition: width .3s, background .3s; }
.hero-dot[aria-current="true"] { width: 24px; background: #fff; }

@if($blogPost)
/* Blog article typography */
.blog-prose { font-size: 1.0625rem; line-height: 1.8; color: var(--ink); overflow-wrap: break-word; }
.blog-prose > * + * { margin-top: 1.25em; }
.blog-prose h2, .blog-prose h3, .blog-prose h4 { font-family: 'Gilden', 'Gilda Display', 'Playfair Display', Georgia, serif; font-weight: 700; line-height: 1.25; text-wrap: balance; }
.blog-prose h2 { font-size: 1.85rem; margin-top: 1.9em; }
.blog-prose h3 { font-size: 1.45rem; margin-top: 1.7em; }
.blog-prose h4 { font-size: 1.2rem; margin-top: 1.5em; }
.blog-prose :is(h2, h3, h4) + * { margin-top: .7em; }
.blog-prose p:empty { min-height: 1em; }
.blog-prose a { color: var(--brand); text-decoration: underline; text-underline-offset: 3px; font-weight: 600; }
.blog-prose ul, .blog-prose ol { padding-left: 1.5em; }
.blog-prose ul { list-style: disc; }
.blog-prose ol { list-style: decimal; }
.blog-prose li + li { margin-top: .45em; }
.blog-prose li::marker { color: var(--brand); font-weight: 700; }
.blog-prose li > p + * { margin-top: .5em; }
.blog-prose blockquote { font-family: 'Gilden', 'Gilda Display', 'Playfair Display', Georgia, serif; font-size: 1.35rem; line-height: 1.5; color: var(--brand); text-align: center; padding: .6em 1em; border-block: 1px solid var(--line); margin-block: 1.8em; }
.blog-prose blockquote p + p { margin-top: .6em; }
.blog-prose img { display: block; max-width: 100%; height: auto; margin: 2em auto; border-radius: 18px; }
.blog-prose hr { border: 0; border-top: 1px solid var(--line); margin-block: 2.5em; }
.blog-prose mark { background: rgb(var(--accent-rgb) / .35); color: inherit; padding: .05em .2em; border-radius: 4px; }
.blog-prose mark[style*="background-color"] { color: #11221A; }
.blog-prose span[style^="color"] mark[style] { color: inherit; }
.blog-prose pre, .blog-prose code { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: .9em; background: var(--surface); border-radius: 6px; }
.blog-prose code { padding: .1em .35em; }
.blog-prose pre { padding: 1em; overflow-x: auto; border: 1px solid var(--line); }
.blog-prose pre code { padding: 0; }
.blog-prose .table-scroll { overflow-x: auto; }
.blog-prose table { width: 100%; border-collapse: collapse; font-size: .95em; line-height: 1.5; }
.blog-prose th, .blog-prose td { border: 1px solid var(--line); padding: .65em .9em; text-align: left; vertical-align: top; min-width: 6em; }
.blog-prose th { background: var(--surface); font-weight: 700; }
.blog-prose :is(th, td) > p + p { margin-top: .4em; }
@endif

/* Official SVG illustrations */
.img-hero, .img-box1, .img-box2, .img-box3, .img-box4, .img-box5 {
  background-size: cover;
  background-position: center;
  background-repeat: no-repeat;
}
.img-hero {
  background-image: url("data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 800 600'><rect width='800' height='600' fill='%23154734'/><circle cx='520' cy='230' r='210' fill='%23D8A500'/><ellipse cx='400' cy='470' rx='260' ry='46' fill='%23F7FAF5'/><ellipse cx='400' cy='455' rx='200' ry='32' fill='%23D5DFD9'/><path d='M250 270h300v70c0 80-60 130-150 130s-150-50-150-130z' fill='%23FFFFFF'/><ellipse cx='400' cy='270' rx='150' ry='30' fill='%2338241B'/><path d='M550 300c60 0 70 90-10 100' fill='none' stroke='%23FFFFFF' stroke-width='22'/><path d='M350 220c-30-40 30-60 0-100M410 220c-30-40 30-60 0-100M470 220c-30-40 30-60 0-100' fill='none' stroke='%23F7FAF5' stroke-width='10' stroke-linecap='round' opacity='.7'/></svg>");
}
.img-box1 {
  background-image: url("data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 400'><rect width='400' height='400' fill='%23F5F7F3'/><circle cx='300' cy='110' r='70' fill='%23D8A500' opacity='.35'/><rect x='90' y='120' width='220' height='200' rx='14' fill='%23154734'/><rect x='90' y='120' width='220' height='56' rx='14' fill='%23000' opacity='.15'/><text x='200' y='155' fill='%23F7FAF5' font-family='serif' font-weight='bold' font-size='16' text-anchor='middle' letter-spacing='2'>ORELLI</text><circle cx='200' cy='245' r='34' fill='%23F7FAF5'/><circle cx='200' cy='245' r='14' fill='%23154734'/><circle cx='330' cy='330' r='26' fill='%23154734'/><circle cx='330' cy='330' r='9' fill='%23D8A500'/></svg>");
}
.img-box2 {
  background-image: url("data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 400'><rect width='400' height='400' fill='%23F5F7F3'/><circle cx='300' cy='110' r='70' fill='%23154734' opacity='.25'/><rect x='90' y='120' width='220' height='200' rx='14' fill='%23D8A500'/><rect x='90' y='120' width='220' height='56' rx='14' fill='%23000' opacity='.15'/><text x='200' y='155' fill='%23154734' font-family='serif' font-weight='bold' font-size='16' text-anchor='middle' letter-spacing='2'>ORELLI</text><circle cx='200' cy='245' r='34' fill='%23F7FAF5'/><circle cx='200' cy='245' r='14' fill='%23D8A500'/><circle cx='330' cy='330' r='26' fill='%23D8A500'/><circle cx='330' cy='330' r='9' fill='%23154734'/></svg>");
}
.img-box3 {
  background-image: url("data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 400'><rect width='400' height='400' fill='%23F5F7F3'/><circle cx='300' cy='110' r='70' fill='%23D8A500' opacity='.35'/><rect x='90' y='120' width='220' height='200' rx='14' fill='%23C67D28'/><rect x='90' y='120' width='220' height='56' rx='14' fill='%23000' opacity='.15'/><text x='200' y='155' fill='%23F7FAF5' font-family='serif' font-weight='bold' font-size='16' text-anchor='middle' letter-spacing='2'>ORELLI</text><circle cx='200' cy='245' r='34' fill='%23F7FAF5'/><circle cx='200' cy='245' r='14' fill='%23C67D28'/><circle cx='330' cy='330' r='26' fill='%23C67D28'/><circle cx='330' cy='330' r='9' fill='%23D8A500'/></svg>");
}
.img-box4 {
  background-image: url("data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 400'><rect width='400' height='400' fill='%23F5F7F3'/><circle cx='300' cy='110' r='70' fill='%23D8A500' opacity='.35'/><rect x='90' y='120' width='220' height='200' rx='14' fill='%23A82B11'/><rect x='90' y='120' width='220' height='56' rx='14' fill='%23000' opacity='.15'/><text x='200' y='155' fill='%23F7FAF5' font-family='serif' font-weight='bold' font-size='16' text-anchor='middle' letter-spacing='2'>ORELLI</text><circle cx='200' cy='245' r='34' fill='%23F7FAF5'/><circle cx='200' cy='245' r='14' fill='%23A82B11'/><circle cx='330' cy='330' r='26' fill='%23A82B11'/><circle cx='330' cy='330' r='9' fill='%23D8A500'/></svg>");
}
.img-box5 {
  background-image: url("data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 400 400'><rect width='400' height='400' fill='%23F5F7F3'/><circle cx='300' cy='110' r='70' fill='%23D8A500' opacity='.35'/><rect x='90' y='120' width='220' height='200' rx='14' fill='%23202B24'/><rect x='90' y='120' width='220' height='56' rx='14' fill='%23000' opacity='.15'/><text x='200' y='155' fill='%23F7FAF5' font-family='serif' font-weight='bold' font-size='16' text-anchor='middle' letter-spacing='2'>ORELLI</text><circle cx='200' cy='245' r='34' fill='%23F7FAF5'/><circle cx='200' cy='245' r='14' fill='%23202B24'/><circle cx='330' cy='330' r='26' fill='%23202B24'/><circle cx='330' cy='330' r='9' fill='%23D8A500'/></svg>");
}
</style>
</head>
<body>

<!-- Global SVG Symbols -->
<svg width="0" height="0" class="hidden" aria-hidden="true">
  <!-- View 1: Capsule Box Front -->
  <symbol id="v1" viewBox="0 0 400 400">
    <rect width="400" height="400" fill="var(--bg)"/>
    <circle cx="310" cy="100" r="75" fill="var(--accent)" opacity=".3"/>
    <rect x="85" y="105" width="230" height="220" rx="18" fill="var(--bx)"/>
    <rect x="85" y="105" width="230" height="58" rx="18" fill="#000" opacity=".2"/>
    <text x="200" y="142" fill="#F7FAF5" font-family="'Gilden', 'Gilda Display', 'Playfair Display', serif" font-weight="700" font-size="22" text-anchor="middle" letter-spacing="3">ORELLI</text>
    <text x="200" y="185" fill="#F7FAF5" font-family="'Figtree', sans-serif" font-weight="600" font-size="11" text-anchor="middle" opacity=".85" letter-spacing="1.5">ALUMINIUM CAPSULES</text>
    <circle cx="200" cy="245" r="38" fill="#F7FAF5"/>
    <circle cx="200" cy="245" r="16" fill="var(--bx)"/>
    <circle cx="330" cy="330" r="28" fill="var(--bx)"/>
    <circle cx="330" cy="330" r="10" fill="var(--accent)"/>
  </symbol>
  
  <!-- View 2: Aluminium Pod Angle -->
  <symbol id="v2" viewBox="0 0 400 400">
    <rect width="400" height="400" fill="var(--bg)"/>
    <circle cx="200" cy="200" r="130" fill="var(--bx)"/>
    <circle cx="200" cy="200" r="95" fill="#000" opacity=".18"/>
    <circle cx="200" cy="200" r="48" fill="var(--accent)"/>
    <circle cx="168" cy="162" r="16" fill="#FFF" opacity=".5"/>
    <text x="200" y="360" fill="var(--ink)" font-family="'Figtree', sans-serif" font-weight="700" font-size="12" text-anchor="middle" letter-spacing="1">100% RECYCLABLE ALUMINIUM</text>
  </symbol>

  <!-- View 3: Brewed Espresso Cup -->
  <symbol id="v3" viewBox="0 0 400 400">
    <rect width="400" height="400" fill="var(--bx)"/>
    <circle cx="270" cy="140" r="110" fill="var(--accent)"/>
    <ellipse cx="200" cy="320" rx="140" ry="26" fill="#F7FAF5"/>
    <path d="M110 170h180v40c0 50-36 82-90 82s-90-32-90-82z" fill="#FFF"/>
    <ellipse cx="200" cy="170" rx="90" ry="20" fill="#38241B"/>
    <ellipse cx="200" cy="170" rx="75" ry="14" fill="#D8A500" opacity=".7"/>
    <path d="M290 190c36 0 42 54-6 60" fill="none" stroke="#FFF" stroke-width="14" stroke-linecap="round"/>
    <path d="M175 130c-15-25 15-40 0-65M200 130c-15-25 15-40 0-65M225 130c-15-25 15-40 0-65" fill="none" stroke="#F7FAF5" stroke-width="6" stroke-linecap="round" opacity=".8"/>
  </symbol>
</svg>

<!-- Top Announcement Banner -->
@if($sBool('announcement_enabled', true))
<div class="bg-brand text-brandink text-xs sm:text-sm py-2 px-4 text-center font-medium transition-colors">
  ⚡ <span class="font-bold">{{ $s('announcement_bold') }}</span> • {{ $s('announcement_text') }} <span class="bg-accent text-ink px-2 py-0.5 rounded font-bold">{{ $s('announcement_code', 'WELCOME10') }}</span>
</div>
@endif

<!-- Header -->
<header class="sticky top-0 z-40 bg-bg/95 backdrop-blur border-b border-line">
  <div class="max-w-7xl mx-auto flex items-center justify-between px-4 sm:px-6 xl:px-8 py-3.5 sm:py-4">
    <!-- Logo with Gilden Typography or Uploaded Day/Night Logo -->
    <a href="/" class="flex items-center gap-2 sm:gap-2.5 font-display font-bold text-2xl sm:text-3xl tracking-tight text-brand shrink-0 mr-3 lg:mr-6">
      @if($logoLight !== '' || $logoDark !== '')
        <img src="{{ $logoLight !== '' ? $logoLight : $logoDark }}" alt="{{ $s('brand_name', 'Orelli') }}" style="height: {{ $logoHeight }}px;" class="orelli-logo-light w-auto object-contain" />
        <img src="{{ $logoDark !== '' ? $logoDark : $logoLight }}" alt="{{ $s('brand_name', 'Orelli') }}" style="height: {{ $logoHeight }}px;" class="orelli-logo-dark w-auto object-contain" />
      @else
        <span class="w-8 h-8 rounded-full bg-brand text-accent flex items-center justify-center text-base font-bold shadow-sm">{{ $s('logo_letter', 'O') }}</span>
        <span>{{ $s('brand_name', 'Orelli') }}</span>
      @endif
    </a>

    <!-- Desktop Navigation -->
    @php
      $navItems = $sArr('header_menu_json');
      if (empty($navItems)) {
        $navItems = [
          ['label' => 'Shop', 'href' => '#series', 'visible' => true, 'is_quiz' => false, 'children' => [
            ['label' => 'Nespresso® Compatible Capsules', 'href' => '#series', 'visible' => true],
            ['label' => 'Coffee Beans', 'href' => '#coffee-beans', 'visible' => true],
          ]],
          ['label' => 'Custom Pack', 'href' => '#builder', 'visible' => true, 'is_quiz' => false],
          ['label' => 'Origins', 'href' => '#origins', 'visible' => true, 'is_quiz' => false],
          ['label' => 'Our Story', 'href' => '#story', 'visible' => true, 'is_quiz' => false],
          ['label' => 'Sustainability', 'href' => '#sustainability', 'visible' => true, 'is_quiz' => false],
          ['label' => 'Blog', 'href' => '/blog', 'visible' => true, 'is_quiz' => false],
          ['label' => 'FAQs', 'href' => '#faqs', 'visible' => true, 'is_quiz' => false],
          ['label' => 'Contact', 'href' => '#contact', 'visible' => true, 'is_quiz' => false],
          ['label' => 'Coffee Quiz', 'href' => '#quiz', 'visible' => true, 'is_quiz' => true],
        ];
      }
    @endphp
    <nav class="hidden lg:flex items-center gap-2.5 xl:gap-5 font-display text-[13px] xl:text-base text-ink whitespace-nowrap">
      @foreach($navItems as $nav)
        @if(filter_var($nav['visible'] ?? true, FILTER_VALIDATE_BOOLEAN))
          @if(filter_var($nav['is_quiz'] ?? false, FILTER_VALIDATE_BOOLEAN))
            <a href="{{ $nav['href'] ?? '#quiz' }}" onclick="window.openQuizModal(); return false;" class="text-brand font-bold flex items-center gap-1.5 hover:opacity-85 transition bg-brand/10 border border-brand/20 px-3 py-1.5 rounded-full text-xs whitespace-nowrap shrink-0 shadow-2xs"><span>✨</span> {{ $nav['label'] ?? 'Coffee Quiz' }}</a>
          @elseif(!empty($nav['children']) && is_array($nav['children']))
            <div class="relative group">
              <a href="{{ $nav['href'] ?? '#' }}" class="hover:text-brand transition-colors whitespace-nowrap inline-flex items-center gap-1" aria-haspopup="true">
                {{ $nav['label'] ?? '' }}
                <svg class="w-3 h-3 transition-transform group-hover:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
              </a>
              <div class="absolute left-0 top-full pt-3 hidden group-hover:block group-focus-within:block z-50">
                <div class="min-w-[260px] rounded-2xl border border-line bg-surface shadow-xl p-2">
                  @foreach($nav['children'] as $child)
                    @if(is_array($child) && filter_var($child['visible'] ?? true, FILTER_VALIDATE_BOOLEAN))
                      <a href="{{ $child['href'] ?? '#' }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-bg hover:text-brand transition-colors whitespace-nowrap">{{ $child['label'] ?? '' }}</a>
                    @endif
                  @endforeach
                </div>
              </div>
            </div>
          @else
            <a href="{{ $nav['href'] ?? '#' }}" class="hover:text-brand transition-colors whitespace-nowrap">{{ $nav['label'] ?? '' }}</a>
          @endif
        @endif
      @endforeach
    </nav>

    <!-- Header Actions -->
    <div class="flex items-center gap-2 sm:gap-2.5 lg:gap-3 shrink-0 ml-2 lg:ml-4">
      <!-- User Login / Account Button (OTP Auth) -->
      <button id="authBtn" type="button" onclick="window.handleAuthClick()" class="flex items-center gap-1.5 border border-line bg-surface rounded-full px-2.5 sm:px-3 py-1.5 text-xs font-bold hover:border-brand transition text-ink shadow-sm" title="Account / Login">
        <span id="authIcon">👤</span>
        <span id="authLabel" class="hidden sm:inline-block max-w-[5.5rem] xl:max-w-[10rem] truncate">Log in</span>
      </button>

      <!-- Dark/Light Theme Toggle -->
      @if($themeToggleEnabled)
      <button id="themeBtn" type="button" aria-label="Toggle theme" class="p-2 rounded-full border border-line bg-surface hover:border-brand transition-colors text-ink">
        <svg id="themeIconSun" class="w-4 h-4 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
        <svg id="themeIconMoon" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" /></svg>
      </button>
      @endif

      <!-- Cart Button -->
      <button id="cartBtn" type="button" class="flex items-center gap-1.5 bg-brand text-brandink rounded-full px-3 py-1.5 sm:px-4 sm:py-2 text-xs sm:text-sm font-bold shadow-sm hover:opacity-95 transition-opacity" title="Shopping Cart">
        <svg class="w-4 h-4 text-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
        <span class="hidden sm:inline whitespace-nowrap">Cart</span>
        <span id="cartCountBadge" class="bg-accent text-ink rounded-full px-1.5 py-0.1 text-[11px] font-bold">0</span>
      </button>

      <!-- Mobile Hamburger Button -->
      <button id="mobileMenuBtn" type="button" aria-label="Open menu" class="lg:hidden p-2 rounded-xl border border-line bg-surface text-ink hover:border-brand transition">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
      </button>
    </div>
  </div>
</header>

<!-- ========================================== -->
<!-- 1. HOME VIEW                              -->
<!-- ========================================== -->
<main id="homeView" class="flex-1" @if(!empty($blogPage)) hidden @endif>
  @if(count($heroSlides) > 0)
  <!-- Hero Banner Slider (full width, separate desktop / mobile images) -->
  @if(trim((string) ($heroSlides[0]['title'] ?? '')) === '')
  <h1 class="sr-only">{{ $s('hero_title_line', 'Your 11 AM café break,') }} {{ $s('hero_title_italic', 'at home.') }}</h1>
  @endif
  <section id="heroSlider" class="relative w-full overflow-hidden bg-[#0D1913]" aria-roledescription="carousel" aria-label="Featured offers" data-interval="{{ $heroInterval }}">
    <div class="hero-track flex" data-hero-track>
      @foreach($heroSlides as $hIdx => $slide)
      @php
        $hTitle = trim((string) ($slide['title'] ?? ''));
        $hItalic = trim((string) ($slide['title_italic'] ?? ''));
        $hSub = trim((string) ($slide['subtitle'] ?? ''));
        $hBtn = trim((string) ($slide['button_label'] ?? ''));
        $hLink = $safeLink($slide['button_link'] ?? '');
        $hMobile = trim((string) ($slide['mobile_image'] ?? ''));
        $hAlt = trim((string) ($slide['alt'] ?? '')) ?: ($hTitle !== '' ? trim($hTitle.' '.$hItalic) : $s('brand_full_name', 'Orelli Coffee'));
        $hPos = (string) ($slide['text_position'] ?? 'left');
        if (! in_array($hPos, ['left', 'center', 'right'], true)) $hPos = 'left';
        $hLight = ($slide['text_theme'] ?? 'light') !== 'dark';
        $hHasText = $hTitle !== '' || $hItalic !== '' || $hSub !== '' || ($hBtn !== '' && $hLink !== '');
        $hTag = $hIdx === 0 ? 'h1' : 'h2';
        $hShade = $hLight
          ? ($hPos === 'center' ? 'bg-black/35' : ($hPos === 'right' ? 'bg-gradient-to-t md:bg-gradient-to-l from-black/70 via-black/30 to-transparent' : 'bg-gradient-to-t md:bg-gradient-to-r from-black/70 via-black/30 to-transparent'))
          : ($hPos === 'center' ? 'bg-white/35' : ($hPos === 'right' ? 'bg-gradient-to-t md:bg-gradient-to-l from-white/75 via-white/30 to-transparent' : 'bg-gradient-to-t md:bg-gradient-to-r from-white/75 via-white/30 to-transparent'));
      @endphp
      <div class="hero-slide relative w-full shrink-0 aspect-[4/5] md:aspect-[1920/700]" role="group" aria-roledescription="slide" aria-label="{{ $hIdx + 1 }} of {{ count($heroSlides) }}" data-hero-slide>
        <picture>
          @if($hMobile !== '')
          <source media="(max-width: 767px)" srcset="{{ $hMobile }}">
          @endif
          <img src="{{ $slide['desktop_image'] }}" alt="{{ $hAlt }}" class="absolute inset-0 w-full h-full object-cover" @if($hIdx === 0) fetchpriority="high" @else loading="lazy" @endif>
        </picture>
        @if($hHasText)
        <div class="absolute inset-0 {{ $hShade }}" aria-hidden="true"></div>
        <div class="absolute inset-0 flex items-end md:items-center">
          <div class="max-w-6xl mx-auto w-full px-5 sm:px-8 pb-14 md:pb-0 flex {{ $hPos === 'center' ? 'justify-center' : ($hPos === 'right' ? 'md:justify-end' : 'justify-start') }}">
            <div class="max-w-xl {{ $hPos === 'center' ? 'text-center' : ($hPos === 'right' ? 'md:text-right' : '') }} {{ $hLight ? 'text-white' : 'text-[#11221A]' }}">
              @if($hTitle !== '' || $hItalic !== '')
              <{{ $hTag }} class="font-display font-bold text-3xl sm:text-5xl lg:text-6xl leading-[1.08] tracking-tight drop-shadow-sm">
                {{ $hTitle }} @if($hItalic !== '')<span class="italic font-normal {{ $hLight ? 'text-accent' : 'text-[#154734]' }}">{{ $hItalic }}</span>@endif
              </{{ $hTag }}>
              @endif
              @if($hSub !== '')
              <p class="mt-3 sm:mt-5 text-sm sm:text-lg leading-relaxed {{ $hLight ? 'text-white/90' : 'text-[#11221A]/85' }}">{{ $hSub }}</p>
              @endif
              @if($hBtn !== '' && $hLink !== '')
              <a href="{{ $hLink }}" class="inline-block mt-5 sm:mt-8 bg-brand text-brandink font-bold rounded-full px-7 py-3.5 shadow-sm hover:opacity-95 transition">{{ $hBtn }}</a>
              @endif
            </div>
          </div>
        </div>
        @elseif($hLink !== '')
        <a href="{{ $hLink }}" class="absolute inset-0" aria-label="{{ $hAlt }}"></a>
        @endif
      </div>
      @endforeach
    </div>
    @if(count($heroSlides) > 1)
    <button type="button" data-hero-prev aria-label="Previous slide" class="hidden md:flex absolute left-4 top-1/2 -translate-y-1/2 w-11 h-11 items-center justify-center rounded-full bg-white/80 text-[#11221A] shadow hover:bg-white transition">
      <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
    </button>
    <button type="button" data-hero-next aria-label="Next slide" class="hidden md:flex absolute right-4 top-1/2 -translate-y-1/2 w-11 h-11 items-center justify-center rounded-full bg-white/80 text-[#11221A] shadow hover:bg-white transition">
      <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
    </button>
    <div class="absolute bottom-4 left-0 right-0 flex justify-center gap-2">
      @foreach($heroSlides as $hIdx => $slide)
      <button type="button" class="hero-dot" data-hero-dot="{{ $hIdx }}" aria-label="Go to slide {{ $hIdx + 1 }}" @if($hIdx === 0) aria-current="true" @endif></button>
      @endforeach
    </div>
    @endif
  </section>
  @else
  <!-- Hero Section -->
  <section class="max-w-6xl mx-auto px-5 pt-12 pb-16 grid md:grid-cols-2 gap-10 items-center">
    <div>
      <!-- Badges Row: Nespresso + Vegetarian + Express -->
      <div class="flex flex-wrap items-center gap-2 mb-4">
        <span class="inline-flex items-center gap-1.5 bg-surface border border-line rounded-full px-3 py-1 text-xs font-bold text-ink shadow-sm">
          <span class="w-2 h-2 rounded-full bg-accent animate-pulse"></span>
          {{ $s('hero_badge_1', 'Nespresso® Compatible') }}
        </span>
        <span class="inline-flex items-center gap-1.5 bg-surface border border-line rounded-full px-3 py-1 text-xs font-bold text-ink shadow-sm">
          <span class="w-3.5 h-3.5 border-2 border-green-600 rounded flex items-center justify-center p-0.5"><span class="w-1.5 h-1.5 rounded-full bg-green-600"></span></span>
          {{ $s('hero_badge_2', 'Vegetarian') }}
        </span>
        <span class="inline-flex items-center gap-1.5 bg-brand/10 text-brand border border-brand/20 rounded-full px-3 py-1 text-xs font-bold shadow-sm">
          {{ $s('hero_badge_3', '⚡ 1-2 Day Express Delivery') }}
        </span>
      </div>

      <h1 class="font-display font-bold text-4xl sm:text-6xl leading-[1.08] tracking-tight text-ink">
        {{ $s('hero_title_line', 'Your 11 AM café break,') }} <span class="italic text-brand font-normal">{{ $s('hero_title_italic', 'at home.') }}</span>
      </h1>
      <p class="mt-5 text-base sm:text-lg text-mute max-w-md leading-relaxed font-normal">
        {{ $s('hero_subtitle') }}
      </p>
      <div class="mt-8 flex flex-wrap gap-3 sm:gap-4 items-center">
        <a href="#series" class="bg-brand text-brandink font-bold rounded-full px-7 py-3.5 shadow-sm hover:opacity-95 transition">{{ $s('hero_primary_cta', 'Shop Capsules') }}</a>
        <a href="#builder" class="border-2 border-brand text-brand rounded-full px-7 py-3.5 font-bold hover:bg-brand hover:text-brandink transition">{{ $s('hero_secondary_cta', 'Build Custom Pack') }}</a>
        <button type="button" onclick="window.openQuizModal()" class="inline-flex items-center gap-2 bg-surface hover:bg-bg border border-brand/40 text-ink rounded-full px-5 py-3 font-bold text-xs sm:text-sm shadow-sm hover:border-brand transition">
          <span>✨</span>
          <span>{{ $s('hero_quiz_cta', 'Find My Blend (45s Quiz)') }}</span>
          <span class="text-brand">&rarr;</span>
        </button>
      </div>
      <p class="mt-4 text-xs text-mute font-medium">{{ $s('hero_social_proof') }}</p>
    </div>
    
    <div class="img-hero relative h-72 sm:h-96 rounded-3xl shadow-md border border-line" @if($s('hero_image_url') !== '') style="background-image: url('{{ $s('hero_image_url') }}');" @endif role="img" aria-label="A steaming cup of fresh artisanal coffee with crema">
      <div class="absolute right-4 bottom-5 bg-accent text-ink font-bold rounded-full px-5 py-2.5 -rotate-3 shadow-lg text-sm sm:text-base">
        {{ $s('hero_image_pill', '10 Pods + 1 on us ✨') }}
      </div>
    </div>
  </section>
  @endif

  <!-- Core Value Propositions: 5 Pillars Trust Strip -->
  <section class="border-y border-line bg-surface">
    <div class="max-w-6xl mx-auto px-5 py-6 grid grid-cols-2 md:grid-cols-5 gap-6 text-sm font-medium text-center">
      @foreach($sArr('trust_pillars_json') as $pIdx => $pillar)
      <div class="{{ $loop->last ? 'col-span-2 md:col-span-1 ' : '' }}flex flex-col items-center gap-1">
        @if(!empty($pillar['veg']))
          <span class="w-6 h-6 border-2 border-green-600 rounded flex items-center justify-center my-0.5"><span class="w-3 h-3 rounded-full bg-green-600"></span></span>
        @else
          <span class="text-2xl">{{ $pillar['icon'] ?? '☕' }}</span>
        @endif
        <span class="font-bold text-ink">{{ $pillar['title'] ?? '' }}</span>
        <span class="text-xs {{ !empty($pillar['highlight']) ? 'text-brand font-bold' : 'text-mute' }}">{{ $pillar['subtitle'] ?? '' }}</span>
      </div>
      @endforeach
    </div>
  </section>

  <!-- SHOP CAPSULES (BOUTIQUE LUXE) -->
  <section id="series" class="bg-surface border-y border-line py-16 scroll-mt-28">
    <div class="max-w-6xl mx-auto px-5">
      <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8 pb-4 border-b border-line">
        <div>
          <h2 class="font-display font-bold text-3xl sm:text-4xl tracking-tight text-ink">{{ $s('variant_3_title', 'Shop Signature Capsules') }}</h2>
          <p class="mt-1 text-xs sm:text-sm text-mute">{{ $s('variant_3_subtitle', 'Calibrated intensity, single-origin precision, and Subscribe & Save convenience.') }}</p>
        </div>
        <a href="#builder" class="text-xs font-bold text-brand hover:underline shrink-0">Build custom pack &rarr;</a>
      </div>

      <div id="homeProductsGrid-v3" class="flex sm:grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3.5 sm:gap-5 overflow-x-auto sm:overflow-visible no-scrollbar pb-3 sm:pb-0 snap-x snap-mandatory items-stretch px-1 sm:px-0">
        <!-- Rendered by JS -->
      </div>
    </div>
  </section>

  <!-- SHOP COFFEE BEANS -->
  <section id="coffee-beans" class="bg-bg py-16 scroll-mt-28">
    <div class="max-w-6xl mx-auto px-5">
      <div class="mb-8 pb-4 border-b border-line">
        <h2 class="font-display font-bold text-3xl sm:text-4xl tracking-tight text-ink">{{ $s('beans_title', 'Coffee Beans') }}</h2>
        <p class="mt-1 text-xs sm:text-sm text-mute">{{ $s('beans_subtitle', 'Freshly roasted coffee in 250g, 500g and 1kg packs, ground the way you brew.') }}</p>
      </div>
      <div id="beansGrid" class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-5">
        <!-- Rendered by JS -->
      </div>
      <p id="beansEmpty" class="hidden rounded-2xl border border-dashed border-line bg-surface px-5 py-8 text-center text-sm text-mute">Fresh coffee beans are coming soon.</p>
    </div>
  </section>

  <!-- Build Your Own Banner -->
  @php
    $promoDesktop = trim($s('build_promo_image_url'));
    $promoMobile = trim($s('build_promo_image_mobile_url'));
  @endphp
  @if($promoDesktop !== '' || $promoMobile !== '')
  <section id="buildPromo" class="relative w-full overflow-hidden bg-[#0D1913] my-16 aspect-[4/5] md:aspect-[1920/700]">
    <picture>
      @if($promoMobile !== '')
      <source media="(max-width: 767px)" srcset="{{ $promoMobile }}">
      @endif
      <img src="{{ $promoDesktop !== '' ? $promoDesktop : $promoMobile }}" alt="" loading="lazy" class="absolute inset-0 w-full h-full object-cover">
    </picture>
    <div class="absolute inset-0 bg-gradient-to-t md:bg-gradient-to-r from-black/75 via-black/35 to-transparent" aria-hidden="true"></div>
    <div class="absolute inset-0 flex items-end md:items-center">
      <div class="max-w-6xl mx-auto w-full px-5 sm:px-8 pb-10 md:pb-0">
        <div class="max-w-xl text-white">
          <span class="inline-block bg-accent text-[#11221A] text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full mb-3">{{ $s('build_promo_badge', 'Save up to 15%') }}</span>
          <h2 class="font-display font-bold text-3xl sm:text-5xl leading-[1.08] tracking-tight drop-shadow-sm">{{ $s('build_promo_title') }}</h2>
          <p class="mt-3 sm:mt-5 text-sm sm:text-lg leading-relaxed text-white/90">{{ $s('build_promo_subtitle') }}</p>
          <a href="#builder" class="inline-block mt-5 sm:mt-8 bg-accent text-[#11221A] font-bold rounded-full px-7 py-3.5 shadow hover:opacity-95 transition">
            {{ $s('build_promo_cta', 'Start Building Your Box') }} &rarr;
          </a>
        </div>
      </div>
    </div>
  </section>
  @else
  <section id="buildPromo" class="max-w-6xl mx-auto px-5 py-16">
    <div class="rounded-3xl bg-brand text-brandink p-8 sm:p-14 grid md:grid-cols-2 gap-8 items-center shadow-md">
      <div>
        <span class="inline-block bg-accent text-ink text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full mb-3">{{ $s('build_promo_badge', 'Save up to 15%') }}</span>
        <h2 class="font-display font-bold text-3xl sm:text-4xl tracking-tight">{{ $s('build_promo_title') }}</h2>
        <p class="mt-3 opacity-90 max-w-md text-sm sm:text-base leading-relaxed">
          {{ $s('build_promo_subtitle') }}
        </p>
        <a href="#builder" class="inline-block mt-6 bg-accent text-ink font-bold rounded-full px-7 py-3.5 shadow hover:opacity-95 transition">
          {{ $s('build_promo_cta', 'Start Building Your Box') }} &rarr;
        </a>
      </div>
      <div class="flex justify-center items-center gap-4" aria-hidden="true">
        <div class="pod w-20 h-20 sm:w-28 sm:h-28 -rotate-12"></div>
        <div class="pod w-24 h-24 sm:w-32 sm:h-32 mt-6 shadow-xl"></div>
        <div class="pod w-20 h-20 sm:w-28 sm:h-28 rotate-12"></div>
      </div>
    </div>
  </section>
  @endif

  <!-- Why Orelli -->
  <section id="why-orelli" class="max-w-6xl mx-auto px-5 pb-16">
    <h2 class="font-display font-bold text-3xl sm:text-4xl tracking-tight text-ink">{{ $s('why_pillars_title', 'Why coffee lovers choose Orelli') }}</h2>
    <div class="mt-8 grid md:grid-cols-3 gap-6">
      @foreach($sArr('why_pillars_json') as $wp)
      <div class="border-t-2 border-brand pt-5">
        <span class="text-xs font-bold uppercase tracking-wider text-accent">{{ $wp['kicker'] ?? '' }}</span>
        <h3 class="font-display font-bold text-xl mt-1 text-ink">{{ $wp['title'] ?? '' }}</h3>
        <p class="mt-2 text-mute text-sm leading-relaxed">{{ $wp['body'] ?? '' }}</p>
      </div>
      @endforeach
    </div>
  </section>

  <!-- ========================================== -->
  <!-- COFFEE ORIGINS & INTERACTIVE WORLD MAP       -->
  <!-- ========================================== -->
  <section id="origins" class="max-w-6xl mx-auto px-5 py-16">
    <div class="text-center max-w-3xl mx-auto mb-12">
      <span class="inline-block bg-accent text-ink text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full mb-3">{{ $s('origins_badge') }}</span>
      <h2 class="font-display font-bold text-3xl sm:text-4xl text-ink">{{ $s('origins_title', 'Coffee Origins') }}</h2>
      <p class="font-display italic text-lg sm:text-xl text-brand mt-1 font-semibold">{{ $s('origins_quote') }}</p>
      <p class="mt-4 text-mute text-sm sm:text-base leading-relaxed">
        {{ $s('origins_description') }}
      </p>
    </div>

    <!-- Interactive World Map Container -->
    <div class="rounded-3xl border border-line bg-surface p-6 sm:p-10 shadow-lg relative overflow-hidden">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-line gap-4">
        <div>
          <span class="text-xs font-bold uppercase tracking-wider text-accent">Interactive Sourcing Map</span>
          <h3 class="font-display font-bold text-xl sm:text-2xl text-ink mt-0.5">Where Our Coffee Comes From</h3>
          <p class="text-xs text-mute mt-1">Click on any region or pin below to explore the origins behind our signature blends.</p>
        </div>
        <div class="flex items-center gap-2 bg-brand/10 border border-brand/20 px-3.5 py-1.5 rounded-full text-xs font-bold text-brand shrink-0">
          <span class="w-2 h-2 rounded-full bg-brand animate-ping"></span>
          <span>{{ $origins->count() }} World-Renowned Regions</span>
        </div>
      </div>

      <!-- Stylized SVG World Map with Highlighted Coffee Belt Origins -->
      <div class="mt-8 relative w-full aspect-[16/9] max-h-[460px] bg-bg rounded-2xl border border-line overflow-hidden flex items-center justify-center">
                <svg viewBox="0 0 1000 500" class="w-full h-full object-cover select-none" xmlns="http://www.w3.org/2000/svg">
          <defs>
            <linearGradient id="coffeeBeltGrad" x1="0%" y1="0%" x2="0%" y2="100%">
              <stop offset="0%" stop-color="#D8A500" stop-opacity="0.03" />
              <stop offset="50%" stop-color="#D8A500" stop-opacity="0.12" />
              <stop offset="100%" stop-color="#D8A500" stop-opacity="0.03" />
            </linearGradient>
          </defs>

          <!-- Lat/Long Meridians & Tropics -->
          <g stroke="currentColor" class="text-line/60" stroke-width="0.75" stroke-dasharray="4 4" fill="none">
            <line x1="0" y1="250" x2="1000" y2="250" stroke-width="1.2" stroke-dasharray="none" /> <!-- Equator -->
            <line x1="0" y1="185" x2="1000" y2="185" /> <!-- Tropic of Cancer 23.5° N -->
            <line x1="0" y1="315" x2="1000" y2="315" /> <!-- Tropic of Capricorn 23.5° S -->
            <line x1="100" y1="0" x2="100" y2="500" />
            <line x1="200" y1="0" x2="200" y2="500" />
            <line x1="300" y1="0" x2="300" y2="500" />
            <line x1="400" y1="0" x2="400" y2="500" />
            <line x1="500" y1="0" x2="500" y2="500" />
            <line x1="600" y1="0" x2="600" y2="500" />
            <line x1="700" y1="0" x2="700" y2="500" />
            <line x1="800" y1="0" x2="800" y2="500" />
            <line x1="900" y1="0" x2="900" y2="500" />
          </g>

          <!-- Coffee Belt Equatorial Shading Band -->
          <rect x="0" y="185" width="1000" height="130" fill="url(#coffeeBeltGrad)" />
          <text x="35" y="200" class="text-[10px] font-bold fill-accent tracking-widest uppercase">The Global Coffee Belt (23.5° N - 23.5° S)</text>

          <!-- Accurate World Continents Silhouette (Real GeoJSON Geography) -->
          <g fill="currentColor" class="text-line/65 transition-colors">
            <path d="M670.0 151.0L672.9 152.0L675.0 151.7L675.5 150.4L677.7 150.0L679.3 149.1L679.9 146.9L682.2 146.4L682.6 145.4L683.9 146.1L686.3 146.2L688.4 146.8L691.3 146.3L693.1 145.5L694.8 145.6L695.5 144.1L696.7 143.1L698.2 143.7L698.7 144.7L698.5 147.0L699.6 147.9L701.8 147.1L703.5 145.8L705.4 146.1L708.3 146.1L707.2 147.2L705.7 147.7L702.6 148.0L699.6 148.6L698.0 149.8L698.6 151.0L698.9 152.4L697.5 153.5L697.7 154.6L696.9 155.6L694.3 155.5L695.3 157.3L693.6 158.0L692.4 159.7L692.5 161.4L691.5 162.2L690.4 161.9L688.3 162.3L685.9 163.0L684.4 164.6L684.3 167.0L680.7 168.1L678.8 167.9L676.5 168.1L673.7 168.6L669.1 167.1L671.6 164.6L671.4 162.8L669.3 162.4L669.1 160.6L668.2 158.4L669.3 156.9L668.1 156.5L668.9 154.4L670.0 151.0Z M545.4 266.3L546.0 268.4L546.8 270.1L548.5 272.4L550.4 272.2L552.8 272.2L553.9 269.9L555.7 269.8L557.2 269.3L557.0 270.3L560.4 270.3L560.4 272.0L561.0 273.1L560.6 274.7L560.8 276.5L561.7 277.5L561.5 280.8L563.4 280.6L565.2 280.2L566.4 280.4L566.4 282.6L566.9 283.9L566.5 284.9L566.7 285.9L560.9 285.8L560.8 294.7L562.7 296.9L564.5 298.7L559.4 299.8L552.7 299.4L550.7 298.1L539.5 298.2L537.4 297.1L535.6 297.1L533.9 297.5L532.6 298.1L532.3 296.3L532.7 293.9L533.7 291.3L533.8 290.1L534.7 287.6L535.4 286.5L537.0 284.7L537.9 283.4L538.2 281.4L538.0 279.8L537.2 278.8L536.4 277.1L535.8 275.5L536.8 273.8L535.9 271.1L535.4 269.2L534.0 267.5L535.4 266.6L537.2 266.3L545.4 266.3Z M534.5 265.8L533.1 264.0L534.2 262.8L536.1 263.3L535.1 263.9L534.5 265.8Z M557.2 133.7L556.8 134.7L557.2 135.9L558.4 136.5L557.4 137.7L556.0 139.9L553.9 138.2L553.7 136.9L553.9 135.0L553.8 133.7L554.8 131.4L555.8 131.7L557.0 132.7L557.2 133.7Z M643.3 182.7L646.0 182.8L648.3 182.9L650.0 183.0L651.9 181.1L654.0 179.3L655.8 177.6L656.3 178.6L656.7 180.8L655.2 180.8L655.0 182.6L654.2 184.7L653.4 185.8L653.4 186.9L644.4 186.1L643.4 183.3Z M318.1 403.3L315.4 403.5L314.0 402.5L312.3 402.4L309.4 402.4L309.3 396.2L310.4 397.5L311.8 399.6L315.4 401.2L319.3 401.9L318.1 403.3Z M319.5 311.3L321.2 313.3L322.3 311.1L325.4 311.2L331.0 316.3L333.3 316.8L336.6 318.8L339.5 319.9L339.9 321.1L337.2 325.3L340.0 326.1L343.1 326.5L345.3 326.1L347.8 323.9L348.3 321.5L349.6 321.0L351.0 322.6L351.0 324.8L348.6 326.3L346.8 327.4L343.6 330.1L339.9 333.9L339.2 336.2L338.5 339.0L338.5 341.8L337.7 344.2L337.5 345.6L341.0 348.0L340.7 349.9L342.4 351.1L342.3 352.5L339.6 356.1L335.5 357.6L329.9 358.1L326.8 357.9L327.4 359.5L326.9 361.6L327.4 363.0L325.7 364.0L322.9 364.4L320.2 363.3L319.1 364.1L319.5 366.8L321.4 367.7L322.9 366.8L323.7 368.2L321.2 369.1L318.9 370.8L318.5 373.6L317.9 375.1L315.3 375.1L313.1 376.5L312.3 378.6L315.0 380.6L317.7 381.2L316.7 383.7L313.4 385.3L311.6 388.5L309.1 389.6L307.9 390.9L308.8 393.8L310.7 395.4L309.5 395.3L306.9 394.8L300.2 394.5L299.1 392.8L299.1 390.8L297.3 390.9L296.3 389.9L296.1 387.0L298.2 385.8L299.1 384.0L298.8 382.6L300.2 380.2L301.2 376.6L300.9 374.9L302.2 374.4L301.9 373.4L300.6 372.8L301.5 371.6L300.2 370.6L299.6 367.4L300.7 366.8L300.2 363.4L300.9 360.6L301.6 358.1L303.3 357.1L302.4 354.4L302.4 351.8L304.5 350.0L304.5 347.7L306.1 345.0L306.1 342.4L304.1 337.1L305.8 334.3L305.5 331.6L306.5 329.1L308.3 326.4L310.3 324.7L309.5 323.6L310.0 318.1L313.0 316.7L313.9 313.9L315.9 310.6L319.5 311.3Z M621.1 135.9L624.9 135.4L626.6 136.6L627.5 138.3L627.9 139.9L629.1 140.4L629.2 142.3L628.2 142.4L627.0 140.8L625.8 140.4L624.4 139.7L623.3 138.9L621.3 138.2L621.5 136.8Z M691.5 385.1L693.3 385.9L695.9 386.3L695.2 388.1L691.0 388.3L690.9 386.8L691.3 385.6Z M903.9 363.3L906.6 364.3L908.1 363.9L910.2 363.4L911.9 363.5L912.1 366.8L911.2 367.8L910.9 370.0L909.9 369.3L908.0 371.2L905.7 371.0L904.0 368.6L903.6 366.8L902.0 364.3L902.1 363.1L903.9 363.3Z M898.8 288.2L899.8 290.4L901.6 289.4L902.5 290.5L903.8 291.6L903.5 292.9L904.1 295.2L904.5 296.6L906.0 299.3L905.7 300.8L906.6 302.7L909.6 304.1L911.6 305.4L913.5 306.6L914.7 309.1L915.8 312.1L916.9 311.5L918.0 312.7L919.2 315.2L921.1 316.9L922.4 317.9L924.6 320.2L925.4 322.4L925.4 324.0L925.3 325.7L926.6 328.1L926.4 330.5L925.9 331.8L925.2 334.3L925.2 335.9L924.7 337.9L923.5 340.4L921.4 341.8L920.4 343.9L919.5 345.3L918.7 347.7L917.6 349.1L916.9 351.2L916.5 353.1L915.1 354.9L912.0 355.0L909.4 356.2L908.1 357.2L906.4 358.4L904.1 357.2L902.4 356.7L902.9 355.3L901.3 355.8L898.9 357.8L896.5 357.1L894.9 356.6L893.4 356.4L890.7 355.6L888.9 353.9L888.4 351.8L887.7 350.4L886.3 349.3L883.7 348.9L884.6 347.6L883.9 345.5L882.6 347.4L880.1 347.9L881.5 346.4L882.0 344.8L883.0 343.4L882.8 341.4L880.5 343.8L878.8 344.7L877.7 346.9L875.6 345.8L875.7 344.3L873.9 342.3L872.5 341.2L869.4 338.9L867.5 338.8L864.8 337.5L859.8 337.8L856.2 338.7L853.1 339.7L850.4 339.5L847.5 340.9L845.1 341.6L844.5 343.0L843.5 344.1L841.1 344.2L839.4 344.5L836.9 343.9L834.9 344.3L833.0 344.4L831.4 345.9L829.2 346.5L827.8 347.4L825.8 347.3L824.0 347.3L821.0 345.5L819.5 345.0L819.6 343.4L821.0 343.0L821.3 341.4L821.7 339.5L821.4 337.8L819.9 335.0L819.4 333.4L819.6 331.8L818.4 330.0L817.1 328.1L816.8 325.9L815.2 323.7L814.8 322.5L816.1 323.7L815.1 321.2L816.5 322.0L817.3 323.1L817.3 321.6L815.9 319.4L815.0 317.7L815.3 316.1L816.2 314.1L815.9 312.4L817.1 310.4L817.3 312.5L818.5 310.6L820.7 309.7L822.1 308.5L824.2 307.5L825.5 307.3L828.4 306.6L830.1 306.3L831.3 305.4L832.8 305.5L835.7 304.7L837.2 303.4L837.9 302.0L839.6 300.5L839.7 299.4L839.8 297.9L841.7 295.6L842.9 298.0L844.1 297.4L843.1 296.1L843.9 294.8L845.2 295.4L845.5 293.2L847.0 291.9L847.7 290.8L849.1 290.3L850.3 289.9L851.6 288.8L853.0 288.4L855.0 289.7L856.6 291.3L858.3 291.3L860.1 291.6L859.5 290.1L860.8 287.8L862.1 287.1L862.8 284.8L864.5 283.8L865.9 284.2L868.3 283.7L868.2 282.2L866.2 281.3L867.7 280.9L869.5 281.6L871.0 282.7L873.3 283.5L875.8 284.0L877.5 283.2L878.5 283.5L880.4 284.3L879.7 285.8L878.6 286.9L878.0 288.1L877.2 289.5L876.2 290.9L878.6 293.2L880.7 294.1L882.2 295.0L884.2 296.7L886.4 297.4L889.5 299.2L891.3 298.2L891.9 296.8L892.4 295.5L892.8 294.0L893.6 291.8L893.2 290.4L893.1 288.1L893.5 286.0L893.6 284.5L894.2 283.0L894.8 281.5L895.9 279.6L896.7 281.0L896.9 282.7L897.7 284.2L898.7 285.7L898.9 287.2L898.8 288.2Z M547.2 116.3L547.0 117.5L545.4 117.5L545.0 119.9L542.0 120.4L540.6 121.0L538.4 120.8L534.4 120.1L533.8 119.1L531.0 119.6L529.0 119.7L527.6 119.7L526.3 119.2L526.7 118.0L528.9 118.6L531.7 118.0L533.7 117.5L535.1 117.6L536.2 117.7L535.8 115.9L536.8 115.5L537.8 114.2L539.8 115.1L541.4 114.0L542.4 113.8L544.5 114.6L545.8 114.5L547.1 115.0L547.2 116.3Z M625.0 139.6L627.1 140.4L628.2 142.4L626.3 142.0L624.9 140.7L624.4 139.7Z M631.6 135.5L632.8 135.7L635.0 133.9L636.4 135.3L637.8 137.3L639.1 137.4L637.7 138.4L637.2 140.6L635.7 142.2L635.8 143.6L633.4 142.2L634.3 140.9L632.5 140.3L629.2 142.3L629.1 140.4L627.9 139.9L626.7 139.2L626.0 137.3L625.5 136.2L625.6 135.0L627.7 135.8L629.2 135.9L628.2 134.1L629.7 133.8L631.6 135.5Z M581.5 262.5L581.3 259.1L580.6 257.9L582.3 258.1L583.2 256.5L584.6 256.7L584.8 257.8L585.4 259.3L583.7 261.4L582.6 262.4L581.5 262.5Z M509.2 107.4L511.2 107.6L513.8 107.0L515.6 108.2L517.1 108.9L516.8 110.8L515.8 112.4L513.3 111.2L511.9 111.4L510.0 110.1L508.7 108.9L507.4 108.9L507.0 107.9L509.2 107.4Z M507.5 232.6L505.2 232.9L504.5 231.0L504.6 224.6L504.0 222.7L503.0 221.7L502.5 219.5L503.5 219.1L504.0 217.9L505.4 217.7L506.9 216.0L507.9 216.0L510.0 217.6L510.5 220.2L510.0 221.3L508.9 223.8L507.6 226.4L507.6 228.1L507.5 232.6Z M492.1 223.2L490.2 222.5L488.9 222.6L486.7 222.7L485.0 221.2L484.8 219.6L485.6 218.4L487.7 215.2L488.1 213.3L490.2 213.0L491.4 212.4L493.9 210.4L497.0 208.4L498.6 208.0L501.0 208.5L500.8 209.9L501.2 211.1L502.8 213.0L502.8 214.3L506.0 214.9L506.0 216.8L504.0 217.9L503.5 219.1L502.5 219.5L500.1 219.4L498.8 219.2L496.7 219.4L491.8 219.5L491.8 221.1L492.1 223.2Z M757.4 188.8L757.4 190.8L756.4 190.3L756.6 192.6L755.8 191.1L755.6 189.7L755.1 188.4L753.9 186.8L751.4 186.7L751.6 187.8L750.8 189.3L749.6 188.8L748.4 189.0L747.3 188.7L746.9 186.4L745.9 184.4L746.4 182.7L744.7 181.9L745.3 180.9L747.0 179.9L745.0 178.4L746.0 176.5L748.2 177.7L749.5 177.9L749.8 179.8L752.4 180.2L755.0 180.1L756.6 180.6L755.3 183.0L754.1 183.1L753.2 184.7L754.7 186.2L755.2 184.4L757.4 188.8Z M562.9 127.1L563.7 128.3L564.8 128.1L566.9 128.5L571.0 128.6L572.4 127.9L575.7 127.3L577.7 128.3L579.3 128.6L577.9 129.7L576.9 131.7L577.8 133.3L575.4 132.9L572.5 133.8L572.5 135.2L570.0 135.5L568.0 134.5L565.8 135.3L563.8 135.2L563.6 133.3L562.2 132.4L562.8 130.8L563.9 130.0L562.5 128.8L562.3 127.8Z M284.6 184.0L283.2 182.5L282.2 181.7L282.8 180.0L284.6 182.4L284.6 184.0Z M283.8 176.2L280.8 176.6L280.6 175.6L281.9 175.4L283.8 175.4Z M286.1 176.1L285.6 178.1L285.2 176.3L283.9 175.2L286.1 176.1Z M552.8 125.4L553.8 125.4L553.1 126.6L554.4 127.7L554.0 129.0L552.9 129.4L551.6 131.5L549.1 130.5L548.0 129.3L547.0 128.7L545.7 127.7L543.8 125.5L544.3 124.4L545.3 125.0L547.2 124.4L549.6 124.8L551.5 124.8L552.8 125.4Z M565.2 100.2L567.9 100.3L570.9 99.2L571.6 97.6L573.9 96.8L573.6 95.5L575.3 95.0L578.3 94.0L581.2 94.7L583.0 95.0L585.8 95.7L586.0 97.0L587.2 99.6L588.3 100.1L590.0 101.1L589.7 102.4L587.5 102.3L587.6 103.5L588.3 105.3L585.9 105.4L584.9 107.4L583.8 107.2L581.3 107.3L579.5 107.1L578.4 106.7L576.3 106.7L573.2 106.0L570.4 105.8L568.2 105.9L566.7 106.6L565.4 106.7L565.3 105.5L564.4 104.2L566.1 103.6L566.1 102.5L565.4 101.5L565.2 100.2Z M252.4 200.5L254.2 198.6L255.3 199.0L254.8 201.0L254.7 202.4L254.6 204.1L253.5 204.9L253.0 205.9L252.4 202.7L252.4 200.5Z M325.4 311.2L322.3 311.1L321.2 313.3L319.5 311.3L315.9 310.6L313.6 313.2L311.6 313.5L310.5 309.7L309.0 306.6L309.9 303.9L308.4 302.7L308.1 300.7L306.7 298.8L308.4 295.8L307.3 293.5L307.4 291.5L308.5 290.1L308.5 287.8L308.7 285.8L306.9 280.4L308.9 280.7L310.4 280.6L313.4 278.6L314.9 277.6L318.5 277.1L318.2 279.2L318.6 280.3L318.3 282.1L321.3 284.6L324.5 285.1L325.5 286.1L327.4 286.7L328.6 287.5L330.3 287.4L331.9 288.3L332.1 289.9L332.6 291.9L332.9 295.2L338.2 295.3L337.8 296.9L338.1 298.0L339.6 298.8L340.3 300.5L339.8 302.7L339.0 303.9L339.3 305.5L335.8 303.8L333.2 303.7L328.4 304.5L327.0 307.0L327.0 308.5L325.9 311.8Z M817.2 237.4L818.3 236.4L820.7 234.9L820.6 236.2L820.4 238.0L819.1 237.9L818.5 238.9L817.2 237.4Z M754.7 172.9L755.8 173.7L755.6 175.4L753.4 175.5L751.0 175.3L749.3 175.8L746.8 174.7L748.5 172.1L750.0 171.4L752.0 172.0L753.5 172.1L754.7 172.9Z M571.2 301.5L572.7 303.6L575.8 306.6L577.0 306.9L577.0 307.9L577.8 309.7L580.0 310.1L581.8 311.4L577.8 313.4L575.3 315.5L574.4 317.3L573.6 318.4L572.1 318.6L571.6 319.9L569.5 321.4L567.3 321.3L565.9 320.5L564.8 320.2L563.4 320.8L562.7 322.2L561.4 323.0L560.0 324.2L558.0 324.5L557.4 323.5L557.7 321.9L556.0 319.2L555.3 310.7L558.0 310.6L558.1 300.7L560.2 300.6L564.4 299.6L565.5 300.8L567.3 299.7L569.7 299.1L571.2 301.5Z M542.4 229.4L544.7 229.2L545.7 228.5L549.9 228.1L551.1 227.0L552.5 226.0L552.3 225.0L555.7 225.0L558.3 223.7L560.3 220.6L561.8 219.5L563.5 219.0L563.8 220.2L565.4 222.0L565.4 223.1L565.0 224.3L566.1 225.9L568.2 227.1L569.8 228.3L571.7 230.6L572.8 231.8L573.5 233.5L575.6 234.6L575.1 235.8L573.3 235.7L571.3 235.4L570.2 235.6L568.9 236.4L567.8 235.8L564.7 237.2L563.4 236.9L562.2 238.8L560.2 238.3L558.1 238.0L556.4 237.0L554.1 236.0L552.6 236.9L551.5 238.3L551.3 240.3L549.5 240.1L547.6 239.6L545.9 241.1L544.5 243.7L544.1 241.6L542.8 240.7L541.8 239.3L541.5 238.3L540.2 236.9L540.2 234.9L540.4 232.7L542.4 229.4Z M323.2 120.7L325.2 121.1L327.7 121.0L326.4 122.1L325.3 122.3L321.8 121.1L322.2 119.3L323.2 120.7Z M328.3 113.6L327.0 113.6L323.4 112.8L320.8 111.5L325.4 111.9L328.2 113.1Z M156.9 115.2L155.5 115.6L151.0 114.4L150.1 113.4L147.6 112.4L144.3 111.1L143.2 109.6L146.4 109.6L148.1 110.0L150.7 110.3L153.0 112.6L155.8 113.7L156.9 115.2Z M344.1 109.2L342.2 111.6L344.0 110.7L345.9 111.3L344.9 112.3L347.4 113.0L348.7 112.3L351.5 113.2L350.6 115.2L352.5 114.8L352.9 116.2L353.8 118.0L352.6 120.4L351.3 120.5L349.5 120.0L350.1 117.7L346.1 119.8L344.5 119.7L346.4 118.4L343.7 117.7L340.8 117.9L335.4 117.8L336.7 116.0L335.5 115.2L337.8 113.5L340.7 109.1L342.4 107.5L344.8 106.6L346.1 106.7L344.1 109.2Z M131.4 99.9L134.0 99.7L133.2 102.8L135.6 105.1L134.5 105.0L132.8 103.8L131.8 102.5L130.4 101.6L129.9 100.4L131.4 99.9Z M279.8 77.3L278.7 78.8L277.5 78.6L276.9 77.5L278.0 76.7L279.1 76.8Z M272.5 75.8L269.3 77.3L267.3 77.3L268.7 75.2L272.6 75.3Z M263.4 67.6L264.0 68.8L265.4 68.4L267.0 69.1L270.0 70.1L273.2 71.0L273.5 72.3L275.5 72.1L277.5 73.0L275.0 73.9L270.7 73.2L269.1 71.9L266.4 73.4L262.4 74.9L261.5 73.2L257.7 73.5L260.1 72.1L260.5 69.9L261.4 67.4L263.4 67.6Z M289.3 63.5L286.1 63.6L285.5 62.3L286.6 60.7L289.2 60.3L291.3 61.1L291.4 62.3L289.3 63.5Z M234.3 58.0L232.6 59.0L228.8 58.2L226.6 58.5L222.8 57.2L225.2 56.4L227.2 55.2L230.1 55.9L231.8 56.4L234.3 58.0Z M248.5 57.0L248.5 59.8L252.2 57.6L255.5 59.4L254.7 61.5L257.4 63.3L260.3 61.3L262.3 58.9L262.4 55.9L266.4 56.1L270.5 56.5L274.2 57.9L274.4 59.3L272.3 60.7L274.3 62.2L273.9 63.6L268.5 65.5L264.6 66.0L261.8 65.1L260.9 66.5L258.2 68.9L257.4 70.1L254.2 71.9L250.2 72.1L248.0 73.3L247.9 75.1L244.6 75.5L241.2 77.7L238.2 80.8L237.1 83.0L237.0 86.3L241.1 86.7L242.3 89.3L243.6 91.4L247.5 90.9L252.7 92.1L255.4 93.1L257.4 94.4L260.9 95.2L263.9 96.4L268.4 96.5L271.5 96.8L271.0 99.2L271.9 102.0L273.9 105.1L278.0 107.8L280.2 106.9L281.7 104.0L280.2 99.6L278.3 98.1L282.7 96.8L285.8 94.9L287.4 93.0L287.2 91.1L285.3 88.7L281.9 86.7L285.2 83.7L284.0 81.2L283.0 76.9L285.0 76.2L289.7 77.0L292.6 77.3L294.9 76.5L297.5 77.5L300.9 79.1L301.7 80.2L306.7 80.4L306.6 82.7L307.5 86.2L310.1 86.7L312.1 88.3L316.1 86.8L318.8 83.7L320.6 82.4L322.8 84.9L326.4 88.4L329.5 91.8L328.3 93.5L332.0 95.1L334.5 96.7L339.0 97.4L340.7 98.3L341.8 100.6L344.0 101.0L345.1 102.0L345.3 105.1L343.3 106.2L341.3 107.2L336.7 108.2L333.2 110.4L328.5 110.9L322.6 110.3L318.4 110.3L315.6 110.5L313.2 112.5L309.7 113.7L305.7 117.4L302.5 119.9L304.8 119.5L309.3 115.8L315.1 113.5L319.3 113.2L321.7 114.6L319.1 116.5L320.0 119.5L320.9 121.6L324.5 122.9L329.1 122.5L331.9 119.4L332.1 121.4L333.9 122.4L330.4 124.3L324.3 125.9L321.5 127.0L318.4 129.0L316.3 128.8L316.2 126.5L321.0 124.2L316.6 124.3L313.5 124.6L311.7 123.0L311.7 119.3L310.5 118.5L308.6 118.9L305.6 120.3L304.7 122.5L303.7 123.7L302.5 124.2L301.4 125.0L296.3 125.0L292.0 125.0L290.8 125.5L287.8 127.5L286.6 128.8L284.1 128.8L281.3 128.8L280.1 129.3L280.8 130.7L277.1 132.3L274.2 132.8L271.0 134.2L269.4 133.8L269.7 132.1L271.0 130.6L271.8 129.0L271.3 126.6L270.7 124.0L267.8 122.7L266.4 121.5L265.0 121.0L264.2 119.7L262.1 118.8L259.8 117.9L257.1 116.8L254.5 115.8L252.0 116.6L247.7 115.9L245.4 116.3L242.8 115.4L239.9 115.0L238.0 114.8L236.6 112.8L235.7 113.9L229.9 113.9L220.4 113.9L211.0 113.9L202.6 113.9L194.3 113.9L186.1 113.9L177.6 113.9L174.9 113.9L166.7 113.9L158.8 113.9L153.0 111.2L151.0 110.0L146.0 108.8L144.5 106.3L144.9 104.6L141.3 103.5L140.8 101.2L137.5 99.2L137.4 97.8L138.9 96.4L138.9 94.7L134.1 92.9L131.3 89.7L129.6 87.7L127.0 86.5L125.2 85.4L123.7 83.9L120.9 84.8L118.2 86.4L115.7 84.5L113.8 83.3L111.1 82.6L108.3 82.5L108.4 66.7L108.4 56.4L113.6 57.0L117.9 58.4L120.8 58.6L123.3 57.5L126.6 56.6L130.8 56.9L134.9 55.7L139.5 55.0L141.4 56.2L143.4 55.5L144.1 54.2L146.0 54.5L150.7 57.0L154.4 55.1L154.8 57.2L158.2 56.8L159.2 56.0L162.6 56.1L166.8 57.3L173.3 58.3L177.1 58.8L179.9 58.6L183.6 60.0L179.7 61.4L184.7 62.0L192.2 61.6L194.6 61.2L197.6 62.8L200.6 61.4L197.7 60.2L199.5 59.3L202.9 59.2L205.1 58.9L207.4 59.6L210.2 61.1L213.3 60.8L218.2 62.1L222.5 61.7L226.5 61.7L226.2 60.0L228.7 59.5L233.0 60.4L233.0 63.1L234.8 60.9L237.0 60.9L238.2 58.1L235.3 56.4L232.0 55.3L232.2 52.2L235.5 50.2L239.2 50.7L242.0 51.9L245.8 55.0L243.3 56.4L248.5 57.0Z M182.9 46.9L181.5 48.2L187.7 47.3L191.5 48.7L194.7 47.3L197.2 48.2L199.5 51.0L200.9 49.8L198.9 47.0L201.3 46.6L204.1 47.0L207.2 48.1L209.0 50.8L209.8 52.8L214.5 54.2L219.5 55.5L219.2 56.7L214.6 56.9L216.4 58.0L215.5 59.0L210.4 58.6L205.7 57.8L202.4 58.0L197.2 58.9L190.2 59.4L185.2 59.6L183.7 58.3L179.9 57.6L177.5 57.9L174.1 55.7L175.9 55.4L180.2 54.9L184.1 55.0L187.7 54.5L182.4 53.9L176.4 54.1L172.5 54.1L171.0 53.0L177.5 51.9L173.2 52.0L168.3 51.2L170.7 49.1L172.6 48.0L180.0 46.3L182.9 46.9Z M209.7 46.1L207.3 47.9L202.9 45.9L203.9 45.6L207.6 45.4L209.7 46.1Z M287.9 46.9L285.2 47.6L282.2 47.6L279.2 47.9L275.3 46.3L275.5 45.3L276.8 45.1L283.2 45.4L287.9 46.9Z M259.5 46.8L261.7 48.5L264.3 46.3L271.3 45.1L276.1 48.0L275.7 49.8L281.2 49.0L283.8 47.9L290.0 49.3L293.8 50.6L294.2 51.9L299.3 51.2L302.2 53.0L308.9 54.1L311.3 55.2L314.0 57.8L308.9 59.1L315.4 60.9L319.8 61.5L323.8 64.1L328.2 64.3L327.3 66.2L322.4 69.4L319.0 68.3L314.7 65.6L311.1 65.9L310.7 67.5L313.6 69.1L317.4 70.4L318.6 71.2L320.4 73.9L319.4 75.9L315.9 75.2L308.9 72.9L312.9 75.3L315.8 77.0L316.2 78.0L308.7 76.9L302.7 75.2L299.3 73.9L300.3 73.1L296.2 71.7L292.1 70.3L284.1 71.6L281.8 70.6L283.6 68.6L288.8 68.5L294.6 68.2L293.6 67.2L294.6 65.8L298.2 63.1L297.4 61.9L296.4 60.9L292.1 59.6L286.5 58.6L288.3 57.9L285.3 56.2L282.9 56.0L280.7 55.1L279.2 55.9L274.2 56.3L264.0 55.6L258.2 54.8L253.7 54.4L251.4 53.4L254.3 52.2L250.3 52.2L249.4 49.3L251.6 46.9L254.4 45.7L261.6 45.0L259.5 46.8Z M221.2 44.9L224.5 45.5L229.5 45.1L227.6 47.2L231.8 48.4L231.3 50.9L226.8 52.0L224.1 51.8L222.2 50.7L215.3 48.6L221.0 48.0L217.9 46.2L221.2 44.9Z M241.1 47.9L238.1 49.9L235.0 49.8L233.2 47.4L233.3 46.0L234.7 44.8L237.5 44.1L243.3 44.2L248.6 44.8L244.4 47.3L241.1 47.9Z M165.4 51.7L158.1 53.1L156.6 51.8L150.2 50.4L151.4 49.2L153.3 47.2L155.7 45.3L153.0 43.6L162.4 43.2L166.4 43.8L173.5 43.9L176.2 44.7L179.1 45.9L175.6 46.6L168.8 48.6L165.4 50.5L165.4 51.7Z M240.0 41.7L238.5 42.8L234.4 42.6L231.1 41.9L232.5 40.6L236.5 39.9L239.0 40.8L240.0 41.7Z M226.4 36.9L228.5 38.2L228.6 39.6L227.3 41.7L222.8 42.0L219.8 41.5L219.8 39.9L215.3 40.1L215.1 38.0L218.1 38.0L222.3 37.1L226.2 37.3Z M199.4 38.3L200.5 39.3L203.0 38.9L205.9 39.0L206.4 40.3L204.7 41.7L195.3 42.1L188.3 43.3L184.0 43.3L189.5 41.2L176.9 41.5L173.0 41.0L176.8 38.3L179.4 37.6L187.2 38.5L192.2 40.1L197.0 40.4L193.1 37.7L195.6 36.7L198.5 37.0L199.4 38.3Z M237.0 35.8L240.1 36.7L245.5 36.7L247.9 37.6L247.3 38.7L250.5 39.3L252.3 40.0L256.0 40.1L260.1 40.3L264.5 39.7L270.1 39.5L274.6 39.7L277.6 40.7L278.2 41.9L276.5 42.6L272.4 43.2L268.8 42.9L260.8 43.3L255.1 43.4L250.7 43.0L243.3 42.1L242.3 40.6L242.0 39.2L239.2 38.0L233.4 37.7L230.2 36.8L231.3 35.7L237.0 35.8Z M177.2 34.3L176.8 36.5L174.7 37.4L172.1 37.6L166.9 38.7L162.5 39.2L158.7 38.6L163.5 36.5L169.2 34.7L173.4 34.7L177.2 34.3Z M239.3 34.7L238.1 34.7L232.9 34.6L237.7 33.8L239.7 34.3Z M193.9 34.2L188.7 35.0L184.6 34.1L186.9 33.2L190.9 32.9L194.8 33.3Z M195.4 31.7L192.0 32.2L187.4 32.2L190.3 31.0L191.8 31.1L195.4 31.7Z M233.8 33.2L229.7 33.7L227.4 33.1L226.2 32.1L226.0 30.9L229.6 31.0L231.2 31.2L234.6 32.2L233.8 33.2Z M222.1 32.4L223.1 33.6L218.6 33.3L214.0 32.4L207.8 32.3L210.5 31.5L207.2 30.8L207.0 29.7L212.4 30.1L219.9 31.1L222.1 32.4Z M258.3 28.7L261.6 29.6L257.8 30.4L252.7 32.5L247.8 32.7L242.0 32.4L239.0 31.2L239.1 30.2L241.3 29.5L236.2 29.5L233.1 28.6L231.4 27.3L233.3 26.1L235.2 25.3L238.1 25.1L236.8 24.4L243.3 24.3L246.9 25.8L251.5 26.4L256.1 26.9L258.3 28.7Z M309.7 19.1L317.1 19.4L323.1 19.7L328.2 20.5L321.3 22.4L314.6 23.0L312.1 23.6L318.1 23.6L311.6 25.3L307.0 26.1L302.3 28.3L296.5 28.8L294.8 29.4L286.4 29.7L290.2 30.0L288.3 30.5L290.6 31.9L287.9 32.8L283.6 33.6L282.3 34.7L278.4 35.5L283.6 36.0L276.2 38.4L269.0 37.6L260.8 38.1L256.7 37.7L251.4 37.6L251.1 36.2L256.2 35.6L254.8 33.6L256.5 33.4L264.0 34.6L260.2 32.8L255.7 32.3L257.9 31.2L262.8 30.6L263.6 29.6L259.7 28.5L258.5 27.1L266.1 27.2L268.3 27.5L272.6 26.5L266.4 26.2L256.7 26.3L251.8 25.4L249.4 24.3L246.2 23.5L245.6 22.5L249.7 22.0L253.0 21.9L258.4 21.4L262.5 20.4L265.9 20.6L268.9 21.3L271.1 19.8L274.7 19.4L279.7 19.1L288.2 19.0L289.7 19.3L297.7 18.8L303.7 19.0L309.7 19.1Z M526.7 118.0L526.3 119.2L527.6 119.7L529.0 119.7L528.8 120.9L527.6 121.3L525.5 121.0L524.9 122.1L523.6 122.2L521.5 122.7L520.2 122.8L519.0 122.2L518.1 121.0L516.7 121.5L516.8 120.2L518.8 118.6L520.0 118.2L523.1 117.7L526.7 118.0Z M309.3 396.2L309.4 402.4L312.3 402.4L314.0 402.5L313.1 403.6L310.7 404.5L309.3 404.4L307.7 404.2L305.7 403.3L302.8 402.9L299.3 401.4L296.4 399.9L292.6 396.8L294.9 397.4L298.8 399.2L302.5 400.2L303.9 398.9L304.8 397.0L307.4 395.9L309.3 396.2Z M310.5 309.7L311.6 313.5L313.6 313.2L313.0 316.7L310.0 318.1L310.0 322.7L310.3 324.7L308.3 326.4L306.5 329.1L305.5 331.6L305.8 334.3L304.1 337.1L305.3 341.9L306.1 345.0L304.5 347.7L304.5 350.0L302.4 351.8L302.4 354.4L303.3 357.1L301.6 358.1L300.9 360.6L300.2 363.4L300.7 366.8L299.6 367.4L300.2 370.6L301.5 371.6L300.6 372.8L301.9 373.4L302.2 374.4L300.9 374.9L301.2 376.6L300.2 380.2L298.8 382.6L299.1 384.0L298.2 385.8L296.1 387.0L296.3 389.9L297.3 390.9L299.1 390.8L299.1 392.8L300.2 394.5L306.9 394.8L309.5 395.3L307.1 395.3L305.7 395.9L303.2 396.9L302.8 399.5L301.6 399.6L298.5 398.7L295.3 396.8L291.8 395.2L290.9 393.4L291.7 391.8L290.3 389.9L290.0 385.2L291.2 382.5L294.1 380.4L289.9 379.6L292.5 377.1L293.5 372.5L296.6 373.5L298.0 367.7L296.1 367.0L295.3 370.5L293.5 370.1L294.4 366.1L295.3 361.0L296.6 359.1L295.8 356.3L295.6 353.2L296.8 353.1L298.5 348.6L300.4 344.2L301.6 340.1L300.9 335.9L301.7 333.6L301.4 330.2L303.0 326.8L303.5 321.4L304.4 315.6L305.3 309.4L305.1 304.9L304.5 301.0L305.9 300.3L306.7 298.8L308.1 300.7L308.4 302.7L309.9 303.9L309.0 306.6L310.5 309.7Z M806.5 198.1L804.1 199.5L801.8 198.6L801.7 196.2L803.1 194.9L806.1 194.2L807.7 194.2L808.4 195.3L807.1 196.5L806.5 198.1Z M854.6 111.8L859.4 112.7L862.7 114.6L863.9 117.2L868.1 117.3L870.5 116.2L875.1 115.3L873.6 117.8L872.5 118.9L871.6 121.9L869.7 124.6L866.3 124.1L864.0 125.1L864.7 127.5L864.3 130.8L862.9 130.8L862.9 132.2L861.1 130.6L860.0 132.2L855.7 133.3L856.1 134.8L853.7 134.7L852.4 133.8L850.5 135.8L847.4 137.3L845.2 139.1L841.3 139.9L839.3 141.2L836.3 142.0L837.7 140.7L837.2 139.6L839.4 137.7L837.9 136.3L835.5 137.2L832.3 139.2L830.6 141.0L827.9 141.1L826.5 142.4L827.9 144.3L830.2 144.7L830.3 146.0L832.5 146.8L835.6 144.8L838.1 145.9L839.9 146.0L840.3 147.4L836.4 148.2L835.1 149.7L832.4 151.1L831.0 153.0L834.0 154.6L835.1 157.3L836.7 159.8L838.6 162.0L838.6 164.0L836.8 164.8L837.5 166.3L839.1 167.1L838.7 169.4L838.0 171.6L836.5 171.8L834.4 174.9L832.2 178.5L829.6 181.8L825.8 184.4L821.9 186.7L818.8 187.0L817.1 188.3L816.1 187.4L814.6 188.7L810.7 190.1L807.7 190.6L806.8 193.5L805.2 193.7L804.5 191.6L805.2 190.6L801.5 189.7L800.1 190.1L797.3 189.4L796.0 188.3L796.5 186.7L793.9 186.2L792.6 185.1L790.2 186.6L787.5 186.9L785.3 186.9L783.8 187.6L782.4 188.0L782.8 191.2L781.3 191.1L781.0 189.3L778.9 190.1L777.7 189.6L775.7 188.6L776.5 186.3L774.7 185.7L774.1 183.2L771.1 183.6L771.5 180.3L774.1 178.0L774.2 175.7L774.1 173.6L772.9 172.9L772.0 171.3L770.4 171.5L767.4 171.1L768.3 169.9L767.0 168.2L765.0 169.4L762.7 168.7L759.5 170.4L757.0 172.5L754.7 172.9L753.5 172.1L752.0 172.0L750.0 171.4L748.5 172.1L746.7 174.2L746.5 172.0L744.8 172.6L741.5 172.3L738.4 171.7L736.1 170.4L734.0 169.9L733.1 168.6L731.5 168.2L728.7 166.3L726.5 165.5L725.3 166.2L721.4 164.2L718.7 162.5L717.9 159.4L719.9 159.8L720.0 158.3L718.9 156.9L719.2 154.7L716.2 151.4L711.6 150.3L710.8 148.1L708.8 146.9L707.9 144.5L708.0 143.4L706.3 142.8L704.7 140.5L705.1 139.2L707.7 137.9L709.6 137.3L712.6 137.7L713.6 135.9L717.2 135.6L718.2 134.5L722.6 133.0L722.7 130.8L724.6 130.1L722.1 125.2L727.6 124.1L729.1 123.5L731.1 118.5L736.6 119.4L738.1 118.2L738.2 115.4L740.6 115.1L742.7 113.3L743.8 113.1L744.5 115.0L746.8 116.5L750.8 117.5L752.7 119.8L751.6 123.0L752.6 124.2L755.9 124.7L759.7 125.1L763.0 126.8L764.7 127.1L766.0 129.7L767.6 131.3L770.7 131.3L776.4 131.9L780.1 131.5L782.9 131.9L787.0 133.6L790.3 133.6L791.6 134.5L794.8 133.0L799.3 132.0L803.5 131.9L806.7 130.9L808.7 129.4L810.6 128.5L809.3 126.5L810.8 124.7L812.3 125.0L815.2 125.5L817.9 124.1L822.2 123.0L824.2 121.1L826.2 120.4L830.2 120.0L832.4 120.3L832.7 119.3L830.2 117.4L828.0 116.5L825.8 117.5L823.1 117.1L821.5 117.4L820.8 116.3L822.8 113.5L824.1 111.4L827.4 112.5L831.4 110.7L831.3 109.5L833.8 106.5L835.4 105.7L835.3 104.1L833.8 103.5L836.1 102.1L839.6 101.6L843.3 101.5L847.4 102.3L849.9 103.4L851.6 106.2L852.6 107.4L853.6 109.1L854.6 111.8Z M492.1 236.1L490.8 236.2L488.9 235.6L487.1 235.6L483.8 236.1L481.9 236.9L479.1 237.9L478.8 235.6L479.0 234.1L477.8 233.0L476.1 232.0L476.7 230.8L476.4 229.5L477.2 227.4L478.2 226.2L477.6 224.0L476.9 222.8L477.7 221.6L478.8 221.8L481.0 221.8L482.0 221.1L483.2 222.0L485.0 221.2L486.2 221.8L488.0 223.3L490.2 222.5L492.1 223.2L492.9 227.2L491.7 229.5L491.0 232.6L492.2 235.0L492.1 236.1Z M536.3 243.7L534.3 243.9L532.6 243.5L531.3 243.7L526.8 243.7L527.2 241.5L526.1 239.6L524.9 239.2L524.3 237.9L523.6 236.7L524.3 234.8L525.6 232.1L528.1 230.4L529.2 230.4L530.7 231.5L532.6 230.6L532.9 229.5L533.5 228.3L533.9 226.9L535.4 225.8L536.0 223.8L537.0 221.8L537.7 220.0L540.0 217.9L540.2 216.9L539.4 215.3L540.3 214.3L541.4 216.1L541.6 217.9L541.5 219.7L543.0 222.3L541.4 222.2L539.4 222.2L538.8 223.5L540.4 225.1L541.6 225.6L542.0 226.7L542.9 228.6L541.0 232.2L540.2 234.9L540.4 236.0L541.5 238.3L541.8 239.3L542.8 240.7L544.1 241.6L544.2 242.9L544.3 245.2L542.1 244.5L539.8 243.8L536.3 243.7Z M585.6 240.3L585.5 243.5L586.6 243.9L585.7 244.9L584.6 245.6L583.6 247.0L583.0 248.3L582.8 250.6L582.2 251.6L582.2 253.7L581.3 256.2L580.6 257.9L581.3 259.1L581.5 262.5L582.0 265.1L581.7 266.5L582.3 268.1L583.9 269.7L585.4 273.2L584.3 272.9L580.6 273.4L579.0 275.5L579.6 276.7L579.2 280.0L578.8 282.8L581.5 284.3L582.5 286.8L580.4 286.8L579.2 285.3L578.2 284.1L576.1 283.7L575.5 282.2L573.8 283.1L571.5 282.7L570.6 281.5L568.8 281.2L567.5 281.3L566.4 280.4L565.2 280.2L563.4 280.6L562.2 280.5L561.7 277.5L560.8 276.5L560.6 274.7L561.0 273.1L560.4 272.0L560.4 270.3L557.0 270.3L557.2 269.3L555.8 269.3L553.9 269.9L553.2 271.5L551.3 271.8L548.5 272.4L547.5 271.0L546.0 268.4L545.4 266.3L537.2 266.3L536.2 266.6L534.2 266.9L534.5 265.8L534.6 264.6L536.1 263.3L537.8 262.5L539.3 262.5L540.5 263.8L542.1 262.1L543.8 260.7L544.4 257.5L545.6 254.8L546.8 253.4L548.7 252.1L549.1 250.2L549.5 249.2L549.4 247.6L549.7 245.2L550.3 243.4L551.1 241.9L551.3 240.3L551.5 238.3L552.6 236.9L554.1 236.0L556.4 237.0L558.1 238.0L560.2 238.3L562.2 238.8L563.1 237.1L564.7 237.2L567.8 235.8L568.9 236.4L570.2 235.6L571.3 235.4L573.3 235.7L575.1 235.8L577.7 237.8L579.0 238.1L581.0 237.8L582.5 237.2L583.2 238.4L585.6 240.3Z M536.1 263.3L535.1 262.3L533.1 264.0L530.8 261.1L532.9 259.5L531.9 257.7L534.7 256.6L534.9 255.4L536.4 256.7L538.9 256.9L539.7 255.6L540.1 253.7L539.8 251.5L538.5 249.9L539.7 246.7L536.9 246.3L536.1 244.9L536.3 243.7L539.8 243.8L542.1 244.5L544.3 245.2L544.5 243.7L545.9 241.1L547.6 239.6L549.5 240.1L551.3 240.3L551.1 241.9L550.3 243.4L549.7 245.2L549.4 247.6L549.5 249.2L549.1 250.2L549.0 251.2L546.8 253.4L545.6 254.8L544.4 257.5L544.5 259.8L542.1 262.1L540.5 263.8L539.5 263.3L537.8 262.5L536.8 263.6Z M269.5 227.2L268.0 226.5L267.8 225.5L266.9 224.2L265.8 223.6L264.7 222.5L263.6 223.5L262.1 222.4L261.7 221.0L261.3 219.7L262.3 218.8L264.2 219.6L265.7 219.4L267.0 220.2L268.3 221.1L269.4 222.2L270.7 223.4L269.6 223.7L269.6 224.8L269.9 226.0L269.5 227.2Z M271.5 185.6L273.9 185.8L276.1 185.8L278.7 186.8L279.8 187.8L282.4 187.5L283.4 188.1L285.7 189.8L287.4 191.1L290.0 191.6L291.9 192.5L293.9 193.7L291.8 194.7L289.9 194.8L288.0 194.6L284.0 194.8L285.9 193.3L284.7 192.6L283.0 192.4L282.0 191.6L281.3 190.0L279.8 190.1L277.2 189.4L272.7 188.4L272.8 187.1L270.1 187.0L268.1 188.4L266.9 188.5L265.1 189.4L264.0 189.2L265.4 188.3L266.0 187.3L267.3 186.7L268.7 186.2L270.8 185.9Z M590.9 152.4L593.5 151.7L596.0 150.9L594.2 152.1L593.1 152.7L591.4 152.5Z M594.4 152.6L591.6 154.0L590.3 153.6L589.6 152.5L590.9 152.4L592.2 152.3L593.5 152.7Z M547.1 115.0L545.8 114.5L544.5 114.6L542.4 113.8L541.4 114.0L539.8 115.1L537.8 114.2L536.2 113.0L534.8 112.4L534.5 111.2L536.0 109.8L537.1 109.1L539.0 108.5L540.5 108.3L541.7 108.0L543.0 108.9L545.1 109.2L546.4 110.5L548.8 110.1L551.1 111.1L552.4 112.5L551.1 113.0L549.8 113.9L548.7 114.4L547.5 114.4Z M527.6 97.3L527.6 98.3L530.4 99.0L530.4 100.0L533.2 99.5L534.8 98.7L537.9 99.8L539.2 100.7L539.9 102.1L540.1 103.8L540.8 105.3L540.6 106.3L541.7 108.0L540.5 108.3L539.0 108.5L537.1 109.1L536.0 109.8L534.0 110.4L534.8 112.4L536.2 113.0L537.8 114.2L536.8 115.5L535.8 115.9L536.2 117.7L535.1 117.6L533.7 117.5L531.7 118.0L529.3 117.9L527.5 117.8L523.7 117.1L520.7 117.7L521.1 115.7L522.5 113.8L518.5 113.3L517.2 112.6L517.3 111.4L517.1 108.9L516.6 106.0L518.3 106.0L519.0 104.9L519.7 102.4L519.2 101.4L522.0 100.7L524.4 99.9L523.8 98.9L523.7 97.3L525.8 97.7L527.6 97.3Z M619.7 214.7L620.2 216.7L618.7 217.4L619.8 218.2L618.8 219.6L617.5 219.3L616.0 219.3L615.7 217.7L616.7 216.4L617.6 215.2L618.8 215.4Z M535.3 95.5L533.6 97.8L530.7 96.2L530.3 95.1L534.4 94.1L535.3 95.5Z M530.3 93.2L529.6 94.2L526.8 95.9L527.6 97.3L525.8 97.7L523.7 97.3L522.6 95.8L522.5 92.9L523.7 91.4L526.2 91.2L527.2 90.4L529.4 89.6L529.3 91.1L528.8 92.8L530.3 93.2Z M300.8 195.2L303.3 194.8L305.0 195.5L306.2 196.4L307.7 196.4L308.9 197.3L310.2 198.3L309.2 199.4L307.9 198.8L306.6 198.9L305.2 199.3L304.1 199.5L302.8 199.2L301.7 201.1L300.8 199.9L300.2 198.3L301.0 196.8L300.8 195.2Z M533.3 184.8L523.8 190.1L515.8 195.6L511.9 196.8L508.8 197.1L508.7 195.3L507.5 194.8L505.7 194.0L505.1 192.7L495.7 186.7L486.3 180.6L475.9 173.9L475.9 169.9L480.4 167.8L483.2 167.4L485.4 166.7L486.5 165.3L489.7 164.2L489.9 162.1L491.5 161.9L492.7 160.8L496.4 160.4L496.9 159.3L495.2 155.8L495.0 154.1L494.0 152.3L496.6 150.8L499.6 150.3L501.4 149.2L504.1 148.3L508.8 147.8L513.4 147.6L514.8 148.0L517.4 146.9L520.4 146.9L521.5 147.5L523.4 147.4L522.8 148.8L523.3 151.4L522.6 153.7L520.9 155.3L521.1 157.4L523.4 159.0L525.2 160.8L526.3 165.8L527.2 168.3L527.4 169.6L526.9 171.8L527.1 173.1L526.7 174.6L527.0 176.4L525.9 177.5L527.5 179.5L527.6 180.7L528.6 182.3L529.9 181.8L532.1 183.1L533.3 184.8Z M276.9 259.5L278.4 257.4L277.8 256.2L276.8 257.5L275.1 256.2L275.2 252.9L276.2 252.5L276.7 250.8L277.7 249.0L277.5 247.9L279.0 247.3L281.0 246.2L283.7 247.8L284.9 248.9L287.3 249.3L289.4 249.8L290.6 250.4L291.0 252.5L290.2 254.3L287.1 257.2L283.8 258.3L282.1 260.8L281.6 262.6L280.0 263.8L278.8 262.4L277.7 262.1L276.5 262.3L276.5 261.3L276.9 259.5Z M597.0 168.1L596.2 169.2L595.6 171.3L594.9 172.7L593.3 172.3L592.0 171.1L590.1 167.1L590.9 170.3L592.6 173.1L594.7 177.4L595.8 178.9L596.7 180.5L599.1 183.5L598.7 185.8L601.9 188.3L591.4 188.9L580.6 188.9L569.4 188.9L569.4 178.7L569.4 168.8L568.6 166.5L569.3 164.8L568.9 163.6L569.9 162.3L573.6 162.3L576.3 163.0L579.0 163.8L580.3 164.2L582.5 163.4L583.6 162.6L586.0 162.3L588.0 162.7L588.8 164.1L591.6 163.8L593.8 164.0L595.2 163.3L597.0 168.1Z M617.6 215.2L615.6 212.6L614.3 211.7L611.2 209.7L609.3 209.6L607.0 209.7L605.3 208.4L604.4 210.5L601.2 209.9L600.9 208.8L602.1 204.7L602.4 202.9L605.3 201.6L606.7 200.0L608.3 203.2L609.1 205.8L610.6 207.1L614.4 209.7L615.9 211.3L617.4 212.9L618.3 213.9L619.7 214.7L617.6 215.2Z M474.9 133.7L475.0 131.7L473.9 130.5L477.8 128.5L481.2 129.0L485.0 129.0L487.9 129.4L490.2 129.3L494.7 129.4L495.8 130.5L500.9 131.7L501.9 131.1L505.1 132.4L508.3 132.0L508.4 133.6L505.8 135.5L502.3 136.1L500.3 138.5L499.2 140.8L500.3 142.4L498.7 143.6L498.1 145.4L496.0 146.0L494.0 148.1L490.5 148.2L487.9 148.1L486.1 149.1L485.1 150.1L483.7 149.9L482.7 149.0L481.9 147.4L479.3 147.0L479.1 146.0L480.1 145.0L479.5 143.4L480.3 141.6L479.2 139.9L480.4 139.7L480.5 138.4L481.0 135.8L482.3 135.1L481.5 133.7L479.9 133.6L477.7 133.9L477.0 132.6L475.9 133.0L474.9 133.7Z M567.5 89.5L567.9 87.8L566.8 88.2L565.1 87.2L564.8 85.6L568.3 84.8L571.8 84.4L574.9 84.9L577.7 84.8L576.2 86.9L577.0 89.5L575.8 90.3L573.5 90.3L571.1 89.3L569.9 89.0L567.5 89.5Z M579.4 58.2L579.0 60.1L583.3 61.9L580.7 64.0L583.9 67.2L582.1 69.6L584.6 71.7L583.4 73.5L587.5 75.4L586.5 76.8L583.9 78.4L578.0 81.9L572.9 82.2L568.0 83.2L563.5 83.8L561.9 82.2L559.2 81.3L559.8 78.6L558.5 76.1L559.8 74.5L562.3 72.7L568.7 69.7L570.6 69.1L570.3 68.0L566.4 66.6L565.5 65.6L565.4 61.3L561.1 59.4L557.3 58.0L559.0 57.3L562.1 58.8L565.7 58.6L568.7 59.3L571.4 58.1L572.7 56.0L577.0 55.1L580.6 56.2L579.4 58.2Z M995.5 298.2L996.0 300.4L994.3 300.8L992.7 300.5L992.5 299.2L993.5 298.3L994.8 298.6Z M998.2 296.7L996.5 297.3L996.1 296.2L997.5 295.6L1000.0 294.6L1000.0 296.0L998.2 296.7Z M0.2 295.8L0.0 294.6L0.2 295.8Z M330.0 394.0L333.3 392.4L335.7 393.1L337.4 391.9L339.6 393.2L338.8 394.2L335.0 395.0L333.8 394.0L331.4 395.3L330.0 394.0Z M354.0 243.0L352.9 244.1L351.6 244.3L350.6 243.4L348.5 243.6L349.2 242.4L349.5 241.1L350.0 239.9L348.9 238.3L348.7 236.4L350.1 234.0L351.1 234.3L353.1 235.0L356.0 237.3L356.5 238.5L354.9 241.0L354.0 243.0Z M526.6 132.9L525.6 135.1L524.4 134.5L523.7 132.6L524.3 131.6L526.1 130.5L526.6 132.9Z M510.0 110.1L511.9 111.4L513.3 111.2L515.8 112.4L517.2 112.6L518.5 113.3L522.5 113.8L521.1 115.7L520.7 117.7L518.7 117.9L516.8 120.2L516.7 121.5L518.1 121.0L519.0 122.2L519.7 124.1L518.7 124.9L519.5 127.1L521.0 127.4L520.7 128.6L518.1 130.2L512.7 129.4L508.6 130.3L508.3 132.0L505.1 132.4L501.9 131.1L500.9 131.7L495.8 130.5L494.7 129.4L496.2 127.7L496.7 122.2L493.8 119.3L491.8 117.9L487.5 116.8L487.2 114.8L490.8 114.2L495.5 114.9L494.6 111.7L497.3 112.9L503.7 110.8L504.6 108.5L507.0 107.9L507.4 108.9L508.7 108.9L510.0 110.1Z M530.8 261.1L528.0 258.2L526.1 256.0L524.4 253.1L525.1 251.3L525.8 249.3L526.4 247.2L531.3 247.1L531.3 243.7L532.6 243.5L534.3 243.9L536.0 243.6L536.1 244.9L536.9 246.3L539.0 246.1L538.5 249.9L539.8 251.5L540.1 253.7L539.7 255.6L538.9 256.9L536.4 256.7L534.9 255.4L534.7 256.6L532.8 257.0L532.9 259.5L530.8 261.1Z M484.3 98.5L482.8 100.4L480.7 99.8L479.0 99.8L479.5 98.3L479.0 96.9L481.3 96.7L484.3 98.5Z M491.7 87.1L488.7 90.1L491.5 89.7L494.6 89.8L493.8 92.0L491.3 94.5L494.2 94.7L496.9 98.3L498.8 98.7L500.5 101.9L501.3 103.0L504.7 103.5L504.3 105.3L502.9 106.1L504.0 107.5L501.5 109.0L497.8 109.0L493.1 109.7L491.8 109.2L490.0 110.5L487.4 110.2L485.4 111.2L484.0 110.7L488.0 107.7L490.5 107.1L486.2 106.7L485.4 105.6L488.3 104.7L486.7 103.2L487.3 101.4L491.4 101.7L491.8 100.0L490.0 98.3L486.5 97.8L486.9 95.8L484.5 96.4L484.3 93.7L482.9 92.3L483.9 89.4L486.1 87.1L488.3 87.4L491.7 87.1Z M615.4 134.6L615.8 133.4L615.1 131.5L613.5 130.5L612.0 130.2L611.0 129.3L613.7 129.5L617.8 129.9L621.5 131.3L623.7 131.4L626.3 131.9L627.2 133.1L628.9 133.7L629.5 135.6L627.7 135.8L625.6 135.0L621.1 135.9L618.4 134.5L615.4 134.6Z M502.9 233.5L498.6 235.2L497.0 236.1L494.5 236.9L492.1 236.1L492.2 235.0L491.0 232.6L491.7 229.5L492.9 227.2L492.1 223.2L491.8 221.1L491.8 219.5L496.7 219.4L497.9 219.6L500.1 219.4L501.0 221.7L501.0 223.7L501.3 225.9L502.0 226.9L501.4 229.4L501.6 230.8L502.3 232.6Z M476.6 228.6L475.2 229.7L473.9 229.1L474.1 228.0L472.9 226.3L471.6 226.6L470.4 225.1L469.9 223.1L469.1 222.1L466.9 222.1L465.5 222.7L464.7 224.0L463.2 225.3L462.0 223.6L460.9 222.5L459.5 221.6L459.2 220.4L458.0 219.3L459.2 218.0L460.8 217.6L461.8 217.2L461.9 216.0L461.9 215.0L463.3 215.1L465.3 215.7L467.6 215.6L468.6 216.5L469.8 216.2L471.8 217.1L473.4 216.1L474.6 215.8L475.6 217.2L476.7 218.4L476.1 220.0L477.7 221.6L476.9 222.8L477.6 224.0L478.2 226.2L477.2 226.5L477.0 228.6Z M453.2 213.5L453.6 212.2L456.6 212.2L458.1 211.5L459.2 212.1L461.0 211.7L460.3 213.1L459.1 213.1L457.9 212.5L456.9 213.1L455.7 213.5L453.2 213.5Z M458.0 219.3L456.5 218.2L455.3 218.0L454.7 216.8L453.7 215.6L455.1 215.1L456.1 215.2L461.9 215.0L461.9 216.0L461.8 217.2L460.8 217.6L459.2 218.0L458.0 219.3Z M526.4 247.2L526.8 243.7L531.3 243.7L531.3 247.1L527.3 247.0Z M565.8 150.8L567.4 151.8L569.5 151.6L571.6 151.8L573.0 151.9L568.7 153.0L565.3 152.0L565.8 150.8Z M573.9 134.5L573.0 136.3L570.7 136.5L569.2 136.3L565.9 137.0L567.8 138.5L566.4 139.0L564.8 139.0L563.4 137.6L563.5 139.8L564.9 141.1L563.8 141.7L565.4 143.0L566.7 143.8L566.8 145.4L564.2 144.7L565.0 146.1L563.3 146.4L564.3 148.8L562.5 148.9L560.2 147.7L559.2 145.4L558.7 143.6L557.6 142.3L556.2 140.7L557.3 138.6L558.3 137.3L560.2 136.3L561.3 135.7L562.8 135.7L563.8 135.2L565.8 135.3L568.0 134.5L570.0 135.5L572.5 135.2L572.5 133.8L573.9 134.5Z M370.1 20.5L379.4 18.8L389.2 18.9L392.7 17.9L402.5 17.7L424.7 18.0L442.1 20.2L437.0 21.3L426.3 21.4L411.4 21.7L412.8 22.2L422.6 21.9L431.0 22.8L436.4 22.0L438.7 23.0L435.6 24.6L442.7 23.5L456.2 22.5L464.5 23.0L466.1 24.2L454.8 26.2L453.2 26.8L444.3 27.3L450.7 27.4L447.5 29.4L445.3 31.2L445.4 34.3L448.7 36.2L444.3 36.3L439.8 37.1L444.9 38.6L445.6 41.0L442.6 41.2L446.2 43.6L440.0 43.8L443.2 45.0L438.4 46.4L434.5 46.4L438.0 48.3L438.1 49.5L432.6 48.3L431.1 49.1L434.9 49.8L438.5 51.5L439.6 53.7L434.6 54.2L432.5 53.2L429.0 51.6L430.0 53.5L426.8 54.9L434.1 55.0L437.9 55.2L430.5 57.6L422.9 59.8L414.8 60.8L411.7 60.8L408.9 61.8L405.0 64.8L399.0 66.7L397.1 66.8L393.4 67.5L389.4 68.2L387.0 69.9L387.0 71.8L385.6 73.7L381.1 75.9L382.2 78.1L380.9 80.3L379.5 83.1L375.6 83.2L371.5 81.0L365.9 80.9L363.2 79.4L361.4 76.7L356.6 73.3L355.2 71.4L354.8 69.0L350.9 66.4L351.9 64.3L350.1 63.4L352.8 60.1L357.0 59.1L358.1 57.9L358.7 55.8L355.5 56.7L354.0 57.1L351.5 57.5L348.1 56.6L347.9 54.8L349.0 53.3L351.6 53.2L357.2 54.0L352.5 52.2L350.0 51.3L347.2 51.6L344.9 51.0L348.0 48.4L346.3 47.3L344.1 45.4L340.8 42.5L337.2 41.4L337.3 40.2L329.8 38.6L323.9 38.4L316.5 38.5L309.7 38.7L306.5 37.8L301.7 36.1L309.0 35.2L314.5 35.1L302.7 34.3L296.4 33.2L296.8 32.1L307.3 30.8L317.5 29.5L318.5 28.4L311.0 27.5L313.5 26.3L323.1 24.4L327.1 24.1L326.0 22.9L332.5 22.1L341.1 21.7L349.6 21.7L352.7 22.5L360.0 21.0L366.7 22.0L370.6 22.3L376.3 23.2L369.7 21.7L370.1 20.5Z M334.0 226.8L335.8 227.8L337.5 229.6L337.6 231.0L338.7 231.1L340.2 232.4L341.3 233.4L340.8 235.9L339.1 236.6L338.8 238.7L340.0 240.7L341.2 242.3L342.9 244.7L340.7 244.6L338.6 245.8L337.4 246.5L336.0 246.3L334.3 245.0L334.1 243.8L333.4 242.3L333.8 240.0L334.6 239.0L334.0 237.7L333.0 237.3L333.4 236.1L331.3 235.6L329.4 233.4L330.1 231.4L331.8 231.0L331.6 229.4L331.8 228.4L334.0 226.8Z M552.3 122.5L553.0 123.6L552.8 125.4L551.5 124.8L549.6 124.8L547.2 124.4L545.9 124.4L544.3 124.4L543.8 125.5L545.1 126.8L547.0 128.7L548.0 129.3L549.1 130.5L551.6 131.5L548.6 131.0L547.0 130.0L544.5 129.1L542.2 127.1L541.4 125.7L539.6 124.4L538.8 125.5L538.0 123.7L540.0 123.7L541.5 123.7L542.6 123.7L543.5 122.7L543.8 121.6L546.0 120.8L549.0 122.4L551.3 122.9L552.3 122.5Z M296.7 194.7L298.4 194.8L300.8 195.2L301.0 196.8L300.8 197.8L300.9 199.1L299.0 199.4L297.7 199.6L296.0 199.4L294.7 199.9L293.2 199.0L296.0 198.5L298.1 198.8L299.1 198.1L297.8 196.9L297.8 195.9L296.1 195.4Z M545.0 119.9L545.9 118.1L547.0 117.5L547.2 116.3L548.6 117.0L549.6 117.3L551.9 117.0L553.3 116.4L554.6 115.9L556.2 115.8L557.8 114.9L560.8 115.8L562.9 116.2L561.4 117.6L560.1 119.5L558.4 121.3L556.2 121.9L554.4 121.7L552.3 122.5L551.3 122.9L549.0 122.4L546.9 121.2L545.5 119.9Z M835.3 278.4L834.2 278.5L830.5 276.5L833.1 276.0L834.5 276.8L835.5 277.7Z M845.7 278.2L843.3 278.8L843.2 277.5L844.4 275.8L847.1 274.7L847.5 276.1L845.7 278.2Z M827.5 272.5L828.5 273.2L830.2 273.0L830.9 274.2L827.7 274.7L825.8 275.1L824.3 275.1L825.2 273.5L826.8 273.5L827.5 272.5Z M841.4 272.5L841.0 274.0L836.8 274.8L833.1 274.5L833.1 273.5L835.3 272.9L837.1 273.7L838.9 273.5L841.4 272.5Z M801.7 268.8L807.1 269.1L807.7 268.0L812.8 269.3L813.8 271.1L818.0 271.6L821.4 273.3L818.2 274.3L815.2 273.2L812.7 273.3L809.8 273.1L807.2 272.6L804.0 271.5L801.9 271.2L800.8 271.6L795.7 270.4L795.2 269.2L792.7 269.0L794.6 266.4L798.0 266.5L800.2 267.6L801.4 267.8L801.7 268.8Z M874.2 267.3L872.8 269.2L872.5 267.1L873.0 266.1L873.6 265.1L874.2 267.3Z M853.5 259.6L852.4 260.5L850.5 260.0L850.0 258.8L852.8 258.7Z M862.4 258.6L863.4 260.7L861.1 259.6L858.8 259.3L857.2 259.5L855.3 259.4L855.9 257.9L859.4 257.8L862.4 258.6Z M872.6 253.2L873.4 257.7L876.3 259.4L878.6 256.4L881.8 254.7L884.2 254.7L886.6 255.7L888.7 256.7L891.7 257.2L891.7 266.3L891.8 275.3L889.3 273.0L886.5 272.5L882.3 273.4L883.4 271.1L885.2 270.3L884.5 267.3L883.1 265.0L877.7 262.6L875.5 262.4L871.3 259.8L870.5 261.2L869.4 261.4L868.8 260.4L868.8 259.2L866.6 257.8L869.6 256.8L871.6 256.9L867.3 256.1L866.2 254.5L863.7 254.0L862.6 252.6L866.3 251.9L867.7 251.0L872.2 252.2L872.6 253.2Z M847.9 246.1L845.7 248.8L843.6 249.3L840.9 248.8L836.3 248.9L833.8 249.3L833.4 251.4L835.9 253.9L837.4 252.7L842.6 251.7L842.4 253.0L841.2 252.6L840.0 254.2L837.5 255.3L840.2 258.9L842.1 263.0L842.1 264.8L840.6 265.7L839.5 264.7L840.9 262.4L838.2 263.5L837.8 261.6L835.8 260.0L836.0 257.3L834.2 258.1L834.4 261.4L834.5 265.4L832.8 265.8L831.6 264.9L832.4 262.4L831.9 259.7L830.8 259.7L829.9 257.8L831.1 256.0L831.5 253.8L832.8 249.6L833.4 248.4L835.8 246.4L838.0 247.2L841.5 247.6L844.7 247.5L847.4 245.4Z M857.5 246.9L857.3 249.3L855.9 249.0L855.5 250.7L856.6 252.2L854.7 250.7L853.9 247.2L854.4 245.0L855.4 244.0L855.6 245.5L857.2 245.7L857.5 246.9Z M827.4 244.9L830.5 247.5L827.3 247.8L826.3 249.7L826.4 252.2L823.8 254.1L823.7 256.9L822.6 261.1L819.1 261.4L818.0 259.7L816.0 259.6L814.6 258.7L811.3 259.7L810.3 258.3L808.5 258.5L806.2 258.2L805.8 254.4L804.4 253.7L803.0 251.3L802.6 248.8L803.0 246.3L804.6 244.4L805.1 246.3L807.0 247.9L808.8 247.3L810.5 247.5L812.2 246.1L813.5 245.8L816.1 246.6L818.4 246.0L819.8 242.2L820.9 241.2L821.8 238.0L825.0 238.0L827.5 238.5L825.9 241.0L827.9 243.6L827.4 244.9Z M793.9 266.3L790.9 266.3L788.5 264.0L785.0 261.7L783.8 260.0L781.7 257.8L780.3 255.7L778.2 251.8L775.7 249.5L774.9 247.1L773.9 244.9L771.4 243.2L769.9 240.8L767.8 239.3L764.9 236.2L764.7 234.8L766.5 234.9L770.8 235.4L773.2 238.1L775.4 240.0L776.9 241.2L779.6 244.2L782.4 244.2L784.7 246.1L786.3 248.4L788.4 249.7L787.3 252.0L788.9 252.9L789.9 253.0L790.4 255.0L791.4 256.5L793.4 256.7L794.7 258.5L794.0 262.0L793.9 266.3Z M482.8 100.4L483.2 102.4L481.1 104.8L476.2 106.5L472.3 106.1L474.5 103.2L473.1 100.3L476.9 98.2L479.0 96.9L479.5 98.3L479.0 99.8L480.7 99.8L482.8 100.4Z M649.8 146.7L652.2 146.1L654.2 144.5L656.1 144.6L657.3 144.1L659.3 144.4L662.3 145.8L664.5 146.1L667.7 148.5L669.8 148.6L670.0 151.0L668.9 154.4L668.1 156.5L669.3 156.9L668.2 158.4L669.1 160.6L669.3 162.4L671.4 162.8L671.6 164.6L669.1 167.1L670.5 168.6L671.6 170.3L674.2 171.5L674.3 173.9L675.6 174.4L675.9 175.7L671.9 177.1L670.8 180.3L665.6 179.5L662.6 178.9L659.4 178.5L658.3 175.1L656.9 174.6L654.8 175.1L652.0 176.4L648.6 175.5L645.8 173.4L643.1 172.6L641.3 170.0L639.2 166.3L637.7 166.7L635.9 165.8L634.9 166.9L633.4 165.4L633.3 163.9L632.9 161.9L631.5 159.8L628.1 158.3L626.2 155.6L626.8 153.5L628.2 152.5L628.0 150.9L626.2 150.1L624.4 146.7L622.8 144.5L622.5 140.5L624.4 139.7L624.9 140.7L626.3 142.0L628.2 142.4L629.2 142.3L632.5 140.3L633.5 140.0L633.4 142.2L635.1 143.7L636.7 145.6L639.3 146.2L641.2 147.6L645.2 148.1L649.5 147.3Z M626.2 150.1L628.0 150.9L628.2 152.5L626.8 153.5L626.2 155.6L628.1 158.3L631.5 159.8L632.9 161.9L632.5 163.9L633.4 165.4L634.9 166.9L633.3 166.7L631.4 166.5L629.4 169.2L624.2 168.9L616.4 163.4L612.2 161.4L608.9 160.7L607.8 157.3L613.9 154.4L615.0 151.0L614.7 149.0L616.2 148.3L617.6 146.6L618.8 146.2L622.1 146.5L624.4 146.7L626.2 150.1Z M459.7 65.4L459.1 67.2L462.2 69.1L458.6 71.2L450.6 73.1L448.2 73.6L444.5 73.2L436.8 72.3L439.5 71.1L433.5 69.7L438.4 69.2L432.4 67.7L434.3 65.9L438.5 65.5L442.8 67.4L447.1 65.9L450.6 66.7L455.1 65.2L459.7 65.4Z M599.2 159.1L597.7 159.6L597.2 161.5L597.0 162.9L598.3 162.5L598.4 163.6L597.0 168.1L595.2 163.3L595.8 162.2L596.5 160.9L597.1 158.8L598.5 158.1L599.5 157.6L599.5 158.7Z M543.1 143.8L542.1 146.0L541.9 148.3L539.8 147.2L538.4 146.9L534.5 145.5L534.9 144.1L538.2 144.3L541.0 144.0L543.1 143.8Z M525.6 135.5L527.2 137.5L526.9 141.2L525.6 141.0L524.5 141.9L523.4 141.2L523.3 137.8L522.7 136.2L524.2 136.4L525.6 135.5Z M534.4 120.1L538.4 120.8L538.1 122.2L538.7 123.4L536.5 123.0L534.2 123.9L534.4 125.3L535.0 127.5L537.6 128.9L539.0 131.2L542.1 133.5L544.2 133.4L544.1 134.6L546.6 135.6L548.7 136.5L551.0 137.9L550.8 139.4L549.3 138.1L546.9 137.7L545.7 139.5L547.7 140.5L547.4 141.9L546.2 142.1L544.7 144.5L543.6 144.7L544.1 142.4L543.7 140.2L542.8 138.8L541.7 138.4L540.8 137.2L539.1 136.7L537.9 135.6L535.8 135.4L533.6 134.2L531.1 132.3L529.2 130.7L528.3 128.0L527.0 127.7L524.7 126.8L523.4 127.1L521.8 128.4L520.7 128.6L521.0 127.4L519.5 127.1L518.7 124.9L519.7 124.1L518.9 123.0L520.2 122.8L521.5 122.7L523.1 121.8L524.9 122.1L525.5 121.0L527.6 121.3L528.8 120.9L529.0 119.7L530.7 120.1L533.8 119.1L534.4 120.1Z M284.5 198.6L286.4 198.9L287.9 199.6L286.4 200.4L284.0 200.4L282.4 199.4L283.9 198.5Z M598.7 160.0L602.3 160.2L607.8 157.3L608.9 160.7L602.8 162.5L605.6 165.3L604.6 165.7L604.2 166.7L602.1 167.0L601.4 168.0L600.2 168.9L597.1 168.5L598.4 163.6L598.3 162.5L598.7 160.0Z M874.0 155.1L874.4 156.1L872.8 157.8L871.6 156.9L870.2 157.5L869.5 159.2L867.7 158.4L867.7 157.0L869.2 155.4L870.8 155.7L872.0 154.5L874.0 155.1Z M891.6 146.8L890.6 149.0L891.0 150.4L889.6 152.4L886.0 153.7L881.2 153.9L877.2 157.0L875.3 156.0L875.2 153.9L870.4 154.5L867.1 155.8L863.9 155.9L866.7 157.9L864.8 162.6L863.0 163.8L861.7 162.7L862.4 160.2L860.6 159.4L859.5 157.5L862.1 156.7L863.6 154.9L866.3 153.5L868.4 151.6L873.9 150.7L876.9 151.3L879.8 146.4L881.6 147.7L885.7 144.9L887.3 143.8L889.0 140.4L888.6 137.3L889.7 135.6L892.7 135.1L894.2 138.9L894.1 141.2L891.6 144.0L891.6 146.8Z M899.8 127.3L901.7 127.9L903.7 126.7L904.3 129.8L900.2 130.6L897.7 133.3L893.4 131.4L891.9 134.5L888.8 134.5L888.4 131.8L889.8 129.6L892.7 129.5L893.5 125.6L894.4 123.5L897.6 126.4L899.8 127.3Z M697.1 132.6L695.5 133.1L691.9 135.0L690.6 137.0L689.6 137.0L688.8 135.7L685.3 135.6L684.8 133.4L683.4 133.3L683.6 130.6L680.3 128.5L675.5 128.7L672.3 129.2L669.6 126.7L667.3 125.6L663.0 123.6L655.4 125.0L655.5 135.3L654.0 135.4L652.1 133.2L650.2 132.4L647.1 133.0L645.8 133.9L646.4 132.1L645.8 131.1L642.6 130.2L641.4 127.7L639.8 127.0L642.4 126.3L642.5 124.3L644.9 123.9L647.3 124.3L647.8 121.6L647.3 119.9L644.6 120.0L642.2 119.3L639.0 120.5L636.4 121.1L635.0 120.7L635.3 119.2L633.5 117.4L631.4 117.5L629.1 115.6L630.7 113.5L632.1 109.8L634.9 111.5L635.3 109.4L641.0 106.4L645.4 106.3L651.5 108.3L654.8 109.4L657.7 108.2L662.1 108.2L665.7 109.6L670.4 108.9L671.1 107.6L666.6 105.7L669.2 104.3L671.4 102.8L669.4 100.9L670.7 100.0L681.1 99.0L682.4 98.3L689.4 97.3L691.9 96.2L696.8 96.8L697.7 99.6L700.6 99.0L704.2 99.9L704.0 101.4L706.6 101.3L713.6 98.6L712.6 99.5L716.1 101.7L722.3 108.7L723.8 107.3L727.6 108.9L731.6 108.1L733.2 108.6L734.5 110.2L736.4 110.8L737.6 112.0L741.2 111.6L742.7 113.3L740.6 115.1L738.2 115.4L738.1 118.2L736.6 119.4L731.1 118.5L729.1 123.5L727.6 124.1L722.1 125.2L724.6 130.1L722.7 130.8L722.9 132.4L721.2 132.0L719.8 131.0L715.7 130.7L711.1 130.6L710.1 130.9L706.1 129.7L704.6 130.3L704.1 131.9L699.6 131.0L697.7 131.4L697.1 132.6Z M613.9 252.4L615.5 254.7L613.6 255.8L612.9 256.9L611.8 257.1L611.4 259.1L610.6 260.2L610.0 262.1L608.9 263.0L604.9 260.2L604.7 258.6L594.6 252.9L594.1 249.7L594.9 248.6L596.3 246.7L597.3 244.7L596.1 241.5L595.8 240.1L594.5 238.2L596.2 236.5L598.1 234.7L599.5 235.2L599.5 236.7L602.4 237.6L605.9 240.0L607.4 240.0L609.9 240.5L610.7 239.3L613.2 238.2L614.4 239.1L616.3 239.1L613.8 242.3L613.9 252.4Z M697.1 132.6L697.7 131.4L699.6 131.0L704.1 131.9L704.6 130.3L706.1 129.7L710.1 130.9L711.1 130.6L715.7 130.7L719.8 131.0L721.2 132.0L722.9 132.4L718.2 134.5L717.2 135.6L713.6 135.9L712.6 137.7L709.6 137.3L707.7 137.9L705.1 139.2L704.7 140.5L699.4 140.9L696.0 140.0L693.0 140.2L693.2 138.6L696.2 139.1L697.3 138.2L699.4 138.5L702.9 136.5L699.6 135.0L697.7 135.7L695.6 134.7L697.9 132.9Z M787.5 220.5L786.4 219.0L785.0 216.1L784.3 212.8L786.1 210.5L789.7 210.0L792.3 210.4L794.6 211.4L795.8 209.5L798.3 210.5L798.9 212.4L798.6 215.7L793.9 217.9L795.1 219.6L792.2 219.8L789.8 220.9L787.5 220.5Z M856.5 142.7L858.9 146.0L859.6 147.8L859.6 151.0L858.6 152.5L856.1 153.1L853.9 154.2L851.3 154.5L851.0 153.0L851.6 150.9L850.3 148.0L852.4 147.5L850.5 145.1L851.9 145.0L853.0 143.7L854.9 143.6L856.1 143.4Z M557.7 133.2L556.3 132.4L556.3 131.1L557.3 130.0L558.7 130.4L560.1 131.5L559.9 132.7L557.7 133.2Z M633.3 166.7L633.8 168.0L634.5 170.7L632.5 170.8L631.8 169.4L629.4 169.2L631.4 166.5L633.3 166.7Z M792.3 210.4L793.2 209.1L793.3 206.7L791.1 204.3L790.9 201.6L788.8 199.3L786.7 199.1L786.1 200.1L784.5 200.2L780.7 201.4L780.7 198.9L781.3 195.9L779.5 195.8L779.3 194.1L778.1 193.3L778.7 192.3L781.1 190.5L782.8 191.2L782.4 188.0L783.8 187.6L785.4 189.8L786.7 192.3L790.1 192.3L791.2 194.8L789.4 195.5L788.6 196.5L791.9 198.1L794.2 201.4L796.0 203.9L798.1 205.8L798.8 207.8L798.3 210.5L795.8 209.5L794.6 211.4L792.3 210.4Z M599.5 157.6L598.5 158.1L598.6 155.8L599.9 153.9L601.2 153.9L601.7 155.0L600.2 156.0L599.5 157.6Z M478.6 237.9L475.0 236.6L472.5 234.5L470.1 232.9L468.2 231.2L469.0 229.5L470.3 227.9L471.6 226.6L472.9 226.3L474.1 228.0L473.9 229.1L475.2 229.7L475.8 228.6L476.7 230.8L476.1 232.0L477.8 233.0L479.0 234.1L479.1 235.2L478.6 237.9Z M541.3 186.5L539.3 187.5L537.7 186.0L533.3 184.8L532.1 183.1L529.9 181.8L528.6 182.3L527.6 180.7L527.5 179.5L525.9 177.5L527.0 176.4L526.7 174.6L527.1 173.1L526.9 171.8L527.4 169.6L527.2 168.3L526.3 165.8L527.7 165.2L527.9 164.0L527.6 162.8L529.5 161.8L531.8 160.1L531.9 158.0L535.2 158.9L536.3 158.7L538.7 159.1L542.3 160.4L543.6 162.8L546.1 163.4L550.1 164.5L553.0 165.9L554.4 165.2L555.7 163.9L555.1 161.8L555.9 160.4L557.9 159.1L559.8 158.8L563.6 159.3L564.5 160.6L565.6 160.6L569.2 161.4L568.9 163.6L569.3 164.8L568.6 166.5L569.4 168.8L569.4 178.7L569.4 188.9L569.4 194.4L566.2 194.4L566.2 195.6L555.1 190.3L544.1 185.0L541.3 186.5Z M727.2 229.1L726.8 232.0L725.6 232.8L723.2 233.4L721.9 231.2L721.4 227.2L722.6 222.7L724.6 224.3L725.8 226.2L727.2 229.1Z M580.5 330.4L581.5 331.3L580.6 332.6L578.6 334.0L577.1 335.1L575.0 333.0L576.5 331.2L578.0 330.1L579.3 329.6L580.5 330.4Z M563.1 99.1L563.2 97.6L562.0 97.2L559.1 96.7L558.5 94.4L561.7 93.5L566.3 93.7L569.1 93.4L570.9 94.2L573.6 95.5L573.9 96.8L571.6 97.6L570.9 99.2L567.9 100.3L565.2 100.2L563.1 99.1Z M516.8 110.8L517.2 112.6L515.8 112.4L516.1 110.9Z M558.5 94.4L558.6 92.3L559.9 90.5L562.6 89.6L564.8 91.6L567.0 91.6L567.5 89.5L569.9 89.0L571.1 89.3L573.5 90.3L575.8 90.3L577.1 91.0L577.4 92.3L578.3 94.0L575.3 95.0L573.6 95.5L570.9 94.2L569.4 94.0L566.3 93.7L561.7 93.5L558.5 94.4Z M485.6 150.7L487.2 151.9L489.9 151.7L492.8 152.3L494.0 152.3L495.0 154.1L495.2 155.8L496.1 158.7L496.4 160.4L492.7 160.8L491.5 161.9L489.9 162.1L489.7 164.2L486.5 165.3L485.4 166.7L483.2 167.4L480.4 167.8L475.9 169.9L475.9 173.2L475.6 174.7L473.9 174.8L471.7 175.4L470.7 175.0L468.4 175.3L467.4 177.5L465.3 181.2L461.4 184.2L460.5 188.0L459.4 189.3L459.0 190.3L452.8 190.5L452.9 189.2L453.9 188.4L454.8 187.0L455.6 184.1L457.1 182.3L458.1 181.9L458.8 180.3L458.9 178.8L459.9 177.1L461.7 176.1L463.5 173.2L464.9 172.1L467.5 171.8L469.7 169.9L471.1 169.2L473.4 166.9L472.7 163.4L473.8 161.0L474.2 159.5L476.0 157.7L478.7 156.4L480.8 155.2L482.7 152.4L483.5 150.7L485.6 150.7Z M573.9 116.1L576.5 115.4L578.5 116.2L579.6 116.3L580.9 117.1L581.7 118.5L582.1 119.6L583.1 120.3L582.7 121.3L581.0 121.2L579.6 122.4L578.4 123.6L577.9 122.4L578.2 121.2L578.1 120.0L576.5 118.3L575.6 117.1L573.9 116.1Z M637.6 284.6L638.4 285.8L639.0 287.7L639.5 291.0L640.2 292.3L639.9 293.6L638.5 292.8L638.5 295.7L638.3 296.9L637.3 299.9L636.2 303.1L634.9 306.9L633.1 312.2L632.1 316.1L630.8 319.3L628.6 319.9L626.1 321.1L624.5 320.4L622.3 319.4L621.6 317.9L621.4 315.5L620.4 313.3L620.2 311.3L620.6 309.3L621.9 308.8L623.3 305.8L623.5 304.0L622.9 302.7L622.3 300.9L622.1 298.4L623.1 296.8L623.5 295.0L624.8 294.9L626.4 294.4L627.4 293.9L628.6 293.8L630.2 292.3L632.5 290.5L633.3 289.1L633.0 288.0L634.1 288.3L635.7 286.4L635.7 284.7L636.7 283.4L637.6 284.6Z M230.2 178.1L229.1 180.6L228.6 182.6L228.4 186.3L228.1 187.7L228.6 189.2L229.5 190.5L230.0 192.7L231.9 194.7L232.5 196.3L233.6 197.7L236.6 198.4L237.7 199.6L240.1 198.8L242.3 198.5L244.3 198.0L246.1 197.6L247.9 196.4L248.5 194.8L248.7 192.5L251.1 190.9L254.0 190.3L256.5 190.4L258.2 190.2L258.8 192.1L257.3 193.7L256.6 195.4L256.7 197.1L256.0 199.3L254.7 198.6L253.2 200.3L249.8 200.5L247.2 200.5L247.2 202.1L246.0 202.1L247.0 203.0L248.0 203.6L248.7 205.4L245.1 205.4L243.8 207.6L243.9 208.8L240.7 206.6L239.2 205.7L237.0 205.0L235.4 205.2L233.2 206.2L231.8 206.5L229.8 205.8L227.7 205.3L225.1 204.0L223.1 203.6L219.9 202.3L217.6 201.0L215.3 200.1L212.5 199.2L211.3 197.9L208.4 196.3L207.0 194.6L206.3 193.2L206.9 192.2L207.6 190.5L206.7 189.2L206.4 188.1L205.5 186.7L203.0 184.0L200.2 181.8L198.9 180.1L196.5 178.9L196.4 176.5L195.0 175.9L193.4 174.5L192.7 172.6L191.2 172.4L189.6 170.9L188.3 169.6L186.6 166.6L185.7 164.5L185.7 163.4L183.7 162.3L181.2 161.7L180.7 162.8L181.2 164.1L181.5 166.2L182.4 167.4L184.5 169.3L185.7 171.1L186.8 172.8L188.2 174.5L190.0 175.9L190.9 178.5L191.7 179.7L192.5 181.0L192.6 182.5L194.0 182.6L195.1 183.9L196.1 185.1L194.8 186.6L193.6 184.9L191.8 183.3L189.8 182.0L188.4 181.3L188.5 179.2L188.1 177.7L186.7 176.9L184.8 175.6L183.8 175.3L182.0 174.6L180.4 173.0L181.7 172.9L182.8 171.9L182.9 170.6L180.7 168.7L179.1 167.9L178.1 166.2L177.1 164.3L175.8 162.1L174.6 159.6L177.8 159.4L181.3 159.1L185.3 161.0L191.6 163.0L197.1 162.9L199.3 162.9L199.3 161.8L204.1 161.8L205.2 162.8L206.6 163.7L208.2 164.9L209.2 166.3L209.8 167.9L211.3 168.7L213.6 169.5L215.3 167.3L217.6 167.3L219.6 168.4L221.0 170.3L221.9 171.9L223.6 173.5L224.2 175.4L224.9 176.7L227.1 177.6L229.1 178.2L230.2 178.1Z M557.2 133.7L559.3 132.8L560.9 132.5L562.2 132.4L563.6 133.3L563.8 135.2L562.8 135.7L561.3 135.7L560.2 136.3L558.4 136.5L557.2 135.9L556.8 134.7L557.2 133.7Z M466.2 209.4L467.6 207.3L470.4 208.0L472.0 207.4L473.1 207.6L484.6 206.9L485.2 205.0L483.4 192.7L482.1 180.7L486.3 180.6L495.7 186.7L505.1 192.7L505.7 194.0L507.5 194.8L508.7 195.3L508.8 197.1L511.9 196.8L511.9 203.2L510.3 205.0L510.1 206.8L507.6 207.2L503.8 207.4L502.8 208.4L501.0 208.5L499.3 208.5L497.0 208.4L494.4 209.6L491.8 211.7L490.2 213.0L488.9 212.6L487.7 215.2L485.5 217.5L484.8 219.6L485.0 221.2L483.8 221.6L482.8 220.8L481.5 221.0L478.8 221.8L477.7 221.6L477.0 220.0L476.7 218.4L475.6 217.2L474.6 215.8L473.4 216.1L471.8 217.1L470.6 216.9L469.3 216.1L468.2 216.5L468.0 215.4L467.9 213.5L466.9 212.7L466.3 211.1L466.2 209.4Z M776.5 193.9L774.9 195.1L772.9 195.3L771.7 198.3L770.5 198.8L771.8 201.2L773.6 203.2L774.7 205.1L773.7 207.5L773.4 209.4L775.3 211.6L775.6 213.1L775.5 214.4L776.6 217.0L775.1 219.6L773.8 222.4L773.5 220.3L774.3 218.2L773.4 216.6L773.6 213.5L772.5 212.1L771.6 208.8L771.1 205.3L769.9 203.0L768.1 204.4L764.9 206.3L763.4 206.1L761.6 205.5L762.6 202.0L762.0 199.4L759.8 196.2L760.2 195.2L758.6 194.8L756.6 192.6L756.4 190.3L757.4 190.8L757.4 188.8L758.8 188.1L758.5 186.9L759.2 183.1L761.4 183.7L762.6 181.5L762.8 180.1L764.3 177.8L764.2 176.2L767.8 174.3L769.8 174.8L769.6 173.1L770.6 172.5L770.4 171.5L772.0 171.3L772.9 172.9L774.1 173.6L774.2 175.7L774.1 178.0L771.5 180.3L771.1 183.6L774.1 183.2L774.7 185.7L776.5 186.3L775.7 188.6L777.7 189.6L778.9 190.1L781.0 189.3L781.1 190.5L778.7 192.3L778.1 193.3L776.5 193.9Z M555.0 131.9L553.6 132.8L552.5 132.6L551.2 132.0L552.0 130.0L553.4 129.1L554.5 130.0L556.5 130.8L555.0 131.9Z M743.8 113.1L746.7 112.6L752.0 110.2L756.2 108.9L758.6 109.7L761.5 109.8L763.4 111.1L766.2 111.2L770.2 111.9L772.9 109.9L771.7 108.3L774.6 105.4L777.7 106.6L780.2 106.9L783.5 107.6L784.0 109.7L788.0 110.9L790.6 110.3L794.1 110.0L796.9 110.3L799.6 111.7L801.3 113.1L803.9 113.1L807.4 113.5L809.9 112.8L813.6 112.4L817.7 110.4L819.3 110.7L820.8 111.7L824.1 111.4L822.8 113.5L820.8 116.3L821.5 117.4L823.1 117.1L825.8 117.5L828.0 116.5L830.2 117.4L832.7 119.3L832.4 120.3L830.2 120.0L826.2 120.4L824.2 121.1L822.2 123.0L817.9 124.1L815.2 125.5L812.3 125.0L810.8 124.7L809.3 126.5L810.2 127.6L808.7 129.4L806.7 130.9L803.5 131.9L799.3 132.0L794.8 133.0L791.6 134.5L790.3 133.6L787.0 133.6L782.9 131.9L780.1 131.5L776.4 131.9L770.7 131.3L767.6 131.3L766.0 129.7L764.7 127.1L763.0 126.8L759.7 125.1L755.9 124.7L752.6 124.2L751.6 123.0L752.7 119.8L750.8 117.5L746.8 116.5L744.5 115.0L743.8 113.1Z M596.0 282.0L598.1 281.8L601.4 282.6L604.1 282.1L605.1 281.3L606.7 281.3L609.8 280.3L612.0 278.7L612.4 279.9L612.3 282.7L612.7 285.1L612.8 289.4L613.3 290.8L612.4 292.8L611.4 294.7L609.6 296.4L607.1 297.5L603.9 298.9L600.8 301.8L599.7 302.3L597.8 304.3L596.6 305.0L596.4 306.9L597.7 309.0L598.3 310.7L598.7 314.1L598.3 315.4L598.5 317.0L597.3 318.0L595.0 318.9L591.7 320.4L590.5 321.5L590.7 322.6L591.2 324.3L589.1 324.3L588.8 323.0L588.4 321.8L588.2 320.8L588.7 317.7L588.0 315.7L586.6 311.8L589.6 308.7L590.3 306.7L591.0 304.8L590.7 301.9L591.2 299.9L591.2 296.4L589.8 295.5L588.5 295.3L586.6 294.1L584.3 294.1L584.1 293.1L583.8 291.1L592.3 288.8L593.9 290.1L595.7 290.6L595.9 291.7L595.3 293.0L595.5 295.0L597.3 296.7L598.2 294.7L599.4 294.2L599.1 290.6L598.0 288.6L597.0 287.7L596.0 287.7L595.2 284.1L596.0 282.0Z M466.2 209.4L464.4 207.5L462.7 205.4L460.8 204.7L459.5 203.9L458.0 203.9L456.6 204.5L455.2 204.3L454.0 203.7L454.8 202.3L455.1 199.7L454.8 197.0L454.5 195.6L454.8 194.2L454.1 192.9L452.6 191.7L453.2 190.7L464.1 190.8L463.6 186.7L464.2 185.3L466.8 185.1L466.8 178.0L475.9 178.1L475.9 173.9L486.3 180.6L482.1 180.7L483.4 192.7L484.8 204.7L484.6 206.9L473.5 207.0L472.0 207.4L470.4 208.0L468.5 207.2L467.1 208.9Z M596.0 282.0L595.2 284.1L596.0 287.7L597.0 287.7L598.0 288.6L599.1 290.6L599.4 294.2L598.2 294.7L597.3 296.7L595.5 295.0L595.3 293.0L595.9 291.7L595.7 290.6L594.6 289.9L592.3 288.8L590.8 288.1L591.6 285.5L592.5 284.5L592.0 282.2L592.5 280.0L592.3 276.9L591.0 275.6L593.7 276.2L595.2 278.2L596.0 282.0Z M780.8 232.8L781.0 234.2L782.8 233.9L783.7 232.7L786.0 234.7L787.2 236.5L787.3 238.4L787.0 239.6L787.3 240.6L787.5 242.2L788.5 243.0L789.6 245.5L787.6 246.6L784.9 244.5L781.6 242.3L781.3 240.9L779.7 239.1L779.3 236.8L778.3 235.2L778.6 233.2L778.0 232.0L780.8 232.8Z M829.5 237.6L827.5 238.5L825.0 238.0L821.8 238.0L820.9 241.2L819.8 242.2L818.4 246.0L816.1 246.6L813.5 245.8L812.2 246.1L810.5 247.5L808.8 247.3L807.0 247.9L805.1 246.3L804.6 244.4L806.7 245.4L808.8 244.9L809.4 242.5L810.5 242.0L813.9 241.4L815.9 239.2L817.2 237.4L818.5 238.9L819.1 237.9L820.4 238.0L820.6 236.2L820.7 234.9L822.8 232.9L824.2 230.8L825.4 230.8L826.8 232.2L826.9 233.4L828.7 234.1L831.1 235.0L830.9 236.1L829.0 236.2L829.5 237.6Z M545.4 329.4L543.3 327.3L542.3 325.3L541.6 322.5L541.0 320.5L540.0 316.3L540.0 312.9L539.6 311.4L538.5 310.3L537.1 308.0L535.6 304.6L535.0 302.9L532.8 300.2L532.6 298.1L533.9 297.5L535.6 297.1L537.4 297.1L539.1 298.4L550.7 298.1L552.7 299.4L559.4 299.8L564.5 298.7L566.8 298.0L568.6 298.2L569.7 298.8L568.1 299.7L565.5 300.8L564.4 299.6L560.2 300.6L558.1 300.7L558.0 310.6L555.3 310.7L555.3 318.8L555.3 329.1L552.8 330.5L551.3 330.7L549.5 330.2L548.3 330.0L547.8 328.8L546.7 328.0L545.4 329.4Z M960.5 308.6L962.8 310.3L964.2 311.6L963.2 312.2L961.6 311.5L959.7 310.2L957.9 308.7L956.0 306.8L955.6 305.8L956.8 305.9L958.4 306.8L959.6 307.8Z M506.0 216.8L506.0 214.9L502.8 214.3L502.8 213.0L501.2 211.1L500.8 209.9L501.0 208.5L502.8 208.4L503.8 207.4L507.6 207.2L510.1 206.8L510.3 205.0L511.9 203.2L511.9 196.8L515.8 195.6L523.8 190.1L533.3 184.8L537.7 186.0L539.3 187.5L541.3 186.5L541.9 190.8L543.0 191.5L544.2 193.4L543.6 194.6L542.5 200.2L542.4 203.8L538.8 206.4L537.6 210.1L538.8 211.1L538.8 212.9L540.5 213.0L540.3 214.3L539.4 215.3L537.0 212.3L534.2 213.8L532.0 213.0L530.5 212.8L528.1 213.1L526.5 214.3L525.0 214.4L521.7 212.9L520.4 213.6L518.9 213.6L517.9 212.5L515.1 211.5L512.1 211.8L511.0 214.0L510.2 215.1L510.0 217.6L507.9 216.0L506.9 216.0Z M523.6 236.7L520.7 237.7L519.7 237.6L518.6 238.2L516.4 238.2L514.9 236.4L514.0 234.4L512.0 232.6L509.9 232.6L507.5 232.6L507.6 228.1L507.6 226.4L508.1 224.6L510.3 222.0L510.5 220.2L509.9 218.5L510.2 215.1L511.0 214.0L511.4 212.4L515.1 211.5L517.9 212.5L518.9 213.6L520.4 213.6L521.7 212.9L525.0 214.4L526.5 214.3L528.1 213.1L529.7 213.2L532.0 213.0L534.2 213.8L536.3 212.2L538.9 215.4L540.5 216.4L540.0 217.9L537.7 220.0L537.0 221.8L536.6 223.2L535.4 225.8L533.9 226.9L533.5 228.3L532.9 229.5L532.6 230.6L530.7 231.5L529.2 230.4L528.1 230.4L526.5 232.1L524.3 234.8L523.6 236.7Z M261.9 219.2L260.9 218.3L259.7 217.2L257.9 215.4L256.5 214.1L257.5 213.9L258.7 213.2L259.0 211.8L260.2 211.7L261.7 211.6L263.4 210.1L264.1 208.9L265.4 209.4L266.7 209.0L267.7 208.7L269.0 208.3L268.9 210.2L268.3 211.2L268.0 212.3L267.9 213.5L268.1 215.5L267.4 217.0L267.1 218.4L267.6 219.6L266.1 220.0L264.8 219.2L262.3 218.8Z M516.9 101.4L519.2 101.4L519.7 102.4L519.0 104.9L518.3 106.0L516.6 106.0L517.1 108.9L515.6 108.2L513.8 107.0L511.2 107.6L509.2 107.4L510.6 106.6L513.1 102.5L516.9 101.4Z M578.2 52.3L586.9 54.3L583.3 55.0L586.4 56.8L581.7 57.9L579.4 58.2L580.6 56.2L577.0 55.1L572.7 56.0L571.4 58.1L568.7 59.3L565.7 58.6L562.1 58.8L559.0 57.3L557.3 58.0L555.6 58.2L555.2 60.0L550.0 59.5L549.2 61.1L546.6 61.1L544.7 63.0L542.0 66.1L537.7 70.0L538.7 71.0L537.7 72.1L534.9 72.0L533.1 74.6L533.3 78.3L535.1 79.7L534.2 83.0L531.9 84.9L530.6 86.5L528.8 84.8L523.3 88.0L519.6 88.7L515.7 87.3L514.7 84.3L513.9 77.9L516.4 76.1L523.8 73.7L529.2 70.9L534.3 67.0L541.0 61.6L545.7 59.5L553.3 56.1L559.4 54.8L564.0 55.0L568.2 52.7L573.3 52.8L578.2 52.3Z M568.7 33.7L562.5 34.9L557.6 34.2L559.5 33.5L557.8 32.6L563.6 32.1L564.7 33.1L568.7 33.7Z M550.7 28.6L559.8 30.7L552.9 31.8L551.3 33.8L548.9 34.3L547.6 36.6L544.2 36.7L538.2 35.1L540.7 34.1L536.6 33.3L531.2 30.9L529.0 28.7L536.6 27.7L538.1 28.7L542.1 28.7L543.1 27.7L547.2 27.6L550.7 28.6Z M570.7 26.6L576.1 27.6L572.0 29.1L564.0 29.4L555.8 29.0L551.3 28.2L548.2 26.9L556.8 26.1L560.9 26.8L563.7 26.0L570.7 26.6Z M744.8 172.6L744.6 173.8L744.9 175.5L744.6 176.6L742.3 176.7L739.0 176.0L736.8 175.8L735.2 174.3L731.4 174.0L727.8 172.4L725.2 171.1L722.5 170.0L723.5 167.4L725.3 166.2L726.5 165.5L728.7 166.3L731.5 168.2L733.1 168.6L734.0 169.9L736.1 170.4L738.4 171.7L741.5 172.3L744.8 172.6Z M980.6 363.7L981.2 364.8L983.2 363.7L984.0 364.9L984.0 366.0L983.0 367.3L981.2 369.4L979.8 370.5L980.8 371.8L978.6 371.8L976.3 372.9L975.5 374.7L973.9 377.5L971.8 378.8L970.4 379.6L967.8 379.5L966.0 378.6L963.0 378.4L962.5 377.4L964.0 375.3L967.5 372.6L969.3 372.0L971.3 371.0L973.7 369.5L975.3 368.1L976.6 366.0L977.6 365.3L978.0 363.8L980.0 362.5L980.6 363.7Z M985.0 350.4L987.0 353.4L987.1 351.5L988.4 352.2L988.8 354.3L991.0 355.2L992.9 355.4L994.5 354.4L995.9 354.7L995.2 357.2L994.4 358.8L992.2 358.7L991.8 360.8L990.3 362.8L988.9 364.7L986.8 365.8L985.1 364.7L986.7 362.4L985.8 360.9L982.8 359.7L982.9 358.7L984.9 357.8L985.4 355.6L985.3 353.8L984.1 352.0L982.9 350.3L980.7 347.9L979.5 345.9L980.6 345.7L982.1 347.2L984.2 348.0L985.0 350.4Z M663.5 191.3L662.5 193.3L661.2 193.1L660.2 195.2L660.5 197.0L659.0 197.4L657.2 198.4L657.0 199.8L654.6 200.3L653.5 201.0L653.5 202.1L652.2 202.9L650.7 202.7L648.8 203.6L647.5 203.7L646.6 201.8L644.4 197.2L652.8 194.4L654.6 188.9L653.4 186.9L653.4 185.8L654.2 184.7L654.2 183.5L655.5 183.0L655.2 180.8L656.7 180.8L657.9 182.7L659.5 183.7L661.5 184.0L663.1 184.5L664.4 186.1L665.1 187.1L666.1 187.4L665.1 189.7L663.5 191.3Z M656.6 178.1L656.6 176.7L656.6 178.1Z M708.8 146.9L710.8 148.1L711.6 150.3L716.2 151.4L713.5 153.7L710.4 154.2L706.2 153.5L704.9 154.7L705.8 157.1L706.8 159.0L709.1 160.4L706.7 162.0L706.7 163.9L704.0 166.7L702.3 169.6L699.4 172.5L696.2 172.3L693.1 175.2L694.9 176.4L695.2 178.5L696.8 180.0L697.3 182.3L691.2 182.3L689.4 184.2L687.3 183.5L686.5 181.5L684.4 179.4L679.3 179.9L674.7 179.9L670.8 180.3L671.9 177.1L675.9 175.7L675.6 174.4L674.3 173.9L674.2 171.5L671.6 170.3L670.5 168.6L669.1 167.1L673.7 168.6L676.5 168.1L678.2 168.5L680.7 168.1L684.3 167.0L684.4 164.6L685.9 163.0L688.0 163.0L690.4 161.9L691.5 162.2L692.5 161.4L692.4 159.7L693.6 158.0L695.3 157.3L694.3 155.5L696.9 155.6L697.7 154.6L697.5 153.5L698.9 152.4L698.6 151.0L698.0 149.8L699.6 148.6L702.6 148.0L705.7 147.7L707.2 147.2L708.8 146.9Z M283.7 229.9L282.7 229.1L282.1 227.6L281.6 225.8L280.2 225.0L279.0 225.2L278.4 226.2L277.3 226.9L277.8 229.0L276.6 229.8L275.3 229.9L274.8 228.3L273.6 228.6L273.0 227.5L271.9 227.3L269.9 227.0L269.9 226.0L269.6 224.8L269.6 223.7L270.7 223.4L271.7 224.4L272.8 225.1L273.8 225.6L275.1 225.4L276.3 224.7L278.0 224.1L279.0 223.3L280.5 223.5L281.9 223.8L283.2 224.3L285.1 225.9L285.4 228.0L284.0 228.6L283.7 229.9Z M306.7 298.8L305.9 300.3L304.5 301.0L301.7 299.4L301.5 298.2L296.0 295.4L291.0 292.4L288.9 290.7L287.7 288.4L285.8 284.0L283.1 278.8L280.5 273.3L279.3 272.0L278.4 270.0L276.3 268.2L274.3 267.0L275.2 265.8L273.9 263.2L274.7 261.2L276.9 259.5L277.3 260.6L276.5 262.3L277.7 262.1L278.8 262.4L280.0 263.8L281.6 262.6L282.1 260.8L283.8 258.3L287.1 257.2L290.2 254.3L291.0 252.5L290.6 250.4L293.2 251.5L294.1 252.8L295.4 253.5L297.0 256.4L299.1 256.8L300.6 256.0L301.6 256.5L303.3 256.3L305.4 257.6L303.6 260.4L305.9 261.9L303.3 261.8L300.7 262.8L297.5 264.7L297.3 265.9L296.6 266.9L296.9 268.4L295.2 269.2L295.2 270.4L295.6 273.4L297.2 275.1L296.6 276.3L298.4 276.4L299.5 277.9L301.9 278.0L304.2 276.4L304.0 280.6L305.3 280.9L306.9 280.4L309.3 284.9L308.5 287.8L308.5 290.1L307.4 291.5L307.9 292.6L308.4 295.8L306.7 298.8Z M851.0 226.6L851.3 228.5L851.5 230.0L850.5 232.6L849.5 229.7L848.2 231.1L849.1 233.2L848.3 234.5L845.1 232.9L844.3 230.9L845.1 229.6L843.4 228.2L842.5 229.4L841.2 229.3L839.1 230.8L839.8 227.7L841.5 226.9L843.0 225.9L844.0 227.1L846.1 226.3L846.6 225.1L848.5 225.0L848.4 222.9L850.6 224.2L850.9 225.6L851.0 226.6Z M844.4 221.4L843.4 222.4L842.5 224.1L839.9 223.0L841.2 221.5L841.5 219.8L843.1 219.6L842.6 221.5L844.7 218.8L844.4 221.4Z M829.2 224.1L825.5 226.8L826.8 224.8L828.9 223.1L830.5 221.2L832.0 218.4L832.5 220.7L830.6 222.2L829.2 224.1Z M838.6 217.0L840.2 217.8L842.0 217.8L841.9 219.0L840.7 220.2L838.9 221.0L838.8 219.7L839.0 218.3L838.6 217.0Z M848.6 216.2L849.4 219.3L847.3 218.6L848.0 221.2L846.7 221.8L846.6 219.9L845.3 218.1L846.9 218.3L846.9 217.2L845.2 215.1L847.9 215.2L848.6 216.2Z M837.6 213.7L836.8 216.1L835.6 214.7L834.2 212.6L836.6 212.7L837.6 213.7Z M837.0 198.6L838.7 199.4L839.8 199.4L839.4 200.5L840.3 202.5L839.6 204.8L838.0 205.7L837.5 208.0L838.1 210.2L839.6 210.5L840.8 210.2L844.3 211.7L844.0 213.2L844.7 215.2L842.5 213.8L841.5 212.4L840.8 213.4L839.0 211.7L836.5 212.1L835.1 211.5L835.2 210.4L835.3 209.0L834.9 210.0L833.5 208.4L833.1 207.2L833.0 204.5L834.1 205.5L834.4 201.1L835.3 198.6L837.0 198.6Z M933.0 268.9L931.0 268.2L929.8 266.4L929.2 264.3L930.7 265.5L932.1 267.2L933.4 268.2Z M922.2 265.2L920.7 265.4L918.8 266.9L917.3 267.5L915.9 267.5L913.6 266.7L912.0 266.0L914.7 265.5L916.2 265.3L916.7 264.0L917.3 265.4L918.9 265.2L919.7 264.2L921.2 263.2L920.9 261.6L922.6 261.5L923.1 263.5L922.2 265.2Z M908.9 270.5L911.3 272.3L913.2 275.3L914.7 275.2L914.6 276.4L916.8 276.9L918.9 278.6L916.7 279.6L913.7 278.6L910.9 278.1L908.7 276.4L907.1 274.8L905.7 272.4L902.1 271.2L899.7 272.0L898.0 272.9L898.4 275.0L896.2 275.9L894.6 275.4L891.8 275.3L891.7 266.3L891.7 257.2L896.5 259.1L901.6 260.7L903.5 262.1L905.1 263.5L905.5 265.2L910.1 266.9L910.8 268.4L908.3 268.7L908.9 270.5Z M925.4 262.5L924.0 261.6L923.4 260.5L922.1 259.6L920.5 258.4L918.5 257.6L920.8 257.7L922.9 259.0L924.0 260.2L925.1 261.1L925.4 262.5Z M541.7 108.0L540.6 106.3L540.8 105.3L540.1 103.8L539.1 102.8L539.2 100.7L541.1 99.9L545.5 98.6L549.0 97.6L551.7 98.1L554.6 98.8L558.0 99.1L563.1 99.1L564.6 99.4L565.4 101.5L566.1 102.5L566.1 103.6L564.4 104.2L565.3 105.5L565.4 106.7L566.7 109.2L565.1 110.3L562.6 112.6L563.3 113.8L560.0 112.6L558.0 113.0L556.7 112.7L555.1 113.3L553.7 112.3L552.5 112.7L551.1 111.1L549.0 111.0L546.9 109.8L544.9 109.9L543.0 108.9L541.7 108.0Z M315.9 198.6L317.3 198.8L317.1 200.1L315.0 200.1L313.4 200.1L313.2 199.0L315.9 198.6Z M862.9 132.2L861.0 133.5L860.3 136.4L858.9 137.1L857.3 138.4L855.5 138.8L854.3 139.6L854.2 140.8L856.5 142.7L854.9 143.6L853.0 143.7L851.9 145.0L850.7 144.9L849.1 144.6L848.0 145.4L846.4 144.1L847.2 142.9L848.3 140.6L846.5 139.8L845.2 139.1L847.4 137.3L850.5 135.8L852.4 133.8L853.7 134.7L856.1 134.8L855.7 133.3L860.0 132.2L861.1 130.6L862.9 132.2Z M474.9 133.7L475.9 133.0L477.0 132.6L477.7 133.9L479.4 133.9L481.5 133.7L482.3 135.1L481.0 135.8L480.9 138.0L480.4 139.7L479.2 139.9L480.3 141.6L479.5 143.4L480.5 144.2L479.1 146.0L479.3 147.0L478.2 147.7L476.7 147.3L475.3 147.6L475.7 145.4L475.4 143.7L474.2 143.4L473.5 142.4L473.8 140.6L474.9 139.6L475.1 138.4L475.6 136.8L475.6 135.6L475.0 134.6Z M325.9 311.8L327.0 308.5L327.0 307.0L328.4 304.5L333.2 303.7L335.8 303.8L338.4 305.2L339.2 307.6L339.1 311.4L342.0 311.9L343.1 311.4L345.0 312.1L345.8 315.5L346.1 316.5L347.1 316.7L348.2 316.2L349.2 316.7L349.2 318.3L348.8 319.9L348.3 321.5L347.8 323.9L345.3 326.1L343.1 326.5L340.0 326.1L337.2 325.3L339.9 321.1L339.5 319.9L336.6 318.8L333.3 316.8L331.0 316.3L325.9 311.8Z M641.1 181.2L641.0 179.2L641.7 177.8L643.3 178.3L643.4 180.0L642.7 181.6L641.1 181.2Z M563.1 117.0L564.3 116.4L566.0 116.7L567.8 116.7L569.1 117.4L572.1 116.7L573.9 116.1L575.6 117.1L576.5 118.3L578.1 120.0L578.2 121.2L577.9 122.4L578.4 123.6L579.7 124.2L581.0 123.7L582.2 124.2L580.9 125.5L579.3 128.6L577.7 128.3L575.7 127.3L572.4 127.9L571.0 128.6L566.9 128.5L564.8 128.1L563.7 128.3L562.9 127.1L562.4 125.8L559.9 125.6L559.7 124.5L558.0 123.8L556.2 121.9L558.4 121.3L560.1 119.5L561.4 117.6L563.1 117.0Z M899.0 109.0L901.8 114.0L897.7 113.0L896.0 117.1L898.7 119.9L898.6 121.8L896.5 120.2L894.7 122.3L894.2 120.0L894.5 117.3L894.2 114.3L894.8 112.2L894.9 108.5L893.3 105.7L893.6 101.9L896.1 100.7L895.0 99.4L896.3 99.0L897.0 100.8L897.9 103.5L897.9 106.2L899.0 109.0Z M563.1 99.1L558.0 99.1L554.6 98.8L555.2 97.6L559.1 96.7L562.0 97.2L563.2 97.6L563.1 99.1Z M13.8 65.0L15.7 65.7L15.1 63.7L22.6 64.1L28.1 66.7L25.3 67.9L20.7 68.2L20.7 70.9L19.6 71.5L17.0 71.4L14.9 70.5L11.2 69.7L10.5 68.5L7.7 68.0L4.6 68.4L3.0 67.4L3.6 66.4L0.3 67.0L1.6 68.3L0.0 69.5L0.0 58.4L6.8 60.6L14.1 63.3L13.8 65.0Z M1000.0 53.2L997.0 53.4L1000.0 51.3L1000.0 53.2Z M3.6 53.1L0.0 53.2L0.0 51.3L2.7 51.2L6.7 52.0L3.6 53.1Z M898.9 46.6L894.7 46.7L889.0 46.3L891.1 45.1L894.6 44.8L898.6 45.9Z M918.7 41.4L915.5 42.5L911.0 42.3L905.9 41.2L911.7 40.7L918.7 41.4Z M903.0 40.1L900.8 42.2L890.6 42.1L886.0 42.7L880.5 40.9L882.0 39.0L885.6 38.5L893.0 38.6L903.0 40.1Z M659.8 53.6L658.2 53.8L649.1 53.4L648.4 52.2L643.3 51.5L642.9 50.0L645.8 49.4L645.7 47.8L651.2 45.5L648.6 45.1L655.3 42.7L654.5 41.4L660.7 40.0L669.9 38.2L679.2 37.7L683.9 36.6L689.3 36.3L691.3 37.4L689.4 38.2L679.5 39.6L671.1 40.9L662.4 43.6L658.3 46.3L653.9 49.0L654.5 51.3L659.8 53.6Z M797.1 36.2L797.9 37.6L800.4 36.9L808.5 36.9L814.8 38.3L817.0 39.3L816.3 40.8L813.3 41.6L806.0 43.1L803.9 43.9L807.3 44.3L811.4 45.0L813.9 44.5L815.4 46.3L816.6 45.6L821.0 45.1L829.9 45.6L830.6 46.9L842.2 47.3L842.4 45.2L848.3 45.7L852.7 45.7L857.2 47.1L858.5 48.9L856.8 50.1L860.3 52.2L864.7 53.4L867.4 50.5L871.8 51.7L876.6 51.0L881.9 51.8L884.0 51.0L888.5 51.4L886.5 48.8L890.2 47.6L915.3 49.4L917.6 51.1L924.9 53.2L936.1 52.7L941.7 53.1L944.0 54.3L943.6 56.3L947.1 57.1L950.8 56.5L955.7 56.5L960.9 57.0L966.2 56.7L971.0 59.2L974.5 58.3L972.2 56.5L973.5 55.3L982.3 56.1L988.1 55.9L996.1 57.2L1000.0 58.4L1000.0 69.5L996.4 70.7L992.8 70.5L995.3 72.0L997.0 74.3L998.3 75.0L998.6 76.2L992.7 76.3L984.9 78.4L982.4 78.7L978.2 80.7L974.2 82.4L973.1 83.7L969.2 81.7L961.9 83.9L960.7 82.9L958.0 84.1L954.3 83.7L953.4 85.5L950.0 88.2L950.1 89.3L953.3 90.0L952.9 94.0L950.4 94.1L949.2 96.4L950.3 97.6L945.5 99.0L944.5 102.2L940.4 102.9L939.5 105.7L935.5 108.3L934.5 106.4L933.3 102.3L931.8 96.2L933.1 92.3L935.4 90.7L935.6 89.4L939.9 88.7L944.9 85.2L949.6 82.4L954.6 80.2L956.9 76.2L953.5 76.5L951.8 78.8L944.8 81.8L942.5 78.4L935.3 79.3L928.4 84.0L930.7 85.7L924.5 86.4L920.2 86.7L920.4 84.7L916.1 84.3L912.6 85.7L904.1 85.2L895.0 86.0L886.0 91.4L875.4 98.0L879.7 98.3L881.1 100.1L883.8 100.7L885.6 99.3L888.6 99.5L892.6 102.5L892.7 104.9L890.5 107.7L890.3 111.0L889.1 115.4L884.9 119.4L883.9 121.4L880.2 124.6L876.4 127.8L874.6 129.4L870.9 131.1L869.2 131.1L867.4 129.8L863.7 131.8L862.9 130.8L864.3 130.8L864.7 127.5L864.0 125.1L866.3 124.1L869.7 124.6L871.6 121.9L872.5 118.9L873.6 117.8L875.1 115.3L870.5 116.2L868.1 117.3L863.9 117.2L862.7 114.6L859.4 112.7L854.6 111.8L853.6 109.1L852.6 107.4L851.6 106.2L849.9 103.4L847.4 102.3L843.3 101.5L839.6 101.6L836.1 102.1L833.8 103.5L835.3 104.1L835.4 105.7L833.8 106.5L831.3 109.5L831.4 110.7L827.4 112.5L824.1 111.4L820.8 111.7L819.3 110.7L817.7 110.4L813.6 112.4L809.9 112.8L807.4 113.5L803.9 113.1L801.3 113.1L799.6 111.7L796.9 110.3L794.1 110.0L790.6 110.3L788.0 110.9L784.0 109.7L783.5 107.6L780.2 106.9L777.7 106.6L774.6 105.4L771.7 108.3L772.9 109.9L770.2 111.9L766.2 111.2L763.4 111.1L761.5 109.8L758.6 109.7L756.2 108.9L752.0 110.2L746.7 112.6L743.8 113.1L742.7 113.3L741.2 111.6L737.6 112.0L736.4 110.8L734.5 110.2L733.2 108.6L731.6 108.1L727.6 108.9L723.8 107.3L722.3 108.7L716.1 101.7L712.6 99.5L713.6 98.6L706.6 101.3L704.0 101.4L704.2 99.9L700.6 99.0L697.7 99.6L696.8 96.8L691.9 96.2L689.4 97.3L682.4 98.3L681.1 99.0L670.7 100.0L669.4 100.9L671.4 102.8L668.7 103.6L666.6 105.7L671.1 107.6L670.4 108.9L666.5 108.8L662.1 108.2L657.7 108.2L654.8 109.4L651.5 108.3L645.4 106.3L641.0 106.4L635.3 109.4L634.9 111.5L632.1 109.8L629.9 112.9L629.1 115.6L631.4 117.5L633.5 117.4L635.3 119.2L635.0 120.7L636.4 121.1L635.1 122.8L632.4 123.2L629.7 126.1L632.2 128.7L631.9 130.6L635.0 133.9L633.3 135.0L631.6 135.5L629.7 133.8L627.2 133.1L626.3 131.9L623.7 131.4L622.0 131.8L617.8 129.9L613.7 129.5L611.3 129.0L607.4 127.0L604.3 126.0L601.9 124.3L603.9 123.9L606.2 121.6L604.6 120.5L608.7 119.3L606.2 119.2L606.3 117.9L607.7 117.2L610.4 116.9L610.2 114.5L611.3 113.0L607.2 111.3L605.6 111.3L603.9 110.0L601.7 110.5L598.2 109.5L597.3 107.8L595.1 107.6L595.5 106.2L593.8 104.6L590.9 104.9L589.3 105.4L588.3 105.3L587.6 103.5L587.5 102.3L589.7 102.4L590.8 101.8L588.1 100.6L587.2 99.6L585.4 97.7L585.8 95.7L583.0 95.0L581.6 95.4L578.3 94.0L577.4 92.3L577.1 91.0L575.8 90.3L577.0 89.5L576.2 86.9L578.1 85.3L580.9 83.3L578.0 81.9L583.9 78.4L586.5 76.8L587.5 75.4L583.4 73.5L584.6 71.7L582.1 69.6L583.9 67.2L580.7 64.0L583.3 61.9L579.0 60.1L579.4 58.2L581.7 57.9L586.4 56.8L589.3 55.8L593.8 57.5L601.4 58.2L611.9 61.3L614.1 62.6L614.2 64.5L611.2 65.9L606.6 66.7L594.2 64.6L592.2 64.9L596.7 66.9L596.9 68.2L597.1 71.1L600.6 71.9L602.8 72.6L603.2 71.3L601.5 70.1L603.3 69.0L610.0 70.8L612.3 70.1L610.5 68.1L616.9 65.3L619.5 65.5L622.1 66.5L623.7 64.6L621.4 62.9L622.7 61.2L620.7 59.5L628.5 60.4L630.1 62.0L626.5 62.3L626.6 63.9L628.7 64.8L633.0 64.2L633.7 62.4L639.5 61.1L649.2 58.7L651.3 58.9L648.6 60.6L652.0 60.8L654.0 59.9L659.2 59.8L663.3 58.7L666.5 60.3L669.7 58.5L666.8 56.9L668.2 56.0L676.4 56.8L680.2 57.7L690.3 60.9L692.2 59.4L689.3 57.9L685.9 57.1L686.8 55.8L685.3 53.6L690.4 50.2L692.2 47.7L694.3 47.1L701.6 47.8L702.2 49.4L699.6 51.6L701.3 52.5L702.2 54.5L701.6 58.3L704.6 60.0L703.4 61.8L698.0 65.8L701.2 66.2L702.3 65.2L705.3 64.5L706.1 63.1L708.5 61.8L706.9 60.2L708.2 58.4L705.1 58.1L704.4 56.6L706.7 53.8L703.1 51.5L708.0 49.7L707.4 47.7L708.8 47.6L710.2 49.2L709.1 51.8L712.1 52.4L710.8 50.3L715.5 49.3L721.3 49.1L726.4 50.7L723.9 48.4L723.6 45.4L728.5 44.9L735.2 45.0L741.2 44.6L738.9 43.2L742.1 41.3L745.3 41.3L750.7 39.9L758.1 39.5L766.3 38.5L768.6 39.1L774.8 37.6L779.9 37.7L780.7 36.5L783.3 35.3L789.9 34.2L794.6 35.1L790.8 35.8L797.1 36.2Z M791.9 32.5L776.2 33.6L781.3 29.9L783.6 29.6L785.7 29.8L792.7 31.4L791.9 32.5Z M642.0 26.3L638.3 26.6L635.8 26.8L632.2 27.7L629.2 27.1L630.8 26.2L624.6 26.1L630.0 25.6L634.2 25.6L636.4 25.7L639.0 25.2L643.1 25.8L642.0 26.3Z M777.6 30.9L771.5 31.2L763.8 30.4L759.2 29.4L757.1 27.4L753.3 26.8L760.5 24.9L766.5 24.3L771.9 25.7L778.3 28.4L777.6 30.9Z M584.5 253.2L585.6 254.7L585.4 256.4L583.2 256.5L582.3 258.1L580.6 257.9L580.9 256.4L581.4 254.5L582.8 254.0L584.5 253.2Z M475.6 174.7L475.5 173.2L475.9 178.1L466.8 178.0L466.8 185.1L464.2 185.3L463.6 186.7L464.1 190.8L453.2 190.7L452.6 191.7L452.7 190.5L459.0 190.3L459.4 189.3L460.5 188.0L461.4 184.2L465.3 181.2L466.6 177.7L468.4 175.3L470.7 175.0L471.7 175.4L473.0 175.4L475.6 174.7Z M618.8 204.6L618.5 203.4L617.4 201.5L616.0 200.5L614.5 198.1L613.7 195.9L611.8 194.0L610.6 193.5L608.7 190.9L608.4 188.9L608.5 187.3L606.9 184.2L605.6 183.1L604.1 182.5L603.2 180.9L602.6 178.9L600.7 176.2L599.0 174.0L597.6 172.0L596.2 172.1L596.6 170.5L597.1 168.5L600.2 168.9L601.4 168.0L602.1 167.0L604.2 166.7L604.6 165.7L605.6 165.3L602.8 162.5L608.3 161.1L612.2 161.4L616.4 163.4L624.2 168.9L629.4 169.2L631.8 169.4L632.5 170.8L634.5 170.7L635.6 173.1L636.9 173.7L637.4 174.7L639.3 175.9L639.5 177.0L639.6 178.9L640.7 180.6L642.0 181.8L643.3 182.7L644.4 186.1L652.8 187.5L654.6 188.9L652.8 194.4L644.4 197.2L636.4 198.3L633.8 199.5L631.9 202.5L630.6 202.9L628.8 202.1L626.1 201.9L622.4 201.6L620.5 201.2L619.8 202.5L620.1 203.7L618.8 204.6Z M594.3 223.7L594.0 222.3L593.7 221.3L592.2 220.2L591.9 218.2L592.2 216.2L591.0 216.0L589.1 216.7L590.0 219.2L588.5 220.7L587.1 222.7L585.7 223.0L583.3 221.4L582.3 222.0L580.6 223.3L577.7 223.9L575.3 223.2L574.3 223.7L572.1 221.8L569.6 221.5L568.9 222.7L568.2 225.2L567.2 225.8L566.1 225.9L565.0 224.3L565.4 223.1L565.4 222.0L563.8 220.2L563.5 219.0L562.5 217.6L562.5 215.9L561.9 214.9L560.9 215.0L561.2 214.0L561.9 212.9L561.6 211.7L562.0 210.2L562.7 208.5L564.0 206.4L566.4 206.6L566.2 195.6L566.2 194.4L569.4 194.4L569.4 188.9L580.6 188.9L591.4 188.9L602.4 188.9L603.3 191.6L603.1 195.0L604.1 198.3L605.2 199.0L606.7 200.0L605.3 201.6L603.2 202.0L602.1 204.7L600.9 208.8L601.2 209.9L600.8 212.3L599.6 215.1L597.9 216.4L596.8 218.6L596.5 219.7L595.2 220.5L594.3 223.4Z M594.3 223.7L594.4 225.9L592.5 226.8L591.5 228.4L593.2 228.6L594.7 229.9L595.1 231.0L596.4 231.7L598.1 234.7L596.2 236.5L594.5 238.2L592.7 239.5L590.8 239.5L588.6 240.1L586.8 239.5L585.6 240.3L583.2 238.4L582.5 237.2L581.0 237.8L579.7 237.6L577.7 237.8L576.0 235.5L573.5 233.5L572.8 231.8L571.7 230.6L569.8 229.2L568.2 227.1L566.4 226.1L568.2 225.2L568.9 222.7L569.6 221.5L571.6 221.1L573.5 223.5L575.3 223.2L577.3 223.3L580.5 223.9L582.0 222.8L583.3 221.4L585.7 223.0L587.1 222.7L588.5 220.7L590.0 219.2L589.8 217.6L590.8 216.6L592.2 216.2L591.9 218.2L592.2 220.2L593.7 221.3L594.0 222.3L594.0 223.7Z M453.6 212.2L452.4 210.1L451.0 209.1L452.3 208.6L453.6 206.6L454.3 205.2L456.6 204.5L458.0 203.9L459.5 203.9L460.8 204.7L462.7 205.4L464.4 207.5L466.2 209.4L466.3 211.1L466.9 212.7L467.9 213.5L468.1 214.6L467.6 215.6L466.1 215.4L463.3 215.1L461.9 215.0L456.8 214.9L455.1 215.1L453.7 215.6L453.2 213.5L455.7 213.5L456.9 213.1L457.9 212.5L459.1 213.1L460.3 213.1L461.5 212.5L460.1 212.2L458.1 211.5L456.6 212.2L453.6 212.2Z M950.3 279.1L951.1 280.1L949.2 280.1L948.1 278.3L949.8 279.0Z M946.8 277.4L945.7 277.5L944.0 277.2L943.6 275.7L945.5 276.1L946.8 277.4Z M949.1 276.7L946.6 274.8L946.1 273.1L948.0 275.3L949.1 276.7Z M944.1 273.2L942.0 272.5L940.5 271.5L939.5 270.6L941.2 271.0L943.4 272.3Z M937.6 270.4L935.8 269.9L934.7 268.8L936.5 269.5L937.6 270.4Z M468.2 231.2L465.5 229.8L464.0 228.3L463.5 227.3L463.2 225.3L464.7 224.0L465.5 222.7L466.9 222.1L469.1 222.1L469.9 223.1L470.5 224.3L470.8 225.8L470.8 226.8L470.3 227.9L469.0 229.5L468.2 231.2Z M256.1 212.8L254.2 213.4L253.2 213.2L252.1 212.6L250.5 212.4L249.8 211.4L250.8 210.7L251.8 209.9L253.2 210.7L254.2 211.5L255.4 211.2L256.1 212.8Z M635.9 223.7L634.7 225.5L632.7 227.8L630.4 227.8L621.3 224.5L620.3 223.5L619.2 222.2L618.2 220.6L618.8 219.6L619.8 218.2L620.8 218.7L621.3 219.8L622.5 221.0L623.9 221.0L626.5 220.3L629.6 220.0L632.0 219.1L633.4 218.9L634.4 218.4L636.0 218.3L635.9 219.5L635.9 222.3L635.9 223.7Z M638.1 217.8L639.6 217.6L640.9 216.6L642.0 216.6L641.8 219.0L641.8 220.4L641.2 221.4L640.4 224.4L639.1 227.6L637.4 231.1L635.0 235.2L632.6 238.3L629.3 242.1L626.6 244.3L622.4 247.1L619.8 249.2L616.8 252.6L616.1 254.0L613.9 252.4L613.8 242.3L616.3 239.1L618.8 238.2L621.3 236.2L624.9 236.1L632.7 227.8L634.7 225.5L635.9 223.7L635.9 222.3L635.9 219.5L636.0 218.3L638.1 217.8Z M558.0 123.8L559.7 124.5L559.9 125.6L561.5 126.4L563.1 126.2L562.3 127.8L562.5 128.8L563.9 130.0L562.8 130.8L562.6 132.1L560.9 132.5L559.9 132.7L560.5 131.4L559.1 130.8L557.8 129.8L556.9 130.9L555.4 130.3L554.1 129.6L554.4 127.7L553.1 126.6L553.8 125.4L552.8 125.4L553.9 124.3L552.3 122.5L554.4 121.7L556.2 121.9L557.7 123.0Z M341.3 233.4L344.6 234.0L347.1 233.3L350.1 234.0L348.7 236.4L348.9 238.3L350.0 239.9L349.5 241.1L349.3 242.4L348.5 243.6L347.0 243.0L345.6 243.3L344.5 243.0L344.7 244.4L342.9 244.7L341.2 242.3L340.9 240.7L338.8 238.7L339.3 237.3L340.8 235.9L341.3 233.4Z M552.4 112.5L553.7 112.3L555.1 113.3L556.7 112.7L558.0 113.0L560.0 112.6L562.7 113.7L561.3 115.5L557.8 114.9L556.2 115.8L554.9 116.1L553.3 116.4L552.2 116.4L549.6 117.3L548.6 117.0L547.2 116.3L547.1 115.0L548.7 114.4L549.7 114.2L550.5 113.1L551.5 112.5Z M538.4 120.8L540.6 121.0L542.0 120.4L544.5 120.3L545.5 119.9L543.8 121.6L543.5 122.7L542.6 123.7L541.5 123.7L540.5 123.2L538.1 123.6L538.1 122.2L538.4 120.8Z M561.6 67.4L558.9 69.4L559.4 71.1L554.9 73.3L549.6 75.7L547.6 79.6L549.5 81.6L552.2 83.1L549.6 86.2L546.7 86.9L545.7 91.6L544.1 94.2L540.7 93.9L539.2 96.1L536.0 96.2L535.1 93.6L532.7 90.4L530.6 86.5L531.9 84.9L534.2 83.0L535.1 79.7L533.3 78.3L533.1 74.6L534.9 72.0L537.7 72.1L538.7 71.0L537.7 70.0L542.0 66.1L544.7 63.0L546.6 61.1L549.2 61.1L550.0 59.5L555.2 60.0L555.6 58.2L557.3 58.0L561.1 59.4L565.4 61.3L565.5 65.6L566.4 66.6L561.6 67.4Z M589.1 324.3L588.5 325.5L586.9 325.8L585.2 324.3L585.2 323.3L586.0 322.3L587.0 321.3L588.4 321.8L588.8 323.0L589.1 324.3Z M607.8 157.3L602.3 160.2L599.2 159.1L599.5 157.6L600.2 156.0L601.7 155.0L601.2 153.9L600.0 153.8L599.7 151.6L600.4 150.5L601.9 149.3L602.1 147.7L606.0 147.5L607.5 148.0L609.8 148.0L613.0 147.0L614.5 147.0L617.6 146.6L616.2 148.3L614.7 149.0L615.0 151.0L613.9 154.4L607.8 157.3Z M540.3 214.3L540.5 213.0L538.8 212.9L538.8 211.1L537.6 210.1L538.8 206.4L542.4 203.8L542.5 200.2L543.6 194.6L544.2 193.4L543.0 192.4L541.9 190.8L541.3 186.5L544.1 185.0L555.1 190.3L566.2 195.6L566.4 206.6L564.0 206.4L562.7 208.5L562.0 210.2L561.6 211.7L561.9 212.9L561.2 214.0L560.9 215.0L561.9 214.9L562.5 215.9L562.5 217.6L563.5 218.4L561.8 219.5L560.3 220.6L558.3 223.7L555.7 225.0L553.0 224.8L552.5 226.0L551.1 227.0L549.9 228.1L546.4 229.1L545.3 228.5L542.4 229.4L542.0 226.7L541.6 225.6L540.4 225.1L538.8 223.5L539.4 222.2L540.6 222.4L543.0 222.3L541.5 219.7L541.6 217.9L541.4 216.1L540.3 214.3Z M505.2 232.9L502.9 233.5L501.6 230.8L501.4 229.4L502.0 226.9L501.3 225.9L501.0 223.7L501.0 221.7L499.9 220.3L502.5 219.5L502.1 220.9L504.0 222.7L504.1 224.1L504.5 231.0L505.2 232.9Z M785.0 216.1L782.5 214.9L780.1 214.9L780.5 212.7L778.0 212.8L777.8 215.8L776.3 219.9L775.4 222.3L775.6 224.3L777.4 224.4L778.6 227.0L779.1 229.4L780.6 231.0L782.3 231.3L783.7 232.7L782.8 233.9L781.0 234.2L780.8 232.8L778.5 231.5L776.9 231.0L776.4 229.6L775.0 228.0L773.6 226.7L773.2 228.3L772.6 226.8L772.9 225.1L773.8 222.4L775.1 219.6L776.6 217.0L775.5 214.4L775.6 213.1L775.3 211.6L773.4 209.4L772.8 208.0L774.7 205.1L773.6 203.2L771.8 201.2L770.5 198.8L771.7 198.3L772.9 195.3L774.9 195.1L776.5 193.9L778.1 193.3L779.3 194.1L779.5 195.8L781.3 195.9L780.7 198.9L780.7 201.4L783.6 199.7L786.1 200.1L786.7 199.1L788.8 199.3L790.9 201.6L791.1 204.3L793.3 206.7L793.2 209.1L792.3 210.4L789.7 210.0L786.1 210.5L784.3 212.8L785.0 216.1Z M697.3 138.2L696.2 139.1L693.2 138.6L693.0 140.2L696.0 140.0L699.4 140.9L704.7 140.5L705.4 143.0L708.0 143.4L707.9 144.5L708.3 146.1L705.4 146.1L703.5 145.8L701.8 147.1L700.5 147.4L698.5 147.0L698.7 144.7L698.2 143.7L696.7 143.1L695.5 144.1L695.2 145.2L693.1 145.5L692.2 146.8L689.3 147.2L690.0 144.0L689.4 141.9L687.3 141.3L688.1 140.1L690.4 140.2L691.7 138.6L692.6 136.9L696.3 136.2L695.7 137.5L697.3 138.2Z M670.0 151.0L669.8 148.6L667.7 148.5L664.5 146.1L662.3 145.8L659.3 144.4L657.3 144.1L656.1 144.6L654.2 144.5L652.2 146.1L649.8 146.7L649.3 144.7L649.7 141.8L647.5 140.9L648.2 139.0L646.4 138.8L647.0 136.5L649.6 137.1L652.0 136.2L650.0 134.6L649.2 133.0L647.0 133.7L646.7 135.7L645.8 133.9L647.1 133.0L650.2 132.4L652.1 133.2L654.0 135.4L655.5 135.3L658.6 135.2L658.1 133.8L660.5 132.9L662.9 131.2L666.6 132.7L666.9 134.9L668.0 135.5L671.0 135.4L673.3 138.7L676.4 140.7L678.3 142.0L681.2 143.3L684.9 144.5L684.8 146.2L682.6 145.4L682.2 146.4L679.9 146.9L679.3 149.1L677.7 150.0L675.5 150.4L675.0 151.7L672.9 152.0L670.0 151.0Z M847.1 274.7L849.9 273.4L851.8 273.3L853.7 273.3L852.7 274.1L849.8 275.3L847.5 276.1L847.1 274.7Z M328.7 220.1L330.3 219.8L330.7 221.9L328.4 222.2L328.7 221.2L328.7 220.1Z M526.3 165.8L525.2 160.8L523.4 159.7L521.1 157.4L520.9 155.3L522.6 153.7L523.3 151.4L522.8 148.8L523.4 147.4L526.4 146.3L528.4 146.6L528.3 148.0L530.6 147.0L529.4 148.9L529.4 150.1L530.4 150.8L530.0 153.2L528.2 154.6L528.7 156.2L530.2 156.2L530.9 157.5L531.9 158.0L531.8 160.1L530.4 160.9L527.6 162.8L527.9 164.0L527.7 165.2L526.3 165.8Z M602.5 135.2L606.5 136.3L609.8 135.8L612.1 136.1L615.4 134.6L618.4 134.5L621.1 135.9L621.3 138.2L623.3 138.9L624.4 139.7L622.5 140.5L623.4 143.7L624.4 146.7L623.0 147.2L618.8 146.2L617.6 146.6L614.5 147.0L613.0 147.0L609.8 148.0L607.5 148.0L606.0 147.5L603.0 148.3L601.9 149.3L600.4 150.5L599.4 149.2L600.4 148.2L598.8 148.4L596.4 147.8L594.5 149.4L590.3 149.7L588.1 148.2L585.1 148.1L584.4 149.3L582.5 149.6L579.8 148.1L576.8 148.2L575.1 145.4L573.1 143.9L574.5 141.7L572.7 140.4L575.8 137.7L580.1 137.6L581.2 135.5L586.5 135.9L589.9 134.1L593.1 133.3L597.7 133.2L602.5 135.2Z M575.5 137.0L573.2 138.5L572.3 137.2L573.9 134.5L572.5 133.8L575.4 132.9L577.8 133.3L578.1 134.4L580.5 135.3L576.7 136.1L575.5 137.0Z M838.3 182.2L836.6 186.7L835.4 189.0L833.9 186.6L833.6 184.6L835.3 181.8L837.5 179.7L838.8 180.6L838.3 182.2Z M594.2 252.6L604.7 258.6L604.9 260.2L608.9 263.0L607.6 266.4L607.8 268.0L609.6 269.0L608.9 271.4L608.9 273.6L609.8 275.3L611.0 278.1L612.0 278.7L609.8 280.3L606.7 281.3L605.1 281.3L604.1 282.1L602.2 282.2L598.1 281.8L596.0 282.0L595.2 278.2L594.3 276.9L591.0 275.6L589.4 274.8L587.7 274.3L586.5 273.9L585.4 273.2L583.9 269.7L582.3 268.1L581.7 266.5L582.0 265.1L581.5 262.5L582.6 262.4L583.7 261.4L584.7 259.9L585.4 258.4L584.6 256.7L585.6 254.7L584.5 253.2L585.5 252.8L588.5 252.9L594.2 252.6Z M588.5 252.9L585.5 252.8L584.5 253.2L582.8 254.0L582.2 251.6L582.8 250.6L583.0 248.3L583.6 247.0L584.6 245.6L585.7 244.9L586.6 243.9L585.5 243.5L585.6 240.3L586.8 239.5L588.6 240.1L590.8 239.5L592.7 239.5L594.5 238.2L595.8 240.1L596.1 241.5L597.3 244.7L596.3 246.7L594.9 248.6L594.1 249.7L594.2 252.6L588.5 252.9Z M588.3 105.3L589.3 105.4L590.9 104.9L593.8 104.6L595.5 106.2L595.1 107.6L597.3 107.8L598.3 109.0L601.7 110.5L603.9 110.0L605.6 111.3L607.2 111.3L611.3 112.2L610.2 114.5L610.8 116.0L607.7 117.2L606.3 117.9L606.2 119.2L604.0 119.4L602.1 120.3L599.5 120.4L597.1 121.5L597.3 123.2L598.6 123.9L601.5 123.7L600.9 124.7L597.9 125.2L594.1 126.8L592.6 126.2L593.2 124.9L590.2 124.1L593.3 122.6L588.2 121.3L588.0 120.3L585.4 120.6L584.4 122.1L582.2 124.2L581.0 123.7L579.7 124.2L578.4 123.6L579.6 122.4L580.2 121.0L582.7 121.3L583.1 120.3L582.1 119.6L581.7 118.5L580.7 118.0L579.6 116.3L578.5 116.2L576.5 115.4L574.6 115.6L572.8 116.1L570.0 117.0L567.8 116.7L566.0 116.7L564.3 116.4L563.1 117.0L561.3 115.5L561.9 114.4L563.3 113.8L562.6 112.6L565.1 110.3L566.5 109.9L565.4 106.7L566.7 106.6L568.2 105.9L570.4 105.8L573.2 106.0L576.3 106.7L578.4 106.7L579.5 107.1L580.5 106.7L583.8 107.2L584.9 107.4L585.1 106.0L588.3 105.3Z M339.9 333.9L341.7 333.6L344.5 335.8L345.6 335.7L348.4 337.5L350.6 339.0L352.2 340.9L351.0 342.2L351.7 343.8L350.5 345.5L347.4 347.1L345.3 346.5L343.8 346.8L341.3 345.6L339.4 345.7L337.7 344.2L337.9 342.4L338.5 339.0L339.2 336.2L339.9 333.9Z M67.9 197.0L66.8 197.1L66.5 195.3L66.9 194.0L68.3 194.2L69.3 194.8L70.0 195.8L68.8 196.6Z M66.4 192.7L65.0 192.3L66.0 191.9Z M64.6 191.2L63.0 191.4L64.6 191.2Z M62.1 190.8L60.8 190.8L61.0 189.7L62.1 190.8Z M57.4 188.9L56.1 188.7L57.3 188.3Z M236.6 112.8L237.1 114.3L239.9 115.0L242.8 115.4L245.4 116.3L247.7 115.9L251.1 116.6L254.5 115.8L257.1 116.8L259.8 117.9L262.1 118.8L264.2 119.7L265.2 120.7L266.3 120.8L267.0 121.9L268.1 122.2L270.7 124.0L271.3 126.6L271.8 129.0L271.0 130.6L269.7 132.1L269.1 133.1L270.3 134.2L274.2 132.8L277.1 132.3L280.7 130.9L280.5 129.8L281.3 128.8L284.1 128.8L286.6 128.8L287.5 127.7L290.8 125.5L292.0 125.0L296.3 125.0L301.4 125.0L302.5 124.2L303.7 123.7L304.7 122.5L305.6 120.3L307.7 118.2L310.5 118.5L311.7 119.3L311.7 123.0L313.5 124.6L311.0 126.9L308.2 127.8L305.2 128.7L303.8 130.3L303.3 132.4L304.2 133.9L305.3 133.9L305.0 132.9L305.7 134.3L303.8 134.8L302.4 134.7L300.4 135.2L299.2 135.4L297.6 135.5L295.2 136.3L299.3 135.8L296.3 137.1L294.5 137.1L293.9 139.7L291.9 141.8L290.2 140.3L290.8 141.8L291.5 143.3L290.6 144.4L289.1 146.6L289.7 144.6L288.2 143.6L287.9 141.2L287.4 142.5L288.0 144.2L286.1 143.8L288.1 144.7L288.2 147.3L289.3 148.5L289.6 151.2L287.9 153.3L285.0 154.1L283.2 155.8L281.8 155.9L280.4 157.0L276.9 159.7L275.4 161.0L274.1 162.7L273.6 164.6L274.1 166.6L275.1 168.9L276.3 170.9L276.3 172.1L277.6 175.3L277.5 177.2L277.4 178.3L276.7 180.0L274.5 180.0L274.1 178.8L273.0 178.1L271.6 175.7L270.3 173.6L269.8 172.5L270.4 170.7L269.6 169.2L267.5 166.8L266.4 166.4L263.6 167.7L261.7 166.2L260.0 165.6L256.9 165.9L254.4 165.6L252.3 165.8L251.1 166.2L251.6 168.1L250.6 168.6L249.6 169.1L247.6 169.0L245.5 167.6L243.1 167.9L241.0 167.3L239.3 167.5L237.0 168.1L234.4 170.2L231.7 171.4L230.2 172.7L229.5 173.9L229.5 175.9L229.6 177.2L229.1 178.2L227.1 177.6L224.9 176.7L224.2 175.4L223.6 173.5L221.9 171.9L221.0 170.3L219.6 168.4L217.6 167.3L215.3 167.3L213.6 169.5L211.3 168.7L209.8 167.9L209.2 166.3L208.2 164.9L206.6 163.7L205.2 162.8L204.1 161.8L199.3 161.8L199.3 162.9L197.1 162.9L191.6 163.0L185.3 161.0L181.1 159.7L177.8 159.4L174.6 159.6L174.2 158.2L172.4 156.6L171.1 156.3L169.2 155.3L168.2 154.6L165.6 154.3L164.6 152.3L161.9 149.6L159.6 145.7L158.5 144.1L156.3 141.8L155.9 139.5L154.4 138.0L155.1 135.7L155.0 133.3L154.1 131.2L155.2 128.6L155.5 126.1L155.8 123.5L155.3 119.8L154.5 117.4L153.6 116.2L158.0 116.6L159.5 119.2L159.7 116.2L158.8 113.9L166.7 113.9L174.9 113.9L177.6 113.9L186.1 113.9L194.3 113.9L202.6 113.9L211.0 113.9L220.4 113.9L229.9 113.9L235.7 113.9L235.7 112.8Z M75.0 91.3L72.2 92.4L70.8 91.7L70.4 90.4L72.9 89.4L74.4 89.0L76.2 89.2L77.4 90.0L75.0 91.3Z M40.1 83.6L38.4 84.0L36.5 83.5L34.8 82.7L37.6 82.3L39.8 82.5L40.1 83.6Z M23.0 72.8L24.7 73.4L26.4 73.1L28.7 73.8L31.4 74.2L29.1 75.1L27.0 74.5L25.9 74.0L23.5 74.1L23.0 72.8Z M69.3 52.4L71.3 53.6L72.5 53.1L77.2 53.3L81.3 54.4L84.1 54.1L90.0 55.0L95.3 55.2L97.4 55.6L101.1 55.1L105.4 56.0L108.4 56.4L108.4 66.7L108.3 82.5L111.1 82.6L113.8 83.3L115.7 84.5L118.2 86.4L120.9 84.8L123.7 83.9L125.2 85.4L127.0 86.5L129.6 87.7L131.3 89.7L134.1 92.9L138.9 94.7L138.9 96.4L137.4 97.8L135.9 96.7L133.4 95.8L132.6 93.4L129.1 91.2L127.6 88.5L124.9 88.4L120.5 88.3L117.2 87.5L111.5 84.6L108.8 84.1L104.0 83.1L100.1 83.3L94.7 82.1L91.3 80.9L88.3 81.5L88.8 83.4L87.3 83.6L84.1 84.2L81.6 85.1L78.6 85.7L78.2 84.0L79.4 81.3L82.4 80.5L78.1 81.3L76.2 83.2L72.2 85.1L74.2 86.5L71.6 88.5L68.6 89.6L65.8 90.5L65.1 91.7L60.8 93.2L59.9 94.5L56.7 95.6L54.8 95.4L52.2 96.2L49.3 97.2L47.0 98.1L42.3 98.9L44.9 97.1L47.6 96.3L50.5 94.7L54.0 94.4L55.4 93.3L59.2 91.6L61.9 90.1L62.4 88.0L63.8 86.3L60.6 87.2L58.2 87.7L56.4 86.3L55.6 87.3L54.6 85.9L51.8 87.0L50.1 87.0L49.8 85.4L50.3 84.4L48.6 83.4L44.9 83.9L42.6 82.6L40.7 81.9L40.7 80.4L38.6 79.2L39.6 77.6L41.9 76.0L42.9 74.6L45.1 74.4L47.0 74.8L49.3 73.5L51.3 73.7L53.4 72.9L52.9 71.6L51.3 71.1L53.4 70.0L51.7 70.1L48.7 70.7L45.7 70.7L41.8 71.0L37.7 70.3L36.5 69.2L33.0 67.6L36.9 66.4L43.1 65.1L45.4 65.1L45.0 66.5L50.9 66.3L48.6 64.6L45.2 63.6L43.2 62.2L40.6 61.0L36.8 60.1L38.3 58.7L43.2 58.6L46.8 57.3L47.4 55.9L50.3 54.6L53.0 54.3L58.2 53.1L60.8 53.3L65.1 51.8L69.3 52.4Z M684.8 146.2L684.9 144.5L681.2 143.3L678.3 142.0L676.4 140.7L673.3 138.7L671.9 135.9L668.0 135.5L666.9 134.9L666.6 132.7L662.9 131.2L660.5 132.9L658.1 133.8L658.6 135.2L655.5 135.3L655.4 125.0L662.5 123.4L667.3 125.6L669.6 126.7L672.3 129.2L675.5 128.7L680.3 128.5L683.6 130.6L683.4 133.3L684.8 133.4L685.3 135.6L688.8 135.7L689.6 137.0L690.6 137.0L691.9 135.0L695.5 133.1L697.1 132.6L695.6 134.7L697.7 135.7L699.6 135.0L702.9 136.5L699.4 138.5L697.3 138.2L696.1 138.3L696.3 136.2L692.6 136.9L691.7 138.6L690.4 140.2L688.1 140.1L687.3 141.3L689.4 141.9L690.0 144.0L688.4 146.8L686.3 146.2L684.8 146.2Z M301.9 217.3L300.1 218.3L301.1 219.5L301.0 221.0L299.8 222.6L300.8 224.8L302.0 224.6L302.7 222.6L301.8 221.6L301.7 219.5L305.1 218.4L304.7 217.1L305.7 216.2L306.7 218.2L308.7 218.2L310.5 219.8L313.1 220.7L316.0 220.4L317.6 221.7L319.7 222.0L321.3 221.1L324.8 220.3L328.1 220.2L325.7 221.1L326.7 222.4L328.9 222.6L331.0 223.9L331.5 226.2L332.9 226.1L334.0 226.8L331.8 228.4L331.6 229.4L332.5 230.4L330.1 231.4L330.2 232.7L331.3 235.6L330.6 237.4L327.5 238.4L325.5 238.9L322.5 238.8L320.5 238.5L321.2 239.5L321.1 241.3L321.5 243.1L323.8 243.3L322.0 244.7L321.7 245.9L320.5 246.3L318.5 247.0L315.8 248.0L314.2 246.5L313.4 243.7L311.6 242.2L313.0 240.8L312.2 239.3L311.6 237.5L311.8 235.5L312.9 233.1L310.4 232.9L308.4 232.8L307.3 233.1L305.3 230.7L303.7 230.3L300.1 230.6L299.4 229.6L299.0 227.8L298.8 226.7L297.8 224.8L296.4 224.6L297.1 223.0L297.5 221.0L298.3 219.9L299.4 219.1L300.1 217.8L301.9 217.3Z M800.1 190.1L796.4 192.5L794.1 195.1L793.5 197.1L795.6 200.0L798.2 203.6L800.7 205.3L802.4 207.6L803.7 212.7L803.3 217.6L801.0 219.4L797.8 221.2L795.6 223.5L792.1 226.1L791.1 224.3L791.9 222.4L789.8 220.9L792.2 219.8L795.1 219.6L793.9 217.9L798.6 215.7L798.9 212.4L798.3 210.5L798.8 207.8L798.1 205.8L796.0 203.9L794.2 201.4L791.9 198.1L788.6 196.5L789.4 195.5L791.2 194.8L790.1 192.3L786.7 192.3L785.4 189.8L783.8 187.6L785.3 186.9L787.5 186.9L790.2 186.6L792.6 185.1L793.9 186.2L796.5 186.7L796.0 188.3L797.3 189.4L800.1 190.1Z M966.2 295.7L964.4 294.9L966.2 295.7Z M964.2 291.5L964.6 293.7L963.3 293.5L962.9 290.6L964.2 291.5Z M598.7 160.0L598.7 161.7L597.0 162.9L597.8 161.8L597.7 159.6L598.7 160.0Z M647.5 203.7L645.5 204.5L645.0 205.7L644.9 206.7L642.1 207.8L637.7 209.1L635.2 211.1L634.0 211.3L631.5 212.2L629.8 212.8L627.4 212.9L626.1 213.8L625.0 214.7L623.6 214.7L620.8 214.9L620.1 213.3L620.1 211.8L619.1 208.9L618.3 207.7L618.6 206.3L618.8 204.6L620.1 203.7L619.8 202.5L620.5 201.2L621.6 201.9L625.6 201.6L628.8 202.1L629.9 202.0L631.9 202.5L633.8 199.5L636.4 198.3L644.4 197.2L646.6 201.8L647.5 203.7Z M587.6 331.3L585.8 333.1L585.1 334.5L583.5 336.5L580.3 339.4L578.4 341.0L576.3 342.3L573.4 343.4L572.0 343.5L569.9 343.9L568.5 344.4L565.5 343.9L563.9 344.2L562.7 344.1L559.8 345.2L557.5 345.6L555.8 346.7L554.5 346.7L553.3 345.7L551.2 344.4L550.7 342.4L549.8 340.6L550.6 337.9L548.8 335.3L547.4 333.0L545.4 329.4L546.7 328.0L547.8 328.8L548.3 330.0L549.5 330.2L551.3 330.7L552.8 330.5L555.3 329.1L555.3 318.8L557.7 321.9L557.4 323.5L558.0 324.5L560.0 324.2L561.4 323.0L562.7 322.2L563.4 320.8L564.8 320.2L565.9 320.5L567.3 321.3L569.5 321.4L571.3 320.8L572.1 318.6L573.6 318.4L574.4 317.3L575.3 315.5L577.8 313.4L581.8 311.4L582.9 311.4L584.2 311.9L585.2 311.5L586.6 311.8L588.0 315.7L588.7 317.7L588.2 320.8L588.4 321.8L587.0 321.3L586.0 322.3L585.2 323.3L585.2 324.3L586.9 325.8L588.5 325.5L589.1 324.3L591.2 324.3L590.5 326.3L590.2 328.6L589.5 329.9L587.6 331.3Z M580.5 330.4L579.3 329.6L578.0 330.1L576.5 331.2L575.0 333.0L577.1 335.1L578.1 334.8L580.1 333.5L581.5 331.3L580.5 330.4Z M591.0 275.6L592.3 276.9L593.0 279.2L592.0 282.2L592.5 284.5L591.6 285.5L590.8 288.1L592.3 288.8L583.8 291.1L584.1 293.1L582.0 293.5L580.4 294.6L579.1 295.7L576.7 298.0L575.1 299.8L573.3 299.6L570.2 299.3L568.6 298.2L566.8 298.0L564.5 298.7L562.7 296.9L560.8 294.7L560.9 285.8L566.7 285.9L566.5 284.9L566.9 283.9L566.4 282.6L566.7 281.2L568.8 281.2L570.6 281.5L571.5 282.7L573.8 283.1L575.5 282.2L576.1 283.7L578.2 284.1L579.2 285.3L580.4 286.8L582.5 286.8L582.3 283.8L579.6 283.3L579.2 280.0L579.6 276.7L579.0 275.5L579.8 273.7L584.3 272.9L585.4 273.2L586.5 273.9L587.7 274.3L589.4 274.8L591.0 275.6Z M586.6 311.8L585.2 311.5L584.2 311.9L582.9 311.4L581.8 311.4L580.0 310.1L577.8 309.7L577.0 307.9L577.0 306.9L575.8 306.6L572.7 303.6L571.8 302.0L570.2 299.3L573.3 299.6L575.1 299.8L576.7 298.0L579.1 295.7L580.1 295.5L582.0 293.5L584.1 293.1L584.3 294.1L586.6 294.1L587.9 294.6L589.8 295.5L591.2 296.4L591.2 299.9L590.7 301.9L590.6 303.9L590.7 306.4L589.6 308.7L586.6 311.8Z" />
          </g>

          <!-- Highlighted Coffee-Producing Origins Landmass -->
          <g>

            <!-- Guatemala (GTM) -->
            <path id="country-highlight-0" d="M249.7 211.8L248.3 211.4L246.6 211.3L245.3 210.8L243.8 209.6L244.2 208.2L245.1 205.4L248.7 205.4L248.8 204.4L247.0 203.0L246.0 202.1L247.2 202.1L247.2 200.5L249.8 200.5L252.4 200.5L252.4 202.7L252.1 205.9L253.9 206.4L254.9 206.3L253.7 207.4L252.3 208.1L252.4 209.2L251.1 210.1L249.8 211.4Z" class="coffee-country-poly cursor-pointer transition-all duration-300 fill-accent/40 hover:fill-brand/60 stroke-accent/50 stroke-[0.75]" onclick="window.selectOrigin(0)" />

            <!-- Honduras (HND) -->
            <path id="country-highlight-1" d="M257.5 213.9L256.1 212.8L256.3 211.7L254.2 211.5L253.2 210.7L251.8 209.9L252.2 208.7L253.7 207.4L254.9 206.3L256.6 205.9L258.6 206.2L259.9 206.2L261.1 205.5L262.7 205.9L263.9 205.6L265.2 206.0L266.5 206.5L268.3 207.6L267.7 208.7L266.7 209.0L265.4 209.4L264.4 208.8L263.4 210.1L261.9 211.2L260.8 211.0L259.7 211.7L259.1 213.2L257.5 213.9Z" class="coffee-country-poly cursor-pointer transition-all duration-300 fill-accent/40 hover:fill-brand/60 stroke-accent/50 stroke-[0.75]" onclick="window.selectOrigin(1)" />

            <!-- Colombia (COL) -->
            <path id="country-highlight-2" d="M290.6 250.4L289.4 249.8L288.1 248.8L284.9 248.9L284.3 247.7L281.0 246.2L281.6 245.1L281.5 243.7L282.1 242.7L283.5 242.5L284.7 240.8L285.8 239.3L284.7 238.6L285.3 237.0L284.6 234.5L284.8 231.4L283.7 229.9L284.0 228.6L285.4 228.0L284.8 226.3L286.6 226.0L288.6 224.1L289.8 223.8L289.8 222.8L290.3 220.5L291.9 219.2L293.7 219.2L296.1 218.8L298.3 217.4L299.3 216.8L300.7 215.5L301.7 215.6L301.9 217.3L300.1 217.8L299.4 219.1L298.3 219.9L297.5 221.0L297.1 223.0L296.4 224.6L297.8 224.8L298.2 226.0L299.0 227.8L298.7 228.8L300.1 230.6L303.7 230.3L305.3 230.7L307.3 233.1L308.4 232.8L310.4 232.9L312.0 232.6L312.4 234.6L311.6 237.5L312.2 239.3L313.0 240.8L311.6 242.2L312.6 242.8L314.2 246.5L313.2 245.2L311.5 245.3L306.1 245.2L306.1 247.0L307.7 247.3L307.6 248.3L305.5 248.5L305.5 250.5L306.7 251.5L307.2 253.1L307.1 254.3L305.9 261.9L304.5 260.5L305.4 257.6L303.3 256.3L301.6 256.5L300.6 256.0L299.1 256.8L297.0 256.4L295.4 253.5L294.1 252.8L293.2 251.5L291.4 250.2Z" class="coffee-country-poly cursor-pointer transition-all duration-300 fill-accent/40 hover:fill-brand/60 stroke-accent/50 stroke-[0.75]" onclick="window.selectOrigin(2)" />

            <!-- Brazil (BRA) -->
            <path id="country-highlight-3" d="M339.9 333.9L343.6 330.1L346.8 327.4L348.6 326.3L351.0 324.8L351.0 322.6L349.6 321.0L348.3 321.5L348.8 319.9L349.2 318.3L349.2 316.7L348.2 316.2L347.1 316.7L346.1 316.5L345.8 315.5L345.5 312.9L343.1 311.4L342.0 311.9L339.1 311.4L339.2 307.6L338.4 306.0L339.0 303.9L339.8 302.7L340.3 300.5L339.6 298.8L338.1 298.0L337.8 296.9L338.2 295.3L332.9 295.2L331.8 291.9L332.6 290.7L331.9 288.3L330.3 287.4L328.6 287.5L327.4 286.7L325.5 286.1L324.5 285.1L321.3 284.6L318.3 282.1L318.6 280.3L318.2 279.2L318.5 277.1L314.9 277.6L313.4 278.6L311.0 279.8L308.9 280.7L306.9 280.4L305.3 280.9L304.0 280.6L304.2 276.4L301.9 278.0L299.5 277.9L298.4 276.4L296.6 276.3L297.2 275.1L295.6 273.4L294.5 270.9L295.2 269.2L296.9 268.4L296.6 266.9L297.3 265.9L297.5 264.7L300.7 262.8L303.0 262.2L305.9 261.9L307.1 254.3L307.2 253.1L306.7 251.5L305.5 250.5L305.5 248.5L307.1 248.0L306.1 247.0L306.1 245.2L311.5 245.3L312.4 244.3L313.7 246.9L315.8 248.0L317.9 247.8L320.5 246.3L321.7 245.9L322.0 244.7L324.0 243.9L321.5 243.1L321.1 241.3L321.2 239.5L320.0 238.7L322.5 238.8L324.7 239.5L327.5 238.4L330.6 237.4L331.7 236.3L332.7 235.4L333.0 237.3L334.0 237.7L334.6 239.0L333.8 240.0L333.4 242.3L334.1 243.8L334.3 245.0L336.0 246.3L337.4 246.5L338.6 245.8L339.8 245.3L342.3 244.8L344.5 245.0L344.2 243.8L345.6 243.3L347.0 243.0L348.5 243.6L349.8 244.2L351.2 243.5L352.9 244.1L354.0 243.0L354.9 241.0L356.5 238.5L357.5 238.3L358.1 239.9L359.7 244.7L361.2 245.2L361.3 247.1L359.2 249.4L364.9 250.7L365.0 253.4L367.2 251.6L370.6 252.6L375.3 254.3L376.6 255.9L376.2 257.5L379.4 256.6L384.8 258.1L388.9 258.0L393.1 260.3L396.6 263.4L398.7 264.2L401.1 264.3L402.1 265.2L403.1 268.7L403.5 270.4L402.4 275.0L401.0 276.8L397.1 280.7L395.3 283.8L393.3 286.2L391.8 288.3L392.0 293.5L391.2 297.8L390.9 299.6L390.0 300.7L389.6 304.4L386.7 308.1L386.3 310.9L384.0 312.1L383.4 313.8L380.3 313.8L376.0 314.9L374.0 316.1L370.9 316.9L367.6 319.1L365.3 321.9L364.9 324.0L365.3 325.5L364.8 328.3L364.2 329.7L362.3 331.2L359.2 336.1L356.7 338.3L354.8 339.6L353.6 342.2L351.7 343.8L351.0 342.2L352.2 340.9L350.6 339.0L348.4 337.5L345.6 335.7L344.5 335.8L341.7 333.6L339.9 333.9Z" class="coffee-country-poly cursor-pointer transition-all duration-300 fill-accent/40 hover:fill-brand/60 stroke-accent/50 stroke-[0.75]" onclick="window.selectOrigin(3)" />

            <!-- Ethiopia (ETH) -->
            <path id="country-highlight-4" d="M605.3 208.4L607.0 209.7L608.6 209.1L611.2 209.7L613.6 210.8L615.6 212.6L616.7 214.3L616.7 216.4L615.7 217.7L616.0 219.3L617.5 219.3L618.8 219.6L618.2 220.6L619.2 222.2L620.3 223.5L621.3 224.5L630.4 227.8L632.7 227.8L624.9 236.1L621.3 236.2L618.8 238.2L617.0 238.2L614.4 239.1L613.2 238.2L610.7 239.3L609.9 240.5L608.0 240.3L606.8 240.0L602.4 237.6L600.4 237.6L599.5 235.2L598.1 234.7L596.4 231.7L595.1 231.0L594.7 229.9L593.2 228.6L591.5 228.4L592.5 226.8L594.0 226.7L594.3 223.4L595.2 220.5L596.5 219.7L596.8 218.6L597.9 216.4L599.6 215.1L600.8 212.3L601.2 209.9L604.4 210.5L605.3 208.4Z" class="coffee-country-poly cursor-pointer transition-all duration-300 fill-accent/40 hover:fill-brand/60 stroke-accent/50 stroke-[0.75]" onclick="window.selectOrigin(4)" />

            <!-- India (IND) -->
            <path id="country-highlight-5" d="M716.2 151.4L719.2 154.7L718.9 156.9L720.0 158.3L719.9 159.8L717.9 159.4L718.7 162.5L721.4 164.2L725.3 166.2L723.5 167.4L722.5 170.0L725.2 171.1L727.8 172.4L731.4 174.0L735.2 174.3L736.8 175.8L739.0 176.0L742.3 176.7L744.6 176.6L744.9 175.5L744.6 173.8L744.8 172.6L746.5 172.0L746.7 174.2L749.3 175.8L751.0 175.3L753.4 175.5L755.6 175.4L755.8 173.7L754.7 172.9L757.0 172.5L759.5 170.4L762.7 168.7L765.0 169.4L767.0 168.2L768.3 169.9L767.4 171.1L770.4 171.5L770.6 172.5L769.6 173.1L769.8 174.8L767.8 174.3L764.2 176.2L764.3 177.8L762.8 180.1L762.6 181.5L761.4 183.7L759.2 183.1L759.1 186.0L758.8 188.1L757.4 188.8L756.0 184.4L754.7 186.2L753.2 184.7L754.1 183.1L755.3 183.0L756.6 180.6L755.0 180.1L752.4 180.2L749.8 179.8L749.5 177.9L748.2 177.7L746.0 176.5L745.0 178.4L747.0 179.9L745.3 180.9L744.7 181.9L746.4 182.7L745.9 184.4L746.9 186.4L747.3 188.7L746.9 189.7L745.0 189.7L741.6 190.3L741.8 192.4L740.3 194.0L736.3 195.9L733.2 199.2L731.1 200.9L728.3 202.7L728.3 204.0L726.9 204.7L724.4 205.7L723.1 205.8L722.3 208.0L722.9 211.6L723.0 213.9L721.8 216.5L721.8 221.2L720.4 221.4L719.1 223.5L717.4 225.2L716.5 227.1L715.4 227.9L712.8 225.3L711.5 221.4L710.4 218.6L709.4 217.3L708.0 214.6L707.3 211.1L706.8 209.4L704.3 205.6L703.1 200.2L702.3 196.6L702.3 193.3L701.8 190.7L697.7 192.3L695.8 192.0L692.1 188.6L693.5 187.6L692.6 186.5L689.4 184.2L691.2 182.3L697.3 182.3L696.8 180.0L695.2 178.5L694.9 176.4L693.1 175.2L696.2 172.3L699.4 172.5L702.3 169.6L704.0 166.7L706.7 163.9L706.7 162.0L709.1 160.4L706.8 159.0L705.8 157.1L704.9 154.7L706.2 153.5L710.4 154.2L713.5 153.7L716.2 151.4Z" class="coffee-country-poly cursor-pointer transition-all duration-300 fill-accent/40 hover:fill-brand/60 stroke-accent/50 stroke-[0.75]" onclick="window.selectOrigin(5)" />

          </g>

          <!-- DYNAMIC ORIGIN MAP PINS & RADAR PULSES -->
          @foreach($origins as $oIdx => $org)
          <g id="origin-pin-{{ $oIdx }}" class="origin-pin cursor-pointer group" onclick="window.selectOrigin({{ $oIdx }})">
            <circle cx="{{ $org->pin_x }}" cy="{{ $org->pin_y }}" r="15" fill="#D8A500" opacity="0.35" class="animate-ping" />
            <circle cx="{{ $org->pin_x }}" cy="{{ $org->pin_y }}" r="6.5" fill="#154734" stroke="#D8A500" stroke-width="2" class="group-hover:scale-125 transition-transform" />
            <text x="{{ $org->pin_x }}" y="{{ in_array($oIdx, [1,2,3]) ? $org->pin_y + 20 : $org->pin_y - 12 }}" text-anchor="middle" class="hidden sm:inline text-[9.5px] font-extrabold fill-ink drop-shadow-sm select-none">{{ $org->pin_label ?: ($org->flag.' '.$org->country) }}</text>
            <text x="{{ $org->pin_x }}" y="{{ in_array($oIdx, [1,2,3]) ? $org->pin_y + 20 : $org->pin_y - 12 }}" text-anchor="middle" class="sm:hidden text-[11px] select-none">{{ $org->flag }}</text>
          </g>
          @endforeach

        </svg>
      </div>

      <!-- Country Selector Chips -->
      <div class="mt-4 sm:mt-6 flex items-center sm:justify-center gap-2 overflow-x-auto no-scrollbar pb-1 whitespace-nowrap" id="originTabs">
        @foreach($origins as $oIdx => $org)
        <button type="button" onclick="window.selectOrigin({{ $oIdx }})" class="origin-btn px-4 py-2 rounded-full text-xs font-bold border transition {{ $oIdx === 0 ? 'bg-brand text-brandink border-brand' : 'border-line bg-surface hover:border-brand text-ink' }}" data-oidx="{{ $oIdx }}">{{ $org->flag }} {{ $org->country }}</button>
        @endforeach
      </div>

      <!-- Dynamic Active Origin Card -->
      <div id="originCard" class="mt-8 p-6 sm:p-8 rounded-2xl bg-bg border border-line transition-all duration-300">
        <!-- Injected via JS -->
      </div>
    </div>

    <!-- Master Roasting, Single Facility Care Callout -->
    <div class="mt-12 rounded-3xl bg-brand text-brandink p-8 sm:p-12 shadow-xl relative overflow-hidden">
      <div class="max-w-3xl relative z-10">
        <span class="inline-block bg-accent text-ink text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full mb-3">{{ $s('roastery_badge') }}</span>
        <h3 class="font-display font-bold text-2xl sm:text-4xl text-brandink leading-tight">{{ $s('roastery_title') }}</h3>
        <p class="mt-4 text-sm sm:text-base opacity-95 leading-relaxed font-normal">
          {{ $s('roastery_description') }}
        </p>
        <div class="mt-6 flex flex-wrap gap-4 text-xs font-bold text-accent">
          <span>✓ 100% Arabica Green Beans</span>
          <span>•</span>
          <span>✓ Single Facility Temperature Curves</span>
          <span>•</span>
          <span>✓ Freshly Degassed & Sealed</span>
        </div>
      </div>
      <div class="absolute -right-12 -bottom-12 w-64 h-64 rounded-full bg-white/5 pointer-events-none"></div>
    </div>
  </section>

  <!-- ========================================== -->
  <!-- WHY ORELLI & BORN IN LONDON STORY            -->
  <!-- ========================================== -->
  <section id="story" class="max-w-6xl mx-auto px-5 py-16">
    <!-- Why Orelli -->
    <div class="rounded-3xl bg-surface border border-line p-8 sm:p-12 shadow-sm mb-12">
      <div class="max-w-3xl">
        <span class="inline-flex items-center gap-1.5 bg-accent text-ink text-[11px] sm:text-xs font-extrabold uppercase tracking-wide px-3.5 py-1.5 rounded-xl mb-3 leading-snug shadow-xs">
          <span>✨</span>
          <span>{{ $s('story_top_badge') }}</span>
        </span>
        <h2 class="font-display font-bold text-3xl sm:text-5xl text-ink leading-tight">
          {{ $s('story_heading', 'Why Orelli?') }} <span class="text-brand font-serif italic block sm:inline">{{ $s('story_heading_accent', 'Beyond the Horizon') }}</span>
        </h2>
        <div class="mt-5 space-y-4 text-mute text-sm sm:text-base leading-relaxed">
          @foreach($sStrArr('story_paragraphs_json') as $para)
            <p>{{ $para }}</p>
          @endforeach
        </div>
      </div>
    </div>

    <!-- The Coffee Story (Founders' Story) -->
    <div class="grid lg:grid-cols-12 gap-10 items-center">
      <div class="lg:col-span-5 order-2 lg:order-1">
        @php
          $founderPhotos = array_values(array_filter([trim($s('founders_photo_url')), trim($s('founders_photo_2_url'))]));
        @endphp
        <div class="{{ $founderPhotos ? '' : 'aspect-[4/5]' }} rounded-3xl bg-brand/5 border border-brand/20 p-8 flex flex-col gap-6 justify-between relative overflow-hidden shadow-md">
          <div class="space-y-4 relative z-10">
            @if($founderPhotos)
            <div class="-mx-8 -mt-8 mb-6 grid {{ count($founderPhotos) > 1 ? 'grid-cols-2' : '' }} gap-0.5">
              @foreach($founderPhotos as $photo)
              <img src="{{ $photo }}" alt="{{ $s('founders_title', 'Founders Harsh & Sahil') }}" loading="lazy" class="w-full {{ count($founderPhotos) > 1 ? 'aspect-[3/4]' : 'aspect-square' }} object-cover object-[50%_25%]" />
              @endforeach
            </div>
            @else
            <span class="w-12 h-12 rounded-2xl bg-brand text-brandink flex items-center justify-center text-2xl font-bold shadow">
              ☕
            </span>
            @endif
            <h3 class="font-display font-bold text-2xl text-ink">{{ $s('founders_title', 'Founders Harsh & Sahil') }}</h3>
            <p class="text-xs text-mute leading-relaxed">
              {{ $s('founders_quote') }}
            </p>
          </div>
          <div class="pt-6 border-t border-brand/20 relative z-10">
            <p class="font-display font-bold text-lg text-brand">{{ $s('founders_company') }}</p>
            <p class="text-xs text-mute mt-0.5">{{ $s('founders_location') }}</p>
          </div>
          <div class="absolute -right-10 -bottom-10 w-44 h-44 rounded-full bg-accent/15 pointer-events-none"></div>
        </div>
      </div>

      <div class="lg:col-span-7 order-1 lg:order-2 space-y-4">
        <span class="inline-block bg-brand/10 text-brand text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full">{{ $s('coffee_story_badge', 'The Coffee Story') }}</span>
        <h2 class="font-display font-bold text-3xl sm:text-4xl text-ink leading-tight">
          {{ $s('coffee_story_heading') }}
        </h2>
        <div class="space-y-4 text-mute text-sm sm:text-base leading-relaxed">
          @foreach($sStrArr('coffee_story_paragraphs_json') as $cp)
            <p>{{ $cp }}</p>
          @endforeach
        </div>
      </div>
    </div>
  </section>

  <!-- ========================================== -->
  <!-- SUSTAINABILITY SECTION                       -->
  <!-- ========================================== -->
  <section id="sustainability" class="max-w-6xl mx-auto px-5 py-16">
    <div class="rounded-3xl bg-surface border border-line p-8 sm:p-14 shadow-lg">
      <div class="text-center max-w-2xl mx-auto mb-12">
        <span class="inline-block bg-accent text-ink text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full mb-3">{{ $s('sustain_badge', 'Conscious Coffee') }}</span>
        <h2 class="font-display font-bold text-3xl sm:text-5xl text-ink">{{ $s('sustain_title', 'Sustainability') }}</h2>
        <p class="font-display italic text-lg sm:text-2xl text-brand font-semibold mt-2">{{ $s('sustain_subtitle') }}</p>
        <p class="mt-3 text-mute text-sm sm:text-base leading-relaxed">{{ $s('sustain_intro') }}</p>
      </div>

      <div class="grid md:grid-cols-3 gap-8">
        @foreach($sArr('sustain_cards_json') as $scIdx => $sc)
        <div class="p-6 rounded-2xl bg-bg border border-line flex flex-col justify-between">
          <div>
            <span class="w-10 h-10 rounded-xl {{ $scIdx === 1 ? 'bg-accent text-ink' : 'bg-brand text-brandink' }} flex items-center justify-center text-xl mb-4 shadow-sm">{{ $sc['icon'] ?? '🌱' }}</span>
            <h3 class="font-display font-bold text-xl text-ink">{{ $sc['title'] ?? '' }}</h3>
            <p class="mt-3 text-xs sm:text-sm text-mute leading-relaxed">{{ $sc['body'] ?? '' }}</p>
          </div>
          <span class="mt-6 text-xs font-bold text-brand">{{ $sc['footer'] ?? '' }}</span>
        </div>
        @endforeach
      </div>

      <!-- Closing Manifesto Banner -->
      <div class="mt-10 p-8 rounded-2xl bg-brand/5 border border-brand/20 text-center max-w-3xl mx-auto space-y-3">
        <h4 class="font-display font-bold text-xl sm:text-2xl text-ink">{{ $s('sustain_manifesto_title') }}</h4>
        <p class="text-xs sm:text-sm text-mute leading-relaxed">{{ $s('sustain_manifesto_body') }}</p>
        <p class="font-display font-bold text-base text-brand pt-2">{{ $s('sustain_manifesto_signoff') }}</p>
      </div>
    </div>
  </section>

  <!-- FAQs Showcase on Home -->
  <section class="max-w-6xl mx-auto px-5 py-16">
    <div class="text-center max-w-2xl mx-auto mb-10">
      <span class="inline-block bg-accent text-ink text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full mb-3">Clear Answers</span>
      <h2 class="font-display font-bold text-3xl sm:text-4xl text-ink">Frequently Asked Questions</h2>
      <p class="mt-2 text-mute text-sm">Everything you need to know about Orelli coffee capsules, compatibility, delivery, and subscriptions.</p>
    </div>

    <div class="grid md:grid-cols-2 gap-4 max-w-4xl mx-auto items-start">
      @foreach($homeFaqs as $faq)
      <details class="group faq-item bg-surface rounded-2xl border border-line p-5 transition-all hover:border-brand shadow-sm" data-category="all" {{ $faq->is_default_open ? 'open' : '' }}>
        <summary class="flex justify-between items-center font-bold text-sm sm:text-base text-ink select-none cursor-pointer list-none gap-4">
          <span>{{ $faq->question }}</span>
          <span class="w-7 h-7 rounded-full bg-bg border border-line flex items-center justify-center shrink-0 text-mute group-open:text-brand group-open:bg-brand/10 group-open:rotate-180 transition-all duration-200">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
            </svg>
          </span>
        </summary>
        <div class="mt-3 text-xs sm:text-sm text-mute leading-relaxed pt-3 border-t border-line/60">
          {{ $faq->answer }}
        </div>
      </details>
      @endforeach
    </div>

    <div class="mt-8 text-center flex flex-wrap items-center justify-center gap-4">
      <a href="#faqs" class="inline-flex items-center gap-2 bg-brand text-brandink rounded-full px-7 py-3.5 text-xs sm:text-sm font-bold shadow hover:opacity-95 transition">
        <span>View All {{ $faqs->count() }} FAQs & Categories</span> &rarr;
      </a>
      <a href="#contact" class="inline-flex items-center gap-2 border border-line bg-surface text-ink hover:border-brand rounded-full px-6 py-3.5 text-xs sm:text-sm font-bold shadow-sm transition">
        <span>Ask Our Roasters</span> &rarr;
      </a>
    </div>
  </section>

  <!-- Business & Contact Action Banners -->
  <section class="max-w-6xl mx-auto px-5 pb-16 grid md:grid-cols-2 gap-6">
    <div id="business" class="rounded-3xl bg-brand text-brandink p-8 flex flex-col justify-between shadow-sm">
      <div>
        <span class="text-xs font-bold uppercase tracking-wider text-accent">{{ $s('b2b_badge', 'Corporate & Hospitality') }}</span>
        <h2 class="font-display font-bold text-2xl sm:text-3xl mt-1">{{ $s('b2b_title') }}</h2>
        <p class="mt-2 text-sm opacity-90 leading-relaxed">{{ $s('b2b_subtitle') }}</p>
      </div>
      <div class="mt-6">
        <button type="button" onclick="window.openModal('businessModal')" class="bg-accent text-ink rounded-full px-6 py-3 font-bold text-sm shadow hover:opacity-95 transition">
          Get Corporate Wholesale Quote
        </button>
      </div>
    </div>

    <div class="rounded-3xl bg-surface border border-line p-8 flex flex-col justify-between shadow-sm">
      <div>
        <span class="text-xs font-bold uppercase tracking-wider text-mute">Dedicated Support</span>
        <h2 class="font-display font-bold text-2xl sm:text-3xl mt-1 text-ink">Need help or recommendations?</h2>
        <p class="mt-2 text-sm text-mute leading-relaxed">
          Chat with our master roasters on WhatsApp, request custom blend grind profiles, or manage your doorstep recycling pickups.
        </p>
      </div>
      <div class="mt-6 flex flex-wrap gap-3">
        <a href="#contact" class="bg-brand text-brandink rounded-full px-6 py-3 font-bold text-sm shadow hover:opacity-95 transition">
          Visit Contact Page &rarr;
        </a>
        <a href="https://wa.me/{{ $waNum }}?text=Hello%20Orelli%20Team%2C%20I%20need%20assistance" target="_blank" rel="noopener" class="border-2 border-[#25D366] text-[#128C7E] hover:bg-[#25D366] hover:text-white rounded-full px-5 py-3 font-bold text-xs flex items-center gap-1.5 transition">
          <span>💬</span> Chat on WhatsApp
        </a>
      </div>
    </div>
  </section>

  <!-- Newsletter -->
  <section class="bg-surface border-t border-line">
    <div class="max-w-2xl mx-auto px-5 py-16 text-center">
      <span class="text-3xl">☕</span>
      <h2 class="font-display font-bold text-3xl tracking-tight mt-2 text-ink">{{ $s('newsletter_title', 'Get 10% off your first box') }}</h2>
      <p class="mt-2 text-mute text-sm">{{ $s('newsletter_subtitle') }}</p>
      <form id="newsletterForm" class="mt-6 flex flex-col sm:flex-row gap-3" onsubmit="window.handleNewsletter(event)">
        <input type="email" id="newsEmail" required placeholder="Enter your email address" class="flex-1 rounded-full border border-line bg-bg px-5 py-3.5 text-sm focus:outline-none focus:border-brand">
        <button type="submit" class="bg-brand text-brandink font-bold rounded-full px-7 py-3.5 text-sm shadow hover:opacity-95 transition">
          Subscribe & Get Code
        </button>
      </form>
      <p id="newsSuccess" class="hidden mt-3 text-sm font-bold text-brand">🎉 Code {{ $welcomeCoupon }} has been applied to your cart!</p>
    </div>
  </section>
</main>


@if(!empty($blogPage))
@include('partials.blog')
@endif

<!-- ========================================== -->
<!-- 2. PRODUCT DETAIL VIEW                    -->
<!-- ========================================== -->
<main id="productView" hidden class="flex-1 max-w-6xl mx-auto px-5 py-8 w-full animate-fade-in">
  <!-- Breadcrumb -->
  <p class="text-sm text-mute mb-6 flex items-center gap-2">
    <a href="#" class="underline hover:text-ink">Home</a>
    <span>/</span>
    <a id="pCrumbShop" href="#series" class="underline hover:text-ink">Capsules</a>
    <span>/</span>
    <span id="pCrumb" class="text-ink font-bold">Torino Cacao</span>
  </p>

  <div class="grid md:grid-cols-2 gap-10">
    <!-- Gallery -->
    <div>
      <div class="aspect-square rounded-3xl overflow-hidden border border-line bg-surface shadow-sm relative">
        <img id="pMainImg" class="w-full h-full object-cover hidden" src="" alt="Product Gallery Image" />
        <svg id="pMain" class="w-full h-full" viewBox="0 0 400 400" role="img" aria-label="Product Image">
          <use href="#v1"/>
        </svg>
        <span id="pStockBadge" class="absolute top-4 left-4 bg-brand text-brandink text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full">
          In Stock
        </span>
      </div>
      <div id="pThumbs" class="mt-4 grid grid-cols-3 gap-3">
        <button type="button" class="pthumb rounded-2xl overflow-hidden border-2 border-brand p-1 bg-surface transition" data-v="v1" aria-label="Box view">
          <svg viewBox="0 0 400 400" class="w-full aspect-square"><use href="#v1"/></svg>
        </button>
        <button type="button" class="pthumb rounded-2xl overflow-hidden border-2 border-line p-1 bg-surface transition" data-v="v2" aria-label="Pod view">
          <svg viewBox="0 0 400 400" class="w-full aspect-square"><use href="#v2"/></svg>
        </button>
        <button type="button" class="pthumb rounded-2xl overflow-hidden border-2 border-line p-1 bg-surface transition" data-v="v3" aria-label="Brewed espresso view">
          <svg viewBox="0 0 400 400" class="w-full aspect-square"><use href="#v3"/></svg>
        </button>
      </div>
    </div>

    <!-- Product Details & Purchase Form -->
    <div>
      <h1 id="pTitle" class="font-display font-bold text-3xl sm:text-4xl leading-tight text-ink">Torino Cacao</h1>
      <div class="mt-2.5 inline-flex items-center gap-2 bg-brand/10 border border-brand/20 px-3 py-1 rounded-full text-xs font-bold text-brand">
        <span>Flavour Notes:</span>
        <span id="pNotes" class="text-ink">Dark Chocolate • Cacao Nibs • Velvety</span>
      </div>
      <!-- Capsule blends show the intensity scale and serving suggestions here and the description lower down (renderProductView). -->
      <div id="pTopSlot">
        <p id="pDesc" class="mt-3.5 text-mute leading-relaxed text-sm sm:text-base">Inspired by the historic espresso bars of northern Italy...</p>
      </div>
      
      <!-- Price -->
      <div class="mt-5 flex items-baseline gap-3">
        <span id="pPrice" class="font-display font-bold text-4xl text-ink">₹499</span>
        <span id="pWas" class="text-mute line-through text-lg hidden">₹550</span>
        <span id="pPer" class="text-xs text-mute font-medium">₹49.9 per capsule</span>
      </div>

      <!-- Blend Selector -->
      <fieldset class="mt-6">
        <legend id="pBlendLegend" class="font-bold text-sm mb-2 text-ink">Select Blend</legend>
        <div id="pBlends" class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
          <!-- Rendered by JS -->
        </div>
      </fieldset>

      <!-- Pack Size Selector -->
      <fieldset class="mt-6">
        <legend id="pPackLegend" class="font-bold text-sm mb-2 text-ink">Pack Size</legend>
        <div id="pPacks" class="grid grid-cols-3 gap-3">
          <!-- Rendered by JS -->
        </div>
      </fieldset>

      <!-- Grind Size (coffee beans only) -->
      <fieldset id="pGrindWrap" class="mt-6 hidden">
        <legend class="font-bold text-sm mb-2 text-ink">Grind Size</legend>
        <select id="pGrind" onchange="window.syncProductView()" aria-label="Grind size" class="w-full rounded-xl border-2 border-line bg-surface text-ink px-3 py-2.5 text-sm font-bold focus:border-brand focus:outline-none">
        </select>
      </fieldset>

      <!-- Purchase Frequency -->
      <fieldset class="mt-6">
        <legend class="font-bold text-sm mb-2 text-ink">Purchase Type</legend>
        <div class="grid gap-2.5">
          <button type="button" class="opt flex items-center justify-between" data-buy="once" aria-pressed="true">
            <span class="font-bold text-sm">{{ $s('subscription_once_title', 'One-time purchase') }}</span>
            <span class="text-xs text-mute">{{ $s('subscription_once_desc', 'Single delivery') }}</span>
          </button>
          @if($subEnabled)
          <button type="button" class="opt flex items-center justify-between" data-buy="sub" aria-pressed="false">
            <div>
              <span id="pSubTitle" class="font-bold text-sm">{{ $s('subscription_sub_title', 'Subscribe & Save') }} {{ $subPct }}%</span>
              <span class="block text-xs text-mute">{{ $s('subscription_sub_product_desc', 'Skip or cancel anytime') }}</span>
            </div>
            <span id="pSubBadge" class="bg-accent text-ink text-xs font-bold px-2 py-0.5 rounded">Save {{ $subPct }}%</span>
          </button>
          @endif
        </div>
        @if($subEnabled)
        <label id="pFreqWrap" class="hidden mt-3 block text-xs font-medium text-mute">
          Deliver every:
          <select id="pFreq" onchange="window.syncProductView()" class="ml-2 rounded-lg border border-line bg-surface text-ink px-3 py-1.5 text-xs font-bold">
            @foreach($subFreqs as $freqLabel)
            <option value="{{ $freqLabel }}" @selected($freqLabel === $defaultFreq)>{{ $freqLabel }}</option>
            @endforeach
          </select>
        </label>
        @endif
      </fieldset>

      <!-- Quantity & Add to Cart -->
      <div class="mt-6 flex items-center gap-3">
        <div class="flex items-center border-2 border-line rounded-full bg-surface">
          <button id="pMinus" type="button" class="w-11 h-11 text-lg font-bold hover:text-brand" aria-label="Decrease quantity">−</button>
          <span id="pQty" class="w-8 text-center font-bold text-sm">1</span>
          <button id="pPlus" type="button" class="w-11 h-11 text-lg font-bold hover:text-brand" aria-label="Increase quantity">+</button>
        </div>
        <button id="pCta" type="button" class="flex-1 bg-brand text-brandink font-bold rounded-full py-3.5 text-sm shadow hover:opacity-95 transition">
          Add to Cart
        </button>
      </div>

      <p id="pMsg" class="mt-3 text-xs text-brand font-medium min-h-[1.25rem]" role="status"></p>

      <div id="pBottomSlot">
      <div id="pProfile">
      <!-- Coffee Intensity Scale (Scale of 13) -->
      <div id="pIntBlock" class="mt-6 border-t border-line pt-5">
        <div class="flex justify-between items-center text-sm">
          <span class="font-bold text-ink">Coffee Intensity Scale</span>
          <span id="pInt" class="text-xs font-bold text-brand bg-brand/10 border border-brand/20 px-2.5 py-0.5 rounded-full">10 / 13</span>
        </div>
        <div class="mt-2.5 flex gap-1" id="pBar" aria-hidden="true"></div>
      </div>

      <!-- Serving Suggestions Module (Icons Ready) -->
      <div class="mt-6 border-t border-line pt-5">
        <div class="flex items-center justify-between mb-2.5">
          <h4 class="font-bold text-sm text-ink">Serving Suggestions</h4>
          <span class="text-[11px] text-mute font-medium">Optimal extraction profiles</span>
        </div>
        <div id="pServingIcons" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3 text-center text-xs">
          <!-- Populated dynamically by JS -->
        </div>
      </div>
      </div>
      </div>

      <!-- Dietary & Badges Strip -->
      <div class="mt-6 flex flex-wrap items-center gap-2">
        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface border border-line text-xs font-bold text-ink shadow-sm">
          <span class="w-3.5 h-3.5 border-2 border-green-600 rounded flex items-center justify-center p-0.5"><span class="w-1.5 h-1.5 rounded-full bg-green-600"></span></span>
          <span>Vegetarian</span>
        </div>
        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface border border-line text-xs font-bold text-brand shadow-sm">
          <span>⚡🚚</span>
          <span>1-2 Day Express Delivery</span>
        </div>
        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface border border-line text-xs font-bold text-ink shadow-sm">
          <span>♻️</span>
          <span>Recyclable Aluminium</span>
        </div>
      </div>

      <!-- Specs Accordion/List -->
      <dl class="mt-6 divide-y divide-line border-y border-line text-xs sm:text-sm">
        <div class="py-3 flex justify-between"><dt class="text-mute">Roast Profile</dt><dd id="pRoast" class="font-bold text-ink">Dark Roast</dd></div>
        <div class="py-3 flex justify-between"><dt class="text-mute">Dietary Classification</dt><dd class="font-bold text-green-700 flex items-center gap-1.5"><span class="w-3 h-3 border border-green-600 rounded flex items-center justify-center p-0.5"><span class="w-1.5 h-1.5 rounded-full bg-green-600"></span></span> 100% Vegetarian Certified</dd></div>
        <div class="py-3 flex justify-between"><dt class="text-mute">Capsule Compatibility</dt><dd class="font-bold text-ink">Nespresso® OriginalLine machines</dd></div>
        <div class="py-3 flex justify-between"><dt class="text-mute">Capsule Material</dt><dd class="font-bold text-ink">100% Recyclable Aluminium (Zero Plastic)</dd></div>
        <div class="py-3 flex justify-between"><dt class="text-mute">Shipping Speed</dt><dd class="font-bold text-brand flex items-center gap-1"><span>⚡</span> Pan India Express: 1-2 Business Days</dd></div>
      </dl>
    </div>
  </div>
</main>


<!-- ========================================== -->
<!-- 3. CUSTOM PACK BUILDER VIEW               -->
<!-- ========================================== -->
<main id="builderView" hidden class="flex-1 max-w-6xl mx-auto px-5 py-8 pb-40 lg:pb-8 w-full animate-fade-in">
  <p class="text-sm text-mute mb-6 flex items-center gap-2">
    <a href="#" class="underline hover:text-ink">Home</a>
    <span>/</span>
    <span class="text-ink font-bold">Custom Pack Builder</span>
  </p>

  <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
    <div>
      <h1 class="font-display font-bold text-3xl sm:text-5xl leading-tight text-ink">{{ $s('builder_title', 'Build your own pack') }}</h1>
      <p class="mt-2 text-mute text-sm sm:text-base max-w-xl">
        {{ $s('builder_subtitle', 'Pick your favorite combination of capsules across our artisanal blends.') }}
      </p>
    </div>
    <div class="flex gap-2">
      <button type="button" data-act="fill" class="chip hover:border-brand">{{ $s('builder_autofill_label', '⚡ Auto-fill for me') }}</button>
      <button type="button" data-act="clear" class="chip hover:border-brand">{{ $s('builder_clear_label', '🗑️ Clear all') }}</button>
    </div>
  </div>

  <div class="mt-8 grid lg:grid-cols-3 gap-8 items-start">
    <!-- Left Column: Step 1 & 2 -->
    <div class="lg:col-span-2 min-w-0">
      <h2 class="font-display font-bold text-lg mb-3 text-ink">{{ $s('builder_step1_title', 'Step 1: Choose pack size') }}</h2>
      <div id="bSizes" class="grid grid-cols-3 gap-3">
        <!-- Rendered by JS -->
      </div>

      <div class="mt-10 mb-3 flex items-center justify-between">
        <h2 class="font-display font-bold text-lg text-ink">{{ $s('builder_step2_title', 'Step 2: Add your blend quantities') }}</h2>
        <span id="bRemainingBadge" class="text-xs font-bold bg-surface border border-line px-3 py-1 rounded-full"></span>
      </div>
      <p class="-mt-2 mb-3 text-xs text-mute">Each tap adds or removes {{ \App\Http\Controllers\StorefrontController::BUILDER_STEP }} capsules of a blend.</p>

      <div id="bList" class="border-t border-line divide-y divide-line">
        <!-- Rendered by JS -->
      </div>

      <!-- Step 3: Purchase Preference -->
      @if($subEnabled)
      <div class="mt-8 pt-6 border-t border-line">
        <div class="flex items-center justify-between mb-3">
          <h2 class="font-display font-bold text-lg text-ink">{{ $s('builder_step3_title', 'Step 3: Select delivery frequency') }}</h2>
          <span class="text-xs font-bold bg-accent/20 text-ink border border-accent/40 px-2.5 py-0.5 rounded-full">Save Extra <span class="bSubPct">{{ $subBuilderPct }}</span>%</span>
        </div>
        <div class="grid sm:grid-cols-2 gap-3">
          <button type="button" class="bBuyStepBtn opt p-3.5 rounded-2xl border text-left transition flex items-center justify-between" data-bbuy="once" aria-pressed="true">
            <div>
              <p class="font-bold text-sm text-ink">{{ $s('subscription_once_title', 'One-time purchase') }}</p>
              <p class="text-xs text-mute mt-0.5">{{ $s('subscription_once_builder_desc', 'Order once whenever you need') }}</p>
            </div>
            <span class="w-4 h-4 rounded-full border border-line flex items-center justify-center shrink-0">
              <span class="bBuyDotOnce w-2 h-2 rounded-full bg-brand"></span>
            </span>
          </button>
          <button type="button" class="bBuyStepBtn opt p-3.5 rounded-2xl border text-left transition flex items-center justify-between relative" data-bbuy="sub" aria-pressed="false">
            <div>
              <div class="flex items-center gap-1.5">
                <p class="font-bold text-sm text-ink">{{ $s('subscription_sub_title', 'Subscribe & Save') }} <span class="bSubPct">{{ $subBuilderPct }}</span>%</p>
                <span class="bg-accent text-ink text-[10px] font-extrabold px-1.5 py-0.2 rounded">Save <span class="bSubPct">{{ $subBuilderPct }}</span>%</span>
              </div>
              <p class="text-xs text-mute mt-0.5">{{ $s('subscription_sub_desc', 'Auto-refill to your door • Cancel anytime') }}</p>
            </div>
            <span class="w-4 h-4 rounded-full border border-line flex items-center justify-center shrink-0">
              <span class="bBuyDotSub w-2 h-2 rounded-full bg-transparent"></span>
            </span>
          </button>
        </div>
        <div id="bStepFreqWrap" class="hidden mt-3 p-3 rounded-2xl bg-surface border border-line flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <label class="text-xs font-bold text-ink flex items-center gap-2">
            <span class="shrink-0">⚡ Delivery cadence:</span>
            <select id="bStepFreq" class="min-w-0 max-w-full truncate rounded-lg border border-line bg-bg text-ink px-3 py-1.5 text-xs font-bold" onchange="window.syncBuilderFreq &amp;&amp; window.syncBuilderFreq(this.value)">
              @foreach($subFreqs as $freqLabel)
              <option value="{{ $freqLabel }}" @selected($freqLabel === $defaultFreq)>{{ $freqLabel }} (Save {{ $subBuilderPcts[$freqLabel] }}%)</option>
              @endforeach
            </select>
          </label>
          <span class="text-xs text-brand font-medium">{{ $s('subscription_cadence_note', '✓ Pause, skip, or cancel anytime') }}</span>
        </div>
      </div>
      @endif
    </div>

    <!-- Right Column: Sticky Summary (Desktop) -->
    <aside class="min-w-0 lg:col-span-1">
      <div class="lg:sticky lg:top-24 rounded-3xl border border-line bg-surface p-6 shadow-sm">
        <h2 class="font-display font-bold text-xl text-ink">Box Summary</h2>
        
        <div class="mt-4">
          <div class="flex justify-between text-xs font-bold mb-1.5">
            <span id="bCount">0 of 30 selected</span>
            <span id="bPct">0%</span>
          </div>
          <div class="h-2.5 rounded-full bg-bg overflow-hidden border border-line">
            <div id="bFill" class="h-full rounded-full bg-brand transition-all duration-300" style="width:0%"></div>
          </div>
        </div>

        <div class="mt-4 p-3 rounded-2xl bg-bg border border-line text-xs text-mute min-h-[3rem]" id="bSel">
          Nothing added yet. Use the + buttons to fill your box.
        </div>

        <!-- Plan Selection inside Box Summary -->
        @if($subEnabled)
        <div class="mt-4 pt-4 border-t border-line">
          <label class="block font-bold text-xs uppercase tracking-wider text-mute mb-2">Purchase Type</label>
          <div class="grid grid-cols-2 gap-2" id="bBuyToggleGroup">
            <button type="button" class="bBuyBtn opt p-2.5 rounded-xl border text-left text-xs transition flex flex-col justify-between" data-bbuy="once" aria-pressed="true">
              <span class="font-bold text-ink">{{ $s('subscription_once_short_title', 'One-time') }}</span>
              <span class="text-[10px] text-mute mt-0.5">{{ $s('subscription_once_desc', 'Single delivery') }}</span>
            </button>
            <button type="button" class="bBuyBtn opt p-2.5 rounded-xl border text-left text-xs transition flex flex-col justify-between" data-bbuy="sub" aria-pressed="false">
              <div class="flex items-center justify-between gap-1 w-full">
                <span class="font-bold text-ink">{{ $s('subscription_sub_short_title', 'Subscribe') }}</span>
                <span class="bg-accent text-ink text-[9px] font-extrabold px-1.5 py-0.5 rounded-full shrink-0">Save <span class="bSubPct">{{ $subBuilderPct }}</span>%</span>
              </div>
              <span class="text-[10px] text-mute mt-0.5">{{ $s('subscription_sub_short_desc', 'Auto-refill') }}</span>
            </button>
          </div>
          <div id="bFreqWrap" class="hidden mt-2.5 p-2.5 rounded-xl bg-bg border border-line">
            <label class="flex items-center justify-between text-xs font-medium text-mute">
              <span class="shrink-0 mr-2">Auto-deliver:</span>
              <select id="bFreq" class="min-w-0 max-w-full truncate rounded-lg border border-line bg-surface text-ink px-2 py-1 text-xs font-bold" onchange="window.syncBuilderFreq &amp;&amp; window.syncBuilderFreq(this.value)">
                @foreach($subFreqs as $freqLabel)
                <option value="{{ $freqLabel }}" @selected($freqLabel === $defaultFreq)>{{ $freqLabel }} (Save {{ $subBuilderPcts[$freqLabel] }}%)</option>
                @endforeach
              </select>
            </label>
            <p class="text-[10px] text-brand font-medium mt-1.5 flex items-center gap-1">
              <span>{{ $s('subscription_cadence_note', '✓ Skip, pause or cancel anytime in 1-click') }}</span>
            </p>
          </div>
        </div>
        @endif

        <dl class="mt-4 text-xs sm:text-sm space-y-2 border-t border-line pt-4">
          <div class="flex justify-between"><dt class="text-mute">Subtotal</dt><dd id="bSub" class="font-bold">₹0</dd></div>
          <div class="flex justify-between text-brand font-bold"><dt id="bDiscLbl">Pack discount (10%)</dt><dd id="bDisc">−₹0</dd></div>
          <div id="bSubRow" class="hidden flex justify-between text-brand font-bold"><dt>Subscription discount (<span class="bSubPct">{{ $subBuilderPct }}</span>%)</dt><dd id="bSubDisc">−₹0</dd></div>
          <div class="flex justify-between text-mute"><dt>Pan India Shipping (1-2 Days)</dt><dd id="bShipFee" class="font-bold text-brand">FREE</dd></div>
          <div class="flex justify-between text-base font-bold border-t border-line pt-3 text-ink"><dt>Total Amount</dt><dd id="bTotal">₹0</dd></div>
          <div class="flex justify-between text-xs text-mute"><dt>Cost per capsule</dt><dd id="bPer" class="font-bold">—</dd></div>
        </dl>

        <p id="bShip" class="mt-3 text-xs text-mute leading-snug"></p>

        <button type="button" onclick="window.addBuilderPackToCart()" class="bCta mt-5 w-full bg-brand text-brandink font-bold rounded-full py-3.5 text-sm shadow hover:opacity-95 transition disabled:opacity-40 disabled:cursor-not-allowed">
          Add Pack to Cart
        </button>
        <p id="bMsg" class="mt-2 text-center text-xs font-bold text-brand min-h-[1.25rem]" role="status"></p>
      </div>
    </aside>
  </div>

  <!-- Mobile Bottom Sticky Bar for Builder -->
  <div class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-surface/95 backdrop-blur border-t border-line px-4 py-2.5 flex items-center justify-between gap-2.5 shadow-lg">
    <div class="min-w-0 flex-1">
      <div class="flex flex-wrap items-center gap-1.5">
        <p id="bMobCount" class="text-xs font-bold text-ink">0 of 30 selected</p>
        @if($subEnabled)
        <button type="button" data-act="toggle-sub" id="bMobSubToggle" class="text-[10px] font-bold px-2 py-0.5 rounded-full border border-line bg-bg text-mute hover:border-brand transition">
          + {{ $s('subscription_sub_title', 'Subscribe & Save') }} {{ $subBuilderPct }}%
        </button>
        <select id="bMobFreq" class="hidden rounded-lg border border-brand/40 bg-bg text-ink px-1.5 py-0.5 text-[10px] font-bold max-w-[130px]" onchange="window.syncBuilderFreq &amp;&amp; window.syncBuilderFreq(this.value)">
          @foreach($subFreqs as $freqLabel)
          <option value="{{ $freqLabel }}" @selected($freqLabel === $defaultFreq)>{{ $freqLabel }} (Save {{ $subBuilderPcts[$freqLabel] }}%)</option>
          @endforeach
        </select>
        @endif
      </div>
      <p id="bMobTotal" class="text-sm font-extrabold text-brand">₹0</p>
    </div>
    <button type="button" data-act="add" class="bCta bg-brand text-brandink font-bold rounded-full px-5 py-2.5 text-xs shadow disabled:opacity-40 disabled:cursor-not-allowed shrink-0">
      Add to Cart
    </button>
  </div>
</main>


<!-- ========================================== -->
<!-- 4. CONTACT PAGE VIEW (Dedicated View)      -->
<!-- ========================================== -->
<main id="contactView" hidden class="flex-1 max-w-6xl mx-auto px-5 py-10 w-full animate-fade-in">
  <p class="text-sm text-mute mb-6 flex items-center gap-2">
    <a href="#" class="underline hover:text-ink">Home</a>
    <span>/</span>
    <span class="text-ink font-bold">Contact Us</span>
  </p>

  <div class="max-w-2xl">
    <span class="inline-block bg-accent text-ink text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full mb-3">We're Here For You</span>
    <h1 class="font-display font-bold text-3xl sm:text-5xl leading-tight text-ink">{{ $s('contact_heading', 'Get in touch with Orelli') }}</h1>
    <p class="mt-3 text-mute text-sm sm:text-base leading-relaxed">{{ $s('contact_subtitle') }}</p>
  </div>

  <div class="mt-10 grid lg:grid-cols-12 gap-10 items-start">
    <div class="lg:col-span-5 space-y-4">
      <div class="p-6 rounded-3xl bg-surface border border-line shadow-sm">
        <div class="flex items-center gap-3 mb-2">
          <span class="w-10 h-10 rounded-full bg-[#25D366]/20 text-[#128C7E] flex items-center justify-center text-xl">💬</span>
          <div>
            <h3 class="font-bold text-base text-ink">WhatsApp Concierge</h3>
            <p class="text-xs text-mute">{{ $s('whatsapp_hours') }}</p>
          </div>
        </div>
        <p class="text-sm font-bold text-ink mt-2">{{ $s('whatsapp_display') }}</p>
        <a href="https://wa.me/{{ $waNum }}?text=Hello%20Orelli%20Team%2C%20I%20have%20an%20inquiry" target="_blank" rel="noopener" class="mt-4 inline-flex items-center gap-2 bg-[#25D366] text-white text-xs font-bold rounded-full px-5 py-2.5 shadow hover:opacity-90 transition">
          <span>Start WhatsApp Chat</span> &rarr;
        </a>
      </div>

      <div class="p-6 rounded-3xl bg-surface border border-line shadow-sm">
        <div class="flex items-center gap-3 mb-2">
          <span class="w-10 h-10 rounded-full bg-brand/10 text-brand flex items-center justify-center text-xl">✉️</span>
          <div>
            <h3 class="font-bold text-base text-ink">Customer Support Email</h3>
            <p class="text-xs text-mute">{{ $s('support_email_sla') }}</p>
          </div>
        </div>
        <p class="text-sm font-bold text-ink mt-2"><a href="mailto:{{ $s('support_email') }}" class="hover:text-brand hover:underline">{{ $s('support_email') }}</a></p>
        <p class="text-xs text-mute mt-1">For corporate: <a href="mailto:{{ $s('corporate_email') }}" class="font-semibold text-ink hover:text-brand hover:underline">{{ $s('corporate_email') }}</a></p>
      </div>

      <div class="p-6 rounded-3xl bg-surface border border-line shadow-sm">
        <div class="flex items-center gap-3 mb-2">
          <span class="w-10 h-10 rounded-full bg-brandred/10 text-brandred flex items-center justify-center text-xl">📷</span>
          <div>
            <h3 class="font-bold text-base text-ink">DM us on Instagram</h3>
            <p class="text-xs text-mute">Quick social support & stories</p>
          </div>
        </div>
        <a href="{{ $s('instagram_url') }}" target="_blank" rel="noopener" class="mt-2 inline-flex items-center gap-1.5 text-sm font-bold text-brand hover:underline">
          <span>{{ $s('instagram_handle') }}</span> &rarr;
        </a>
      </div>

      <div class="p-6 rounded-3xl bg-surface border border-line shadow-sm">
        <div class="flex items-center gap-3 mb-2">
          <span class="w-10 h-10 rounded-full bg-accent/20 text-ink flex items-center justify-center text-xl">📍</span>
          <div>
            <h3 class="font-bold text-base text-ink">Orelli Address</h3>
            <p class="text-xs text-mute">{{ $s('company_legal_name') }}</p>
          </div>
        </div>
        <p class="text-xs text-mute leading-relaxed mt-2">
          {{ $s('address') }}
        </p>
        <p class="text-xs text-brand font-semibold mt-2">
          <a href="{{ $s('canonical_url', 'https://orellicoffee.com/') }}" target="_blank" rel="noopener" class="hover:underline">{{ parse_url($s('canonical_url', 'https://orellicoffee.com/'), PHP_URL_HOST) ?: 'orellicoffee.com' }}</a>
        </p>
      </div>
    </div>

    <div class="lg:col-span-7 bg-surface rounded-3xl border border-line p-6 sm:p-8 shadow-sm">
      <h2 class="font-display font-bold text-2xl text-ink">Inquiry form</h2>
      <p class="text-xs text-mute mt-1">Fill out the form below and our team will get back to you promptly.</p>

      <form id="contactForm" onsubmit="window.handleContactSubmit(event)" class="mt-6 space-y-4">
        <div>
          <label class="block text-xs font-bold text-mute mb-1">Name *</label>
          <input type="text" required id="cntName" placeholder="Enter your full name" class="w-full rounded-xl border border-line bg-bg px-4 py-2.5 text-sm focus:outline-none focus:border-brand">
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold text-mute mb-1">Number *</label>
            <input type="tel" required id="cntPhone" placeholder="Enter your mobile number" class="w-full rounded-xl border border-line bg-bg px-4 py-2.5 text-sm focus:outline-none focus:border-brand">
          </div>
          <div>
            <label class="block text-xs font-bold text-mute mb-1">Email *</label>
            <input type="email" required id="cntEmail" placeholder="name@example.com" class="w-full rounded-xl border border-line bg-bg px-4 py-2.5 text-sm focus:outline-none focus:border-brand">
          </div>
        </div>

        <div>
          <label class="block text-xs font-bold text-mute mb-1">Describe your reason for contacting *</label>
          <textarea required id="cntMessage" rows="5" placeholder="Describe your reason for contacting..." class="w-full rounded-xl border border-line bg-bg px-4 py-2.5 text-sm focus:outline-none focus:border-brand"></textarea>
        </div>

        <button type="submit" class="w-full bg-brand text-brandink font-bold py-3.5 rounded-full text-sm shadow hover:opacity-95 transition">
          Submit Inquiry &rarr;
        </button>
      </form>

      <div id="contactSuccess" class="hidden mt-6 p-4 rounded-2xl bg-brand/10 border border-brand/30 text-center animate-fade-in">
        <span class="text-2xl text-brand">✓</span>
        <h4 class="font-bold text-sm text-brand mt-1">Inquiry Received!</h4>
        <p class="text-xs text-mute mt-1">Thank you. Your ticket <span id="ticketNum" class="font-bold font-mono text-ink">#ORL-9402</span> is ready. We'll respond within 4 business hours.</p>
        <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
          <a id="cntWaFollowup" href="https://wa.me/{{ $waNum }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 bg-[#25D366] text-white text-xs font-bold rounded-full px-4 py-2 shadow hover:opacity-90 transition">
            <span>💬</span> Send on WhatsApp Now
          </a>
          <a id="cntMailFollowup" href="mailto:{{ $supportEmail }}" class="inline-flex items-center gap-1.5 bg-surface border border-line text-ink text-xs font-bold rounded-full px-4 py-2 hover:border-brand transition">
            <span>✉️</span> Email {{ $supportEmail }}
          </a>
        </div>
      </div>

      <div class="mt-6 pt-5 border-t border-line flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-mute">
        <span>Prefer social DMs? DM us on Instagram <a href="{{ $s('instagram_url') }}" target="_blank" rel="noopener" class="font-bold text-brand hover:underline">{{ $s('instagram_handle') }}</a></span>
        <a href="{{ $s('instagram_url') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-bg border border-line text-ink font-bold hover:border-brand transition">
          <span>📷</span> {{ $s('instagram_handle') }}
        </a>
      </div>
    </div>
  </div>
</main>


<!-- ========================================== -->
<!-- 0. MOBILE SLIDE-OUT SIDEBAR DRAWER            -->
<!-- ========================================== -->
  <!-- Mobile Slide-out Sidebar Drawer (Backdrop + Drawer) -->
  <div id="mobileMenuBackdrop" class="fixed inset-0 bg-black/60 z-[70] hidden opacity-0 transition-opacity duration-300 backdrop-blur-xs lg:hidden" onclick="window.closeMobileMenu()"></div>

  <aside id="mobileMenuDrawer" class="fixed top-0 right-0 bottom-0 w-[310px] max-w-[85vw] bg-surface z-[70] shadow-2xl flex flex-col transform translate-x-full transition-transform duration-300 ease-in-out border-l border-line lg:hidden overflow-hidden">
    <!-- Sidebar Header -->
    <div class="p-5 border-b border-line flex items-center justify-between bg-bg/50">
      <a href="#" onclick="window.closeMobileMenu()" class="flex items-center gap-2.5 font-display font-bold text-2xl tracking-tight text-brand">
        @if($logoLight !== '' || $logoDark !== '')
          <img src="{{ $logoLight !== '' ? $logoLight : $logoDark }}" alt="{{ $s('brand_name', 'Orelli') }}" style="height: {{ $logoHeight }}px;" class="orelli-logo-light w-auto object-contain" />
          <img src="{{ $logoDark !== '' ? $logoDark : $logoLight }}" alt="{{ $s('brand_name', 'Orelli') }}" style="height: {{ $logoHeight }}px;" class="orelli-logo-dark w-auto object-contain" />
        @else
          <span class="w-8 h-8 rounded-full bg-brand text-accent flex items-center justify-center text-sm font-bold shadow-sm">{{ $s('logo_letter', 'O') }}</span>
          <span>{{ $s('brand_name', 'Orelli') }}</span>
        @endif
      </a>
      <button type="button" onclick="window.closeMobileMenu()" aria-label="Close menu" class="w-8 h-8 rounded-full border border-line flex items-center justify-center text-mute hover:text-ink hover:border-brand transition text-sm font-bold">
        ✕
      </button>
    </div>

    <!-- User Account Status Card -->
    <div class="p-4 border-b border-line bg-surface">
      <div class="flex items-center justify-between">
        <span class="text-xs font-bold text-mute uppercase tracking-wider">Account</span>
        <button type="button" onclick="window.handleAuthClick(); window.closeMobileMenu();" class="text-xs font-bold text-brand hover:underline flex items-center gap-1">
          <span id="mobAuthLabel">Login with Mobile & OTP →</span>
        </button>
      </div>
    </div>

    <!-- Navigation Links (Scrollable) -->
    <nav class="flex-1 overflow-y-auto px-4 py-3 divide-y divide-line/60 font-medium text-sm">
      <div class="py-2 space-y-1 font-display text-lg leading-snug">
        <a href="#series" onclick="window.closeMobileMenu()" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-bg transition text-ink">
          <span>Shop</span>
        </a>
        <div class="ml-3 pl-3 border-l border-line space-y-0.5 text-base">
          <a href="#series" onclick="window.closeMobileMenu()" class="flex items-center px-3 py-2 rounded-xl hover:bg-bg transition text-ink">
            <span>Nespresso® Compatible Capsules</span>
          </a>
          <a href="#coffee-beans" onclick="window.closeMobileMenu()" class="flex items-center px-3 py-2 rounded-xl hover:bg-bg transition text-ink">
            <span>Coffee Beans</span>
          </a>
        </div>
        <a href="#builder" onclick="window.closeMobileMenu()" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-bg transition text-ink">
          <span>Build Your Own Bundle</span>
        </a>
        <a href="#origins" onclick="window.closeMobileMenu()" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-bg transition text-ink">
          <span>Coffee Origins & Map</span>
        </a>
        <a href="#story" onclick="window.closeMobileMenu()" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-bg transition text-ink">
          <span>Our Story</span>
        </a>
        <a href="#sustainability" onclick="window.closeMobileMenu()" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-bg transition text-ink">
          <span>Sustainability</span>
        </a>
        <a href="/blog" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-bg transition text-ink">
          <span>Blog</span>
        </a>
        <a href="#faqs" onclick="window.closeMobileMenu()" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-bg transition text-ink">
          <span>FAQs</span>
        </a>
        <a href="#contact" onclick="window.closeMobileMenu()" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-bg transition text-ink">
          <span>Contact Us</span>
        </a>
        <a href="#quiz" onclick="window.closeMobileMenu(); window.openQuizModal(); return false;" class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-brand/10 border border-brand/20 text-brand">
          <span>Find My Coffee (Quiz)</span>
        </a>
      </div>

      <!-- Legal & Policies -->
      <div class="py-3 px-3 space-y-1.5 text-xs text-mute">
        <p class="font-bold uppercase tracking-wider text-[10px] text-mute mb-2">Legal & Policies</p>
        <a href="#terms" onclick="window.closeMobileMenu()" class="block py-1 hover:text-brand transition">Terms & Conditions</a>
        <a href="#privacy" onclick="window.closeMobileMenu()" class="block py-1 hover:text-brand transition">Privacy Policy (DPDP 2023)</a>
      </div>
    </nav>

    <!-- Sidebar Footer: Theme Switcher & Brand Tagline -->
    <div class="p-4 border-t border-line bg-bg/50 flex flex-col gap-3">
      @if($themeToggleEnabled)
      <div class="flex items-center justify-between">
        <span class="text-xs text-mute font-medium">Appearance</span>
        <button type="button" onclick="window.toggleTheme()" class="flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-line bg-surface text-xs font-bold text-ink hover:border-brand transition shadow-2xs">
          <span id="sidebarThemeIcon">🌙</span>
          <span id="sidebarThemeLabel">Switch Mode</span>
        </button>
      </div>
      @endif
      <p class="text-[10px] text-mute text-center font-medium">
        {{ $s('brand_tagline', 'Born in London • Crafted for Your Daily Ritual') }}
      </p>
    </div>
  </aside>


<!-- ========================================== -->
<!-- 5. SHOPPING CART DRAWER (Slide-over)      -->
<!-- ========================================== -->
<div id="cartDrawerBackdrop" class="fixed inset-0 bg-black/50 z-50 hidden opacity-0 transition-opacity duration-300" onclick="window.closeCart()"></div>
<aside id="cartDrawer" class="fixed top-0 right-0 h-full h-[100dvh] w-full sm:w-[440px] bg-surface z-50 shadow-2xl flex flex-col transform translate-x-full transition-transform duration-300 ease-in-out border-l border-line">
  <div class="px-4 py-3 sm:px-5 sm:py-4 border-b border-line flex items-center justify-between">
    <div class="flex items-center gap-2">
      <h2 class="font-display font-bold text-lg sm:text-xl text-ink">{{ $s('cart_title', 'Your Shopping Cart') }}</h2>
      <span id="drawerBadge" class="bg-bg text-mute border border-line text-xs font-bold px-2 py-0.5 rounded-full">0</span>
    </div>
    <button type="button" onclick="window.closeCart()" class="p-1.5 sm:p-2 rounded-full hover:bg-bg text-mute hover:text-ink transition" aria-label="Close cart">
      <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>
  </div>

  <div class="px-4 py-2 sm:px-5 sm:py-2.5 bg-bg border-b border-line text-xs">
    <div class="flex justify-between font-bold mb-1">
      <span id="freeShipText">Add ₹{{ $freeMin }} for free express shipping</span>
      <span id="freeShipStatus">🚚</span>
    </div>
    <div class="h-1.5 sm:h-2 rounded-full bg-surface border border-line overflow-hidden">
      <div id="freeShipBar" class="h-full bg-brand transition-all duration-300" style="width: 0%"></div>
    </div>
  </div>

  <div id="cartItemsList" class="flex-1 overflow-y-auto overscroll-contain px-4 py-2 sm:px-5 sm:py-3 divide-y divide-line">
    <!-- Populated by JS -->
  </div>

  <div class="p-4 sm:p-5 border-t border-line bg-surface space-y-2.5 sm:space-y-3">
    @if($sBool('cart_coupons_enabled', true))
    <div>
      <div class="flex gap-2">
        <input type="text" id="couponInput" placeholder="Discount code (e.g. {{ $welcomeCoupon }})" class="flex-1 rounded-xl border border-line bg-bg px-3 py-1.5 sm:py-2 text-xs uppercase focus:outline-none focus:border-brand">
        <button type="button" onclick="window.applyCoupon()" class="bg-brand text-brandink px-3.5 sm:px-4 py-1.5 sm:py-2 rounded-xl text-xs font-bold hover:opacity-90 transition shrink-0">Apply</button>
      </div>
      <p id="couponMsg" class="text-[11px] font-bold hidden"></p>
      <p id="couponSubNote" class="mt-1 text-[11px] text-mute leading-snug hidden"></p>
    </div>
    @endif

    <dl class="text-xs space-y-1 sm:space-y-1.5 pt-2 border-t border-line">
      <div class="flex justify-between text-mute"><dt>Subtotal</dt><dd id="cartSubtotal" class="font-bold text-ink">₹0</dd></div>
      <div id="cartDiscountRow" class="flex justify-between text-brand font-bold hidden"><dt id="cartDiscountLbl">Discount</dt><dd id="cartDiscountVal">−₹0</dd></div>
      <div class="flex justify-between text-mute"><dt>{{ $s('cart_shipping_label', 'Pan-India Express (1-2 Days)') }}</dt><dd id="cartShippingVal" class="font-bold text-ink">₹{{ $stdShip }}</dd></div>
      <div class="flex justify-between text-sm sm:text-base font-extrabold text-ink pt-1.5 sm:pt-2 border-t border-line"><dt>Estimated Total</dt><dd id="cartTotalVal">₹0</dd></div>
    </dl>

    @if($sBool('cart_policy_enabled', true))
    <div class="rounded-xl bg-bg border border-line px-3 py-2 text-[11px] text-mute leading-snug">
      <div class="flex items-center justify-between gap-2">
        <span class="font-bold text-ink">🛡️ {{ $s('cart_policy_title', 'Shipping & Return Guarantee') }}</span>
        <a href="#terms" onclick="window.closeCart()" class="text-brand font-bold underline shrink-0">Policy &rarr;</a>
      </div>
      <p class="mt-0.5">{{ $s('cart_policy_text') }}</p>
    </div>
    @endif

    <div class="pt-1 space-y-2">
      <button type="button" onclick="window.openCheckout()" class="w-full bg-brand text-brandink font-bold py-2.5 sm:py-3 rounded-full text-xs sm:text-sm shadow hover:opacity-95 transition">
        Proceed to Checkout &rarr;
      </button>
      @if($sBool('cart_whatsapp_enabled', true))

      @endif
    </div>
  </div>
</aside>


<!-- ========================================== -->
<!-- 5. FAQS PAGE VIEW (Dedicated View)         -->
<!-- ========================================== -->
<main id="faqsView" hidden class="flex-1 max-w-5xl mx-auto px-5 py-10 w-full animate-fade-in">
  <!-- Breadcrumb -->
  <p class="text-sm text-mute mb-6 flex items-center gap-2">
    <a href="#" class="underline hover:text-ink">Home</a>
    <span>/</span>
    <span class="text-ink font-bold">Frequently Asked Questions</span>
  </p>

  <div class="max-w-2xl mb-8">
    <span class="inline-block bg-accent text-ink text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full mb-3">Help & Guidance</span>
    <h1 class="font-display font-bold text-3xl sm:text-5xl leading-tight text-ink">Frequently Asked Questions</h1>
    <p class="mt-3 text-mute text-sm sm:text-base leading-relaxed">
      Find quick answers to common questions about our Nespresso® compatible pods, brewing suggestions, Pan-India delivery, and flexible subscriptions.
    </p>
  </div>

  <!-- Category Filter Pills -->
  @php
    $coffeeFaqs = $faqs->where('category', 'coffee');
    $ordersFaqs = $faqs->where('category', 'orders');
    $subsFaqs = $faqs->where('category', 'subs');
  @endphp
  <div class="flex flex-wrap gap-2.5 pb-6 border-b border-line mb-8">
    <button type="button" onclick="window.filterFaqCategory('all')" class="faq-filter-btn active px-4 py-2 rounded-full text-xs font-bold border transition bg-brand text-brandink border-brand" data-category="all">All Questions ({{ $faqs->count() }})</button>
    <button type="button" onclick="window.filterFaqCategory('coffee')" class="faq-filter-btn px-4 py-2 rounded-full text-xs font-bold border border-line bg-surface hover:border-brand text-ink transition" data-category="coffee">☕ The Coffee Stuff ({{ $coffeeFaqs->count() }})</button>
    <button type="button" onclick="window.filterFaqCategory('orders')" class="faq-filter-btn px-4 py-2 rounded-full text-xs font-bold border border-line bg-surface hover:border-brand text-ink transition" data-category="orders">📦 Orders & Delivery ({{ $ordersFaqs->count() }})</button>
    <button type="button" onclick="window.filterFaqCategory('subs')" class="faq-filter-btn px-4 py-2 rounded-full text-xs font-bold border border-line bg-surface hover:border-brand text-ink transition" data-category="subs">🔄 Subscriptions ({{ $subsFaqs->count() }})</button>
  </div>

  <!-- FAQs List with Categories -->
  <div class="space-y-10">
    @foreach([['key' => 'coffee', 'icon' => '☕', 'title' => 'The Coffee Stuff', 'items' => $coffeeFaqs], ['key' => 'orders', 'icon' => '📦', 'title' => 'Orders & Delivery', 'items' => $ordersFaqs], ['key' => 'subs', 'icon' => '🔄', 'title' => 'Subscriptions', 'items' => $subsFaqs]] as $grp)
    @if($grp['items']->count() > 0)
    <div class="faq-cat-group space-y-4" data-category="{{ $grp['key'] }}">
      <div class="flex items-center gap-2.5 pb-2 border-b border-line">
        <span class="text-xl">{{ $grp['icon'] }}</span>
        <h2 class="font-display font-bold text-xl sm:text-2xl text-ink">{{ $grp['title'] }}</h2>
        <span class="text-xs bg-bg text-mute font-bold px-2 py-0.5 rounded-full border border-line">{{ $grp['items']->count() }} questions</span>
      </div>
      <div class="space-y-3">
        @foreach($grp['items'] as $faq)
        <details class="group faq-item bg-surface rounded-2xl border border-line p-5 transition-all hover:border-brand shadow-sm" data-category="{{ $grp['key'] }}" {{ $faq->is_default_open ? 'open' : '' }}>
          <summary class="flex justify-between items-center font-bold text-sm sm:text-base text-ink select-none cursor-pointer list-none gap-4">
            <span>{{ $faq->question }}</span>
            <span class="w-7 h-7 rounded-full bg-bg border border-line flex items-center justify-center shrink-0 text-mute group-open:text-brand group-open:bg-brand/10 group-open:rotate-180 transition-all duration-200">
              <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" /></svg>
            </span>
          </summary>
          <div class="mt-3 text-xs sm:text-sm text-mute leading-relaxed pt-3 border-t border-line/60">
            {{ $faq->answer }}
          </div>
        </details>
        @endforeach
      </div>
    </div>
    @endif
    @endforeach
  </div>

  <!-- Still Curious Banner -->
  <div class="mt-14 rounded-3xl bg-brand text-brandink p-8 sm:p-10 flex flex-col md:flex-row items-center justify-between gap-6 shadow-xl relative overflow-hidden">
    <div class="space-y-2 text-center md:text-left z-10">
      <span class="inline-block bg-accent text-ink text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full">Still Curious?</span>
      <h2 class="font-display font-bold text-2xl sm:text-3xl text-brandink">Can't find what you're looking for?</h2>
      <p class="text-sm opacity-90 max-w-lg leading-relaxed">
        We're happy to help you find your perfect cup.
      </p>
    </div>
    <div class="z-10 shrink-0 flex flex-wrap items-center justify-center gap-3">
      <a href="#contact" class="inline-flex items-center gap-2 bg-accent text-ink font-bold text-sm px-6 py-3.5 rounded-full shadow hover:opacity-95 transition">
        <span>Get in touch with our team</span> &rarr;
      </a>
      <a href="https://wa.me/{{ $waNum }}?text=Hello%20Orelli%20Team%2C%20I%20have%20a%20question%20about%20your%20coffee" target="_blank" rel="noopener" class="inline-flex items-center gap-2 border-2 border-white/40 text-brandink hover:bg-white/10 font-bold text-xs px-5 py-3.5 rounded-full transition">
        <span>💬</span> WhatsApp Us
      </a>
    </div>
    <div class="absolute -right-10 -bottom-10 w-48 h-48 rounded-full bg-white/5 pointer-events-none"></div>
  </div>
</main>


<!-- ========================================== -->
<!-- 6. TERMS & CONDITIONS VIEW                -->
<!-- ========================================== -->
<main id="termsView" hidden class="flex-1 max-w-4xl mx-auto px-5 py-10 w-full animate-fade-in">
  <p class="text-sm text-mute mb-6 flex items-center gap-2">
    <a href="#" class="underline hover:text-ink">Home</a>
    <span>/</span>
    <span class="text-ink font-bold">Terms & Conditions</span>
  </p>

  <div class="mb-8">
    <span class="inline-block bg-accent text-ink text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full mb-3">Legal & Compliance</span>
    <h1 class="font-display font-bold text-3xl sm:text-5xl leading-tight text-ink">Terms & Conditions</h1>
    <p class="mt-2 text-xs text-mute">Effective Date: {{ $s('legal_effective_date', 'November 2026') }} • Brand: {{ $s('company_legal_name', 'ORELLI (ECOMIRAI LLP)') }}</p>
  </div>

  <div class="space-y-8 text-sm text-mute leading-relaxed bg-surface border border-line rounded-3xl p-6 sm:p-10 shadow-sm divide-y divide-line">
    <div>
      <p class="text-ink font-medium">Welcome to {{ $s('brand_full_name', 'ORELLI') }}. By accessing or purchasing from our website, you agree to comply with and be bound by the following Terms & Conditions.</p>
    </div>

    @foreach($termsSections as $sec)
    <div class="pt-6 space-y-2">
      <h3 class="font-display font-bold text-lg text-ink">{{ $sec['title'] ?? '' }}</h3>
      <p>{{ $sec['body'] ?? '' }}</p>
    </div>
    @endforeach

    <div class="pt-6 space-y-2 text-xs">
      <p>For shipping, damaged capsules, or refund claims, contact <a href="mailto:{{ $supportEmail }}" class="text-brand underline font-bold">{{ $supportEmail }}</a>. Exclusive jurisdiction: {{ $s('legal_jurisdiction', 'Mumbai, Maharashtra') }}.</p>
    </div>
  </div>
</main>

<!-- ========================================== -->
<!-- 7. PRIVACY POLICY VIEW                    -->
<!-- ========================================== -->
<main id="privacyView" hidden class="flex-1 max-w-4xl mx-auto px-5 py-10 w-full animate-fade-in">
  <p class="text-sm text-mute mb-6 flex items-center gap-2">
    <a href="#" class="underline hover:text-ink">Home</a>
    <span>/</span>
    <span class="text-ink font-bold">Privacy Policy</span>
  </p>

  <div class="mb-8">
    <span class="inline-block bg-accent text-ink text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full mb-3">DPDP Act, 2023 Compliant</span>
    <h1 class="font-display font-bold text-3xl sm:text-5xl leading-tight text-ink">Privacy Policy</h1>
    <p class="mt-2 text-xs text-mute">Effective Date: {{ $s('legal_effective_date', 'November 2026') }} • Brand: {{ $s('company_legal_name', 'ORELLI (ECOMIRAI LLP)') }}</p>
  </div>

  <div class="space-y-8 text-sm text-mute leading-relaxed bg-surface border border-line rounded-3xl p-6 sm:p-10 shadow-sm divide-y divide-line">
    <div>
      <p class="text-ink font-medium">At {{ $s('brand_full_name', 'ORELLI') }}, we respect your privacy and are committed to protecting your personal data in accordance with the Digital Personal Data Protection (DPDP) Act, 2023.</p>
    </div>

    @foreach($privacySections as $pSec)
    <div class="pt-6 space-y-2">
      <h3 class="font-display font-bold text-lg text-ink">{{ $pSec['title'] ?? '' }}</h3>
      <p>{{ $pSec['body'] ?? '' }}</p>
    </div>
    @endforeach

    <div class="pt-6 space-y-2">
      <h3 class="font-display font-bold text-lg text-ink">Grievance Officer & Contact Details</h3>
      <p>In accordance with the Information Technology Act, 2000, and Consumer Protection (E-Commerce) Rules, 2020, please contact our Grievance Officer for any queries or concerns:</p>
      <div class="mt-3 p-4 rounded-2xl bg-bg border border-line text-xs space-y-1 text-ink">
        <p><strong>Brand Name:</strong> {{ $s('company_legal_name', 'ORELLI (ECOMIRAI LLP)') }}</p>
        <p><strong>Grievance Officer:</strong> {{ $s('grievance_officer_name', 'Sahil Nathani') }}</p>
        <p><strong>Email:</strong> {{ $s('grievance_officer_email', 'info@ecomirai.co') }}</p>
        <p><strong>Address:</strong> {{ $s('address') }}</p>
        <p class="text-mute pt-1">Response Time: Acknowledged within 48 hours; resolved within 15 business days.</p>
      </div>
    </div>
  </div>
</main>

<!-- ========================================== -->
<!-- 4D. FULL CUSTOMER ACCOUNT HUB (#account)   -->
<!-- ========================================== -->
<main id="accountView" hidden class="flex-1 max-w-6xl mx-auto px-4 sm:px-5 py-4 sm:py-5 w-full animate-fade-in">
  <p class="text-xs text-mute mb-3 flex items-center gap-2">
    <a href="#" class="underline hover:text-ink">Home</a>
    <span>/</span>
    <span class="text-ink font-bold">My Account</span>
  </p>

  <!-- Guest Prompt if not logged in -->
  <div id="accGuestCard" class="hidden rounded-2xl border border-line bg-surface p-6 sm:p-8 text-center shadow-sm max-w-xl mx-auto my-6">
    <div class="w-14 h-14 rounded-2xl bg-brand text-brandink flex items-center justify-center text-2xl mx-auto mb-3 shadow">☕</div>
    <h1 class="font-display font-bold text-xl sm:text-2xl text-ink">Sign in to Your Orelli Account</h1>
    <p class="mt-1.5 text-xs sm:text-sm text-mute">Track orders, download GST invoices, manage capsule subscriptions, and access your saved addresses.</p>
    <button type="button" onclick="window.handleAuthClick()" class="mt-4 bg-brand text-brandink px-6 py-2.5 rounded-full text-xs sm:text-sm font-bold shadow hover:opacity-95 transition">
      Login with Mobile &amp; OTP →
    </button>
  </div>

  <!-- Authenticated Account Dashboard -->
  <div id="accMainContent" class="space-y-4">
    <!-- Hero Account Header -->
    <section class="rounded-2xl border border-line bg-surface px-4 py-3.5 sm:px-5 sm:py-4 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <div id="accHeroAvatar" class="w-12 h-12 rounded-xl bg-brand text-brandink flex items-center justify-center font-display font-bold text-lg shadow-sm shrink-0">
          O
        </div>
        <div>
          <div class="flex flex-wrap items-center gap-2">
            <h1 id="accHeroName" class="font-display font-bold text-xl sm:text-2xl text-ink">Welcome back</h1>
            <span class="bg-accent/25 border border-accent/40 text-ink text-[10px] font-extrabold px-2 py-0.5 rounded-full">Orelli Coffee Club</span>
          </div>
          <p id="accHeroMeta" class="text-xs text-mute mt-0.5"></p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <a href="#series" class="border border-line bg-bg hover:border-brand text-ink px-3.5 py-1.5 rounded-full text-xs font-bold transition">
          Shop Capsules →
        </a>
        <button type="button" onclick="window.logout()" class="border border-brandred/30 text-brandred hover:bg-brandred/10 px-3.5 py-1.5 rounded-full text-xs font-bold transition">
          Sign Out
        </button>
      </div>
    </section>

    <!-- Account KPI Cards -->
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
      <div class="rounded-xl border border-line bg-surface px-3.5 py-2.5 shadow-2xs">
        <p class="text-[10px] font-bold uppercase tracking-wider text-mute">Total Orders</p>
        <p id="accStatOrders" class="text-xl font-display font-bold text-ink mt-0.5">0</p>
        <p class="text-[10px] text-mute">All-time orders placed</p>
      </div>
      <div class="rounded-xl border border-line bg-surface px-3.5 py-2.5 shadow-2xs">
        <p class="text-[10px] font-bold uppercase tracking-wider text-mute">Total Spent</p>
        <p id="accStatSpent" class="text-xl font-display font-bold text-ink mt-0.5">₹0</p>
        <p class="text-[10px] text-mute">Verified &amp; paid orders</p>
      </div>
      <div class="rounded-xl border border-line bg-surface px-3.5 py-2.5 shadow-2xs">
        <p class="text-[10px] font-bold uppercase tracking-wider text-mute">Auto-Refill Plans</p>
        <p id="accStatSubs" class="text-xl font-display font-bold text-brand mt-0.5">0</p>
        <p class="text-[10px] text-mute">Active capsule subscriptions</p>
      </div>
      <div class="rounded-xl border border-line bg-surface px-3.5 py-2.5 shadow-2xs">
        <p class="text-[10px] font-bold uppercase tracking-wider text-mute">Orelli Beans Balance</p>
        <p id="accStatBeans" class="text-xl font-display font-bold text-brand mt-0.5">150 Beans</p>
        <p id="accStatBeansWorth" class="text-[10px] text-mute">Worth ₹150 club value</p>
      </div>
    </section>

    <!-- Tab Navigation -->
    <div class="flex flex-wrap gap-1.5 border-b border-line pb-2.5" role="tablist">
      <button type="button" data-acctab="orders" onclick="window.switchAccountTab('orders')" class="accTabBtn px-3.5 py-1.5 rounded-full text-xs font-bold transition bg-brand text-brandink shadow-xs">
        📦 My Orders &amp; Invoices
      </button>
      <button type="button" data-acctab="subs" onclick="window.switchAccountTab('subs')" class="accTabBtn px-3.5 py-1.5 rounded-full text-xs font-bold transition bg-surface border border-line text-ink hover:border-brand">
        🔄 Subscriptions
      </button>
      <button type="button" data-acctab="addresses" onclick="window.switchAccountTab('addresses')" class="accTabBtn px-3.5 py-1.5 rounded-full text-xs font-bold transition bg-surface border border-line text-ink hover:border-brand">
        📍 Saved Addresses
      </button>
      <button type="button" data-acctab="profile" onclick="window.switchAccountTab('profile')" class="accTabBtn px-3.5 py-1.5 rounded-full text-xs font-bold transition bg-surface border border-line text-ink hover:border-brand">
        👤 Profile &amp; Rewards
      </button>
    </div>

    <!-- TAB 1: ORDERS & TRACKING -->
    <section id="accPanel-orders" class="space-y-3">
      <div id="accOrderFilterBar" class="rounded-xl border border-line bg-surface p-2.5 sm:p-3 flex flex-col sm:flex-row gap-2.5 items-stretch sm:items-center justify-between">
        <input type="text" id="accOrderSearch" oninput="window.accOrderPage=1; window.renderAccountView();" placeholder="Search by Order # (e.g. ORL-4224), blend name, or city..." class="flex-1 rounded-xl border border-line bg-bg px-3.5 py-2 text-xs focus:outline-none focus:border-brand">
        <select id="accOrderStatusFilter" onchange="window.accOrderPage=1; window.renderAccountView();" class="rounded-xl border border-line bg-bg px-3 py-2 text-xs font-bold text-ink">
          <option value="all">All Order Statuses</option>
          <option value="Processing (Express 1-2 Days)">Processing</option>
          <option value="Dispatched">Dispatched</option>
          <option value="Out for Delivery">Out for Delivery</option>
          <option value="Delivered">Delivered</option>
          <option value="Cancelled">Cancelled</option>
        </select>
      </div>
      <div id="accOrdersRichList">
        <!-- Populated by JS (List by default; click row for full detail) -->
      </div>
      <div id="accOrderDetailBox" class="hidden">
        <!-- Populated by JS when an order is clicked -->
      </div>
    </section>

    <!-- TAB 2: SUBSCRIPTIONS MANAGER -->
    <section id="accPanel-subs" class="hidden space-y-4">
      <div class="rounded-2xl border border-line bg-surface p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h2 class="font-display font-bold text-xl text-ink">Your Capsule Subscriptions</h2>
          <p class="text-xs text-mute mt-0.5">Change delivery cadence, pause deliveries while travelling, resume, or cancel anytime with 1 click.</p>
        </div>
        <a href="#series" class="bg-brand text-brandink px-4 py-2 rounded-full text-xs font-bold shrink-0 text-center">+ Start New Subscription</a>
      </div>
      <div id="accSubsList" class="space-y-3">
        <!-- Populated by JS -->
      </div>
    </section>

    <!-- TAB 3: SAVED ADDRESSES BOOK -->
    <section id="accPanel-addresses" class="hidden space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <h2 class="font-display font-bold text-xl text-ink">Delivery Address Book</h2>
          <p class="text-xs text-mute">Manage Home, Office, or Gifting addresses for 1-click checkout.</p>
        </div>
        <button type="button" onclick="window.openAddressForm()" class="bg-brand text-brandink px-4 py-2 rounded-full text-xs font-bold shadow hover:opacity-95 transition">
          + Add New Address
        </button>
      </div>

      <form id="accAddressForm" onsubmit="window.saveAddressBookEntry(event)" class="hidden rounded-2xl border border-brand bg-surface p-5 space-y-3 shadow-sm">
        <input type="hidden" id="addrEditId" value="">
        <div class="flex items-center justify-between">
          <h3 id="addrFormTitle" class="font-bold text-sm text-ink">Add Delivery Address</h3>
          <button type="button" onclick="window.closeAddressForm()" class="text-xs text-mute hover:text-ink font-bold">✕ Cancel</button>
        </div>
        <div class="grid sm:grid-cols-3 gap-3 text-xs">
          <div>
            <label class="block font-bold text-mute mb-1">Address Label</label>
            <select id="addrLabel" class="w-full rounded-lg border border-line bg-bg px-3 py-2 font-bold">
              <option value="Home">Home</option>
              <option value="Office">Office</option>
              <option value="Other">Other</option>
            </select>
          </div>
          <div>
            <label class="block font-bold text-mute mb-1">Recipient Full Name</label>
            <input type="text" id="addrName" required placeholder="Full Name" class="w-full rounded-lg border border-line bg-bg px-3 py-2">
          </div>
          <div>
            <label class="block font-bold text-mute mb-1">Mobile Phone</label>
            <input type="tel" id="addrPhone" required placeholder="10-digit mobile" class="w-full rounded-lg border border-line bg-bg px-3 py-2">
          </div>
        </div>
        <div class="grid sm:grid-cols-3 gap-3 text-xs">
          <div class="sm:col-span-2">
            <label class="block font-bold text-mute mb-1">Flat / House No., Building, Street</label>
            <input type="text" id="addrLine" required placeholder="House/Flat No, Apartment, Street" class="w-full rounded-lg border border-line bg-bg px-3 py-2">
          </div>
          <div>
            <label class="block font-bold text-mute mb-1">Landmark (Optional)</label>
            <input type="text" id="addrLandmark" placeholder="Near..." class="w-full rounded-lg border border-line bg-bg px-3 py-2">
          </div>
        </div>
        <div class="grid sm:grid-cols-3 gap-3 text-xs items-end">
          <div>
            <label class="block font-bold text-mute mb-1">City</label>
            <input type="text" id="addrCity" required placeholder="City" class="w-full rounded-lg border border-line bg-bg px-3 py-2">
          </div>
          <div>
            <label class="block font-bold text-mute mb-1">PIN Code</label>
            <input type="text" id="addrPin" required placeholder="PIN Code" inputmode="numeric" maxlength="6" pattern="[1-9][0-9]{5}" title="6-digit PIN code" class="w-full rounded-lg border border-line bg-bg px-3 py-2">
          </div>
          <div>
            <label for="addrState" class="block font-bold text-mute mb-1">State</label>
            <select id="addrState" required class="w-full rounded-lg border border-line bg-bg px-3 py-2">
              <option value="">Select state</option>
              @foreach(\App\Support\IndianAddress::STATES as $stateName)
              <option value="{{ $stateName }}">{{ $stateName }}</option>
              @endforeach
            </select>
          </div>
          <label class="flex items-center gap-2 py-2 font-bold text-ink cursor-pointer">
            <input type="checkbox" id="addrDefault" class="accent-brand rounded">
            <span>Set as Default Address</span>
          </label>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="window.closeAddressForm()" class="px-4 py-2 rounded-full border border-line text-xs font-bold">Cancel</button>
          <button type="submit" class="px-5 py-2 rounded-full bg-brand text-brandink text-xs font-bold shadow">Save Address</button>
        </div>
      </form>

      <div id="accAddressGrid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <!-- Populated by JS -->
      </div>
    </section>

    <!-- TAB 4: PROFILE & REWARDS -->
    <section id="accPanel-profile" class="hidden grid lg:grid-cols-2 gap-6">
      <form onsubmit="window.saveCustomerProfile(event)" class="rounded-2xl border border-line bg-surface p-6 space-y-4 shadow-sm">
        <div>
          <h2 class="font-display font-bold text-xl text-ink">Personal Information</h2>
          <p class="text-xs text-mute mt-0.5">Update your default contact &amp; delivery profile.</p>
        </div>
        <div class="space-y-3 text-xs">
          <div>
            <label class="block font-bold text-mute mb-1">Verified Mobile Number</label>
            <input type="text" id="profPhoneDisplay" disabled class="w-full rounded-lg border border-line bg-bg/60 px-3 py-2 text-mute font-mono">
          </div>
          <div>
            <label class="block font-bold text-mute mb-1">Full Name</label>
            <input type="text" id="profName" required placeholder="Your Full Name" class="w-full rounded-lg border border-line bg-bg px-3 py-2">
          </div>
          <div>
            <label class="block font-bold text-mute mb-1">Email Address</label>
            <input type="email" id="profEmail" placeholder="you@email.com" class="w-full rounded-lg border border-line bg-bg px-3 py-2">
          </div>
          <div>
            <label class="block font-bold text-mute mb-1">Default Shipping Address</label>
            <textarea id="profAddress" required rows="2" placeholder="Complete Street Address" class="w-full rounded-lg border border-line bg-bg px-3 py-2"></textarea>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-bold text-mute mb-1">City</label>
              <input type="text" id="profCity" required placeholder="City" class="w-full rounded-lg border border-line bg-bg px-3 py-2">
            </div>
            <div>
              <label class="block font-bold text-mute mb-1">PIN Code</label>
              <input type="text" id="profPincode" required placeholder="PIN Code" inputmode="numeric" maxlength="6" pattern="[1-9][0-9]{5}" title="6-digit PIN code" class="w-full rounded-lg border border-line bg-bg px-3 py-2">
            </div>
            <div class="col-span-2">
              <label for="profState" class="block font-bold text-mute mb-1">State</label>
              <select id="profState" required class="w-full rounded-lg border border-line bg-bg px-3 py-2">
                <option value="">Select state</option>
                @foreach(\App\Support\IndianAddress::STATES as $stateName)
                <option value="{{ $stateName }}">{{ $stateName }}</option>
                @endforeach
              </select>
            </div>
          </div>
        </div>
        <button type="submit" class="bg-brand text-brandink px-6 py-2.5 rounded-full text-xs font-bold shadow hover:opacity-95 transition">
          Save Profile Details
        </button>
      </form>

      <div class="rounded-2xl border border-line bg-surface p-6 space-y-4 shadow-sm">
        <div class="flex items-center justify-between">
          <div>
            <h2 class="font-display font-bold text-xl text-ink">Orelli Coffee Club Rewards</h2>
            <p class="text-xs text-mute mt-0.5">Earn Beans automatically every time you brew with us.</p>
          </div>
          <span id="accProfileBeansBadge" class="bg-brand text-brandink text-xs font-extrabold px-3 py-1.5 rounded-full shadow">150 Beans</span>
        </div>
        <div class="p-4 rounded-2xl bg-bg border border-line space-y-2 text-xs">
          <div class="flex justify-between font-bold text-ink">
            <span>Welcome Club Bonus</span>
            <span class="text-brand">+150 Beans</span>
          </div>
          <div class="flex justify-between text-mute">
            <span>Completed Express Order</span>
            <span class="font-bold text-ink">+10 Beans per order</span>
          </div>
          <div class="flex justify-between text-mute border-t border-line pt-2 mt-2">
            <span>Estimated Reward Value</span>
            <span id="accProfileBeansValue" class="font-bold text-brand">₹150 Value</span>
          </div>
        </div>
        <p class="text-[11px] text-mute leading-relaxed">
          Need assistance with an order, bulk GST invoice, or capsule recycling pickup? Reach out on <a href="#contact" class="underline text-brand font-bold">Customer Concierge</a> or WhatsApp anytime.
        </p>
      </div>
    </section>
  </div>
</main>

<!-- ========================================== -->
<!-- 6. MOBILE NUMBER & OTP LOGIN MODAL        -->
<!-- ========================================== -->
<div id="authModal" class="fixed inset-0 bg-black/60 z-50 hidden flex items-center justify-center p-4">
  <div class="bg-surface rounded-3xl max-w-md w-full border border-line shadow-2xl p-6 sm:p-8 animate-fade-in relative">
    <button type="button" onclick="window.closeModal('authModal')" class="absolute top-5 right-5 p-2 rounded-full hover:bg-bg text-mute hover:text-ink">✕</button>

    <div id="authStep1">
      <div class="w-12 h-12 rounded-2xl bg-brand text-brandink flex items-center justify-center text-xl font-bold mb-4 shadow-sm">
        📱
      </div>
      <h2 class="font-display font-bold text-2xl text-ink">Login or Sign Up</h2>
      <p class="text-xs text-mute mt-1">Enter your 10-digit mobile number to receive an instant OTP{{ $sBool('wa_otp_enabled', false) ? ' on WhatsApp' : '' }}.</p>

      <form onsubmit="window.handleSendOtp(event)" class="mt-6 space-y-4">
        <div>
          <label class="block text-xs font-bold text-mute mb-1">Mobile Number</label>
          <div class="flex items-center rounded-xl border border-line bg-bg overflow-hidden focus-within:border-brand">
            <span class="px-3.5 py-2.5 text-xs font-bold text-ink bg-line/40 border-r border-line">+91</span>
            <input type="tel" required id="authMobileInput" maxlength="10" placeholder="98765 43210" class="flex-1 px-4 py-2.5 text-sm bg-transparent focus:outline-none font-medium">
          </div>
        </div>

        <p class="text-[11px] text-mute leading-snug">
          By proceeding, you agree to Orelli's Terms of Service and Privacy Policy.
        </p>

        <button type="submit" class="w-full bg-brand text-brandink font-bold py-3.5 rounded-full text-sm shadow hover:opacity-95 transition">
          Get OTP &rarr;
        </button>
      </form>
    </div>

    <div id="authStep2" class="hidden">
      <div class="w-12 h-12 rounded-2xl bg-accent text-ink flex items-center justify-center text-xl font-bold mb-4 shadow-sm">
        🔒
      </div>
      <h2 class="font-display font-bold text-2xl text-ink">Verify with OTP</h2>
      <p class="text-xs text-mute mt-1">
        Enter the 4-digit code sent to <span id="authOtpTarget" class="font-bold text-ink">+91 98765 43210</span>
        <button type="button" onclick="window.backToMobileStep()" class="text-brand underline ml-1">Change</button>
      </p>

      <div id="otpHintBox" class="hidden my-4 p-2.5 rounded-xl bg-accent/20 border border-accent/40 text-xs text-ink text-center font-medium">
        💡 Test OTP: <strong id="otpDemoCode" class="font-mono font-bold">----</strong>
      </div>

      <form onsubmit="window.handleVerifyOtp(event)" class="space-y-4">
        <div class="flex justify-center gap-3 my-4">
          <input type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" maxlength="4" id="otp1" aria-label="OTP digit 1" class="otp-box w-12 h-14 text-center font-display font-extrabold text-2xl rounded-2xl border-2 border-line bg-bg focus:outline-none focus:border-brand" autofocus>
          <input type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="off" maxlength="1" id="otp2" aria-label="OTP digit 2" class="otp-box w-12 h-14 text-center font-display font-extrabold text-2xl rounded-2xl border-2 border-line bg-bg focus:outline-none focus:border-brand">
          <input type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="off" maxlength="1" id="otp3" aria-label="OTP digit 3" class="otp-box w-12 h-14 text-center font-display font-extrabold text-2xl rounded-2xl border-2 border-line bg-bg focus:outline-none focus:border-brand">
          <input type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="off" maxlength="1" id="otp4" aria-label="OTP digit 4" class="otp-box w-12 h-14 text-center font-display font-extrabold text-2xl rounded-2xl border-2 border-line bg-bg focus:outline-none focus:border-brand">
        </div>

        <div class="flex items-center justify-between text-xs">
          <span id="otpTimerText" class="text-mute">Resend OTP in <span id="otpCountdown">28</span>s</span>
          <button type="button" id="resendOtpBtn" onclick="window.resendOtp()" class="font-bold text-brand hover:underline hidden">Resend Code</button>
        </div>

        <button type="submit" class="w-full bg-brand text-brandink font-bold py-3.5 rounded-full text-sm shadow hover:opacity-95 transition">
          Verify & Log In
        </button>
      </form>
    </div>
  </div>
</div>


<!-- ========================================== -->
<!-- 10. COFFEE SOULMATE MATCH QUIZ MODAL       -->
<!-- ========================================== -->
<div id="quizModal" class="fixed inset-0 bg-black/80 backdrop-blur-md z-50 hidden flex items-center justify-center p-3 sm:p-5 animate-fade-in" onclick="if(event.target === this) window.closeQuizModal()">
  <div class="bg-surface border border-line rounded-3xl w-full max-w-xl max-h-[92vh] flex flex-col shadow-2xl overflow-hidden relative text-ink">
    
    <!-- Modal Header -->
    <div class="px-5 py-4 border-b border-line flex items-center justify-between bg-bg/60">
      <div class="flex items-center gap-2.5">
        <span class="w-8 h-8 rounded-full bg-brand text-brandink flex items-center justify-center text-sm font-bold shadow-sm">✨</span>
        <div>
          <h3 class="font-display font-bold text-base sm:text-lg text-ink leading-tight">Coffee Soulmate Match</h3>
          <p id="quizStepIndicator" class="text-[11px] text-mute font-medium">45-Second Sensory Calibration</p>
        </div>
      </div>
      
      <!-- Progress Bar (Visible during questions) -->
      <div id="quizProgressWrap" class="hidden flex items-center gap-2.5">
        <div class="w-20 sm:w-28 h-2 rounded-full bg-line overflow-hidden">
          <div id="quizProgressBar" class="h-full bg-brand transition-all duration-300" style="width: 20%"></div>
        </div>
        <span id="quizProgressPercent" class="text-xs font-bold text-brand">20%</span>
      </div>

      <button type="button" onclick="window.closeQuizModal()" class="p-1.5 sm:p-2 rounded-full hover:bg-bg text-mute hover:text-ink transition" aria-label="Close quiz">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
      </button>
    </div>

    <!-- Modal Content Area -->
    <div class="p-5 sm:p-7 overflow-y-auto flex-1">
      
      <!-- 1. Start Screen -->
      <div id="quizStartScreen" class="text-center py-4 space-y-6">
        <div class="w-20 h-20 mx-auto rounded-3xl bg-brand/10 border border-brand/30 flex items-center justify-center text-4xl shadow-inner animate-pulse">
          ☕
        </div>
        <div>
          <span class="inline-block bg-accent text-ink text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full mb-3">Interactive Ritual</span>
          <h2 class="font-display font-bold text-2xl sm:text-3xl text-ink">Find Your Coffee Soulmate</h2>
          <p class="mt-2.5 text-xs sm:text-sm text-mute max-w-md mx-auto leading-relaxed">
            Answer 5 simple sensory questions. Our master roaster algorithm calibrates your exact extraction, roast body, and flavor terroir.
          </p>
        </div>

        <!-- 3 Feature Badges -->
        <div class="grid grid-cols-3 gap-2 sm:gap-3 py-2 text-left">
          <div class="p-3 rounded-2xl border border-line bg-bg/50">
            <span class="text-lg block mb-1">⏱️</span>
            <p class="text-xs font-bold text-ink">45 Seconds</p>
            <p class="text-[10px] text-mute">Quick & effortless</p>
          </div>
          <div class="p-3 rounded-2xl border border-line bg-bg/50">
            <span class="text-lg block mb-1">🎯</span>
            <p class="text-xs font-bold text-ink">Precision Fit</p>
            <p class="text-[10px] text-mute">1-13 Intensity match</p>
          </div>
          <div class="p-3 rounded-2xl border border-line bg-bg/50">
            <span class="text-lg block mb-1">🎁</span>
            <p class="text-xs font-bold text-ink">Top 2 Blends</p>
            <p class="text-[10px] text-mute">Best match & runner-up</p>
          </div>
        </div>

        <div class="pt-2">
          <button type="button" onclick="window.startQuiz()" class="w-full sm:w-auto px-8 py-3.5 bg-brand text-brandink font-bold rounded-full text-sm shadow hover:opacity-95 transition">
            Start Coffee Match Ritual &rarr;
          </button>
        </div>
      </div>

      <!-- 2. Question Screen -->
      <div id="quizQuestionScreen" class="hidden space-y-5">
        <div class="flex items-center justify-between text-xs">
          <span id="quizQuestionCategory" class="font-bold uppercase tracking-wider text-brand">Question 1 of 5 • Brew Style</span>
          <span id="quizQuestionStep" class="text-mute font-medium">Single Tap</span>
        </div>
        
        <h3 id="quizQuestionText" class="font-display font-bold text-lg sm:text-xl text-ink leading-snug">
          How do you usually take your coffee?
        </h3>

        <!-- Options Container -->
        <div id="quizOptionsContainer" class="space-y-2.5 pt-1">
          <!-- Populated dynamically by JS -->
        </div>

        <!-- Back Button -->
        <div class="pt-2 flex justify-between items-center border-t border-line">
          <button id="quizBackBtn" type="button" onclick="window.prevQuizQuestion()" class="text-xs font-bold text-mute hover:text-ink flex items-center gap-1.5 py-1.5 px-3 rounded-lg hover:bg-bg transition">
            <span>&larr;</span> Previous Question
          </button>
          <span class="text-[11px] text-mute font-medium">Orelli Sommelier Calibration</span>
        </div>
      </div>

      <!-- 3. Brewing / Loading Screen -->
      <div id="quizLoadingScreen" class="hidden text-center py-12 space-y-6">
        <div class="relative w-24 h-24 mx-auto flex items-center justify-center">
          <div class="w-20 h-20 rounded-full border-4 border-line border-t-brand animate-spin"></div>
          <span class="absolute text-3xl">☕</span>
        </div>
        <div>
          <h3 class="font-display font-bold text-xl text-ink">Calibrating Your Flavor Profile...</h3>
          <p id="quizLoadingStatus" class="mt-2 text-xs text-brand font-medium">Analyzing roast body & extraction notes...</p>
        </div>
      </div>

      <!-- 4. Results Screen -->
      <div id="quizResultsScreen" class="hidden space-y-5">
        <!-- Rendered dynamically by JS with Rank #1, Rank #2, Duo Bundle, and Retake -->
      </div>

    </div>
  </div>
</div>


<!-- 8. CHECKOUT MODAL                         -->
<!-- ========================================== -->
<div id="checkoutModal" class="fixed inset-0 bg-black/60 z-50 hidden flex items-center justify-center p-4">
  <div class="bg-surface rounded-3xl max-w-lg w-full max-h-[90vh] overflow-y-auto border border-line shadow-2xl p-6 sm:p-8 animate-fade-in">
    <div class="flex items-center justify-between pb-4 border-b border-line">
      <div>
        <h2 class="font-display font-bold text-2xl text-ink">Complete Your Order</h2>
        <p class="text-xs text-mute">Pan-India Express Delivery (1-2 Days)</p>
      </div>
      <button type="button" onclick="window.closeModal('checkoutModal')" class="p-2 rounded-full hover:bg-bg text-mute hover:text-ink">✕</button>
    </div>

    <form id="checkoutForm" onsubmit="window.submitOrder(event)" class="mt-6 space-y-4">
      <div id="checkoutSavedWrap" class="hidden space-y-1.5">
        <label class="block text-xs font-bold text-mute">Quick-Fill Saved Address:</label>
        <div id="checkoutSavedPills" class="flex flex-wrap gap-1.5"></div>
      </div>

      <div>
        <label class="block text-xs font-bold text-mute mb-1">Full Name</label>
        <input type="text" required id="custName" placeholder="e.g. Dhiraj Sharma" class="w-full rounded-xl border border-line bg-bg px-4 py-2.5 text-sm focus:outline-none focus:border-brand">
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-mute mb-1">Phone Number (WhatsApp)</label>
          <input type="tel" inputmode="tel" autocomplete="tel" required id="custPhone" placeholder="Enter 10-digit mobile number" class="w-full rounded-xl border border-line bg-bg px-4 py-2.5 text-sm focus:outline-none focus:border-brand">
        </div>
        <div>
          <label class="block text-xs font-bold text-mute mb-1">Email Address</label>
          <input type="email" required id="custEmail" placeholder="you@email.com" class="w-full rounded-xl border border-line bg-bg px-4 py-2.5 text-sm focus:outline-none focus:border-brand">
        </div>
      </div>

      <div>
        <label class="block text-xs font-bold text-mute mb-1">Shipping Address</label>
        <textarea required id="custAddress" rows="2" placeholder="House/Flat No, Apartment, Street name" class="w-full rounded-xl border border-line bg-bg px-4 py-2 text-sm focus:outline-none focus:border-brand"></textarea>
      </div>

      <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
        <div>
          <label class="block text-xs font-bold text-mute mb-1">City</label>
          <input type="text" required id="custCity" placeholder="Bengaluru / Mumbai" class="w-full rounded-xl border border-line bg-bg px-4 py-2.5 text-sm focus:outline-none focus:border-brand">
        </div>
        <div>
          <label class="block text-xs font-bold text-mute mb-1">PIN Code</label>
          <input type="text" required id="custPin" placeholder="560001" autocomplete="postal-code" inputmode="numeric" maxlength="6" pattern="[1-9][0-9]{5}" title="6-digit PIN code" class="w-full rounded-xl border border-line bg-bg px-4 py-2.5 text-sm focus:outline-none focus:border-brand">
        </div>
        <div class="col-span-2 sm:col-span-1">
          <label for="custState" class="block text-xs font-bold text-mute mb-1">State</label>
          <select required id="custState" autocomplete="address-level1" class="w-full rounded-xl border border-line bg-bg px-4 py-2.5 text-sm focus:outline-none focus:border-brand">
            <option value="">Select state</option>
            @foreach(\App\Support\IndianAddress::STATES as $stateName)
            <option value="{{ $stateName }}">{{ $stateName }}</option>
            @endforeach
          </select>
        </div>
      </div>

      @php
        $payUpi = $sBool('checkout_enable_upi', true);
        $payCard = $sBool('checkout_enable_card', true);
        $payCod = $sBool('checkout_enable_cod', false);
        if (!$payUpi && !$payCard && !$payCod) { $payUpi = true; }
        $payCount = ($payUpi ? 1 : 0) + ($payCard ? 1 : 0) + ($payCod ? 1 : 0);
      @endphp
      <div>
        <div class="flex items-center justify-between mb-2">
          <label class="block text-xs font-bold text-mute">Payment Method (Razorpay Secure Checkout)</label>
          @unless($payCod)
          <span class="text-[10px] font-extrabold text-brand bg-brand/10 px-2 py-0.5 rounded-full">🔒 Prepaid Only</span>
          @endunless
        </div>
        <div class="grid {{ $payCount === 3 ? 'grid-cols-3' : ($payCount === 2 ? 'grid-cols-2' : 'grid-cols-1') }} gap-2 text-xs">
          @if($payUpi)
          <label class="payOptCard border-2 border-brand rounded-xl p-3 flex flex-col items-center justify-center gap-1 cursor-pointer bg-bg transition">
            <input type="radio" name="payMethod" value="UPI" checked onchange="window.updatePayMethodUI()" class="accent-brand">
            <span class="font-bold">UPI / QR / GPay</span>
          </label>
          @endif
          @if($payCard)
          <label class="payOptCard border {{ !$payUpi ? 'border-2 border-brand bg-bg' : 'border-line bg-surface' }} rounded-xl p-3 flex flex-col items-center justify-center gap-1 cursor-pointer transition">
            <input type="radio" name="payMethod" value="Card" @checked(!$payUpi) onchange="window.updatePayMethodUI()" class="accent-brand">
            <span class="font-bold">Cards / NetBanking</span>
          </label>
          @endif
          @if($payCod)
          <label class="payOptCard border {{ (!$payUpi && !$payCard) ? 'border-2 border-brand bg-bg' : 'border-line bg-surface' }} rounded-xl p-3 flex flex-col items-center justify-center gap-1 cursor-pointer transition">
            <input type="radio" name="payMethod" value="COD" @checked(!$payUpi && !$payCard) onchange="window.updatePayMethodUI()" class="accent-brand">
            <span class="font-bold">Cash on Del.</span>
          </label>
          @endif
        </div>
      </div>

      <div class="p-4 rounded-2xl bg-bg border border-line text-xs space-y-1.5">
        <div id="checkoutBeansRow" class="hidden flex items-center justify-between gap-2 pb-2 mb-2 border-b border-line text-xs">
          <label class="flex items-center gap-2 cursor-pointer font-semibold text-ink">
            <input type="checkbox" id="useBeansChk" class="accent-brand rounded" onchange="window.refreshCheckoutTotal && window.refreshCheckoutTotal()">
            <span>Redeem Orelli Beans (<span id="checkoutBeansAvail">0</span> = ₹<span id="checkoutBeansVal">0</span> off)</span>
          </label>
        </div>
        <div class="flex justify-between font-bold"><span>Total to Pay:</span><span id="checkoutTotalAmount">₹0</span></div>
        <p class="text-mute">{{ $s('checkout_tax_note', 'Includes all taxes and free Pan-India Express shipping (1-2 days).') }}</p>
        <p class="text-[11px] font-semibold text-brand flex items-center gap-1.5 pt-0.5">
          <span>🛡️</span>
          <span>{{ $razorpayEnabled ? 'Razorpay 256-bit Encrypted Payment • UPI, Cards & NetBanking' : 'Online Prepaid Checkout (COD is disabled)' }}</span>
        </p>
      </div>

      <p id="checkoutErrorMsg" class="hidden text-xs font-bold text-brandred" role="alert"></p>
      <button id="checkoutSubmitBtn" type="submit" class="w-full bg-brand text-brandink font-bold py-3.5 rounded-full text-sm shadow hover:opacity-95 transition">
        {{ $razorpayEnabled ? '🔒 Pay Securely with Razorpay' : 'Place Prepaid Order & Pay' }}
      </button>
    </form>
  </div>
</div>


<!-- ========================================== -->
<!-- 9. ORDER CONFIRMATION MODAL               -->
<!-- ========================================== -->
<div id="orderSuccessModal" class="fixed inset-0 bg-black/60 z-50 hidden flex items-center justify-center p-4">
  <div class="bg-surface rounded-3xl max-w-md w-full border border-line shadow-2xl p-8 text-center animate-fade-in">
    <div class="w-16 h-16 bg-brand text-brandink rounded-full flex items-center justify-center text-3xl mx-auto mb-4">
      ✓
    </div>
    <h2 class="font-display font-bold text-2xl text-ink">Order Confirmed!</h2>
    <p class="mt-2 text-sm text-mute">
      Thank you for shopping with Orelli. We are express-dispatching your fresh coffee capsules (1-2 days delivery).
    </p>
    <div class="my-5 p-4 rounded-2xl bg-bg border border-line text-left text-xs space-y-1">
      <p><span class="font-bold">Order ID:</span> <span id="confOrderId" class="font-mono text-brand font-bold">ORL-8823</span></p>
      <p><span class="font-bold">Customer:</span> <span id="confName"></span></p>
      <p><span class="font-bold">Shipping to:</span> <span id="confCity"></span></p>
      <p><span class="font-bold">Amount Paid:</span> <span id="confAmount" class="font-bold"></span></p>
    </div>
    <div class="flex flex-col sm:flex-row gap-2.5">
      <a id="confTrackOrderBtn" href="#account" onclick="window.closeSuccessModal()" class="flex-1 border border-line bg-bg hover:border-brand text-ink font-bold py-3 rounded-full text-xs text-center transition">
        Track Order &amp; Invoice →
      </a>
      <button type="button" onclick="window.closeSuccessModal()" class="flex-1 bg-brand text-brandink font-bold py-3 rounded-full text-xs">
        Continue Shopping
      </button>
    </div>
  </div>
</div>


<!-- ========================================== -->
<!-- 10. CORPORATE BULK QUOTE MODAL            -->
<!-- ========================================== -->
<div id="businessModal" class="fixed inset-0 bg-black/60 z-50 hidden flex items-center justify-center p-4">
  <div class="bg-surface rounded-3xl max-w-lg w-full border border-line shadow-2xl p-6 sm:p-8 animate-fade-in">
    <div class="flex items-center justify-between pb-4 border-b border-line">
      <div>
        <h2 class="font-display font-bold text-2xl text-ink">Corporate & B2B Inquiry</h2>
        <p class="text-xs text-mute">Wholesale coffee capsules for teams & hospitality</p>
      </div>
      <button type="button" onclick="window.closeModal('businessModal')" class="p-2 rounded-full hover:bg-bg text-mute hover:text-ink">✕</button>
    </div>
    <form id="businessForm" onsubmit="window.handleBusinessQuote(event)" class="mt-5 space-y-3.5">
      <div>
        <label class="block text-xs font-bold text-mute mb-1">Company / Organization Name</label>
        <input type="text" id="bizCompany" required placeholder="e.g. Acme Tech Innovations" class="w-full rounded-xl border border-line bg-bg px-4 py-2 text-sm focus:outline-none focus:border-brand">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-bold text-mute mb-1">Work Email</label>
          <input type="email" id="bizEmail" required placeholder="name@company.com" class="w-full rounded-xl border border-line bg-bg px-4 py-2 text-sm focus:outline-none focus:border-brand">
        </div>
        <div>
          <label class="block text-xs font-bold text-mute mb-1">Phone Number</label>
          <input type="tel" id="bizPhone" required placeholder="Enter 10-digit mobile number" class="w-full rounded-xl border border-line bg-bg px-4 py-2 text-sm focus:outline-none focus:border-brand">
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold text-mute mb-1">Estimated Monthly Capsule Requirement</label>
        <select id="bizReq" class="w-full rounded-xl border border-line bg-bg px-4 py-2 text-sm focus:outline-none focus:border-brand">
          <option>100 - 300 capsules / month (Small Office)</option>
          <option selected>300 - 1,000 capsules / month (Medium Office)</option>
          <option>1,000+ capsules / month (Enterprise / Hospitality)</option>
        </select>
      </div>
      <button type="submit" class="w-full bg-brand text-brandink font-bold py-3 rounded-full text-sm shadow">
        Request Sample Box & Quote
      </button>
    </form>
    <p id="bizSuccess" class="hidden mt-3 text-center text-xs font-bold text-brand">✓ Thank you! Our corporate account specialist will contact you within 24 hours.</p>
  </div>
</div>


<!-- ========================================== -->
<!-- 11. FAQS MODAL                            -->
<!-- ========================================== -->
<div id="faqModal" class="fixed inset-0 bg-black/60 z-50 hidden flex items-center justify-center p-4">
  <div class="bg-surface rounded-3xl max-w-2xl w-full max-h-[85vh] overflow-y-auto border border-line shadow-2xl p-6 sm:p-8 animate-fade-in">
    <div class="flex items-center justify-between pb-4 border-b border-line sticky top-0 bg-surface z-10">
      <div>
        <h2 class="font-display font-bold text-2xl text-ink">Frequently Asked Questions</h2>
        <p class="text-xs text-mute mt-0.5">The Coffee Stuff • Orders & Delivery • Subscriptions</p>
      </div>
      <button type="button" onclick="window.closeModal('faqModal')" class="p-2 rounded-full hover:bg-bg text-mute hover:text-ink">✕</button>
    </div>
    
    <div class="mt-6 space-y-6">
      @foreach([['key' => 'coffee', 'icon' => '☕', 'title' => 'The Coffee Stuff', 'items' => $coffeeFaqs], ['key' => 'orders', 'icon' => '📦', 'title' => 'Orders & Delivery', 'items' => $ordersFaqs], ['key' => 'subs', 'icon' => '🔄', 'title' => 'Subscriptions', 'items' => $subsFaqs]] as $grp)
      @if($grp['items']->count() > 0)
      <div class="space-y-3">
        <div class="flex items-center gap-2 text-ink font-bold text-sm uppercase tracking-wider text-brand">
          <span>{{ $grp['icon'] }}</span>
          <span>{{ $grp['title'] }}</span>
        </div>
        @foreach($grp['items'] as $faq)
        <details class="group faq-item bg-surface rounded-2xl border border-line p-5 transition-all hover:border-brand shadow-sm" data-category="{{ $grp['key'] }}">
          <summary class="flex justify-between items-center font-bold text-sm sm:text-base text-ink select-none cursor-pointer list-none gap-4">
            <span>{{ $faq->question }}</span>
            <span class="w-7 h-7 rounded-full bg-bg border border-line flex items-center justify-center shrink-0 text-mute group-open:text-brand group-open:bg-brand/10 group-open:rotate-180 transition-all duration-200">
              <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" /></svg>
            </span>
          </summary>
          <div class="mt-3 text-xs sm:text-sm text-mute leading-relaxed pt-3 border-t border-line/60">
            {{ $faq->answer }}
          </div>
        </details>
        @endforeach
      </div>
      @endif
      @endforeach
    </div>

    <!-- Modal Still Curious Banner -->
    <div class="mt-8 p-6 rounded-2xl bg-brand/5 border border-brand/20 text-center space-y-2">
      <span class="inline-block bg-accent text-ink text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full">Still Curious?</span>
      <h3 class="font-bold text-base text-ink">Can't find what you're looking for?</h3>
      <p class="text-xs text-mute max-w-md mx-auto">We're happy to help you find your perfect cup.</p>
      <div class="pt-3 flex flex-wrap items-center justify-center gap-3">
        <button type="button" onclick="window.closeModal('faqModal'); window.location.hash='#contact';" class="bg-brand text-brandink font-bold text-xs px-5 py-2.5 rounded-full shadow hover:opacity-95 transition">
          Get in touch with our team &rarr;
        </button>
        <button type="button" onclick="window.closeModal('faqModal'); window.location.hash='#faqs';" class="border border-line bg-surface hover:border-brand text-ink font-bold text-xs px-5 py-2.5 rounded-full transition">
          Open Full FAQ Page &rarr;
        </button>
      </div>
    </div>
  </div>
</div>
</div>


<!-- Toast Notification -->
<div id="toast" class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 bg-brand text-brandink px-5 py-3 rounded-full text-xs font-bold shadow-2xl flex items-center gap-3 hidden transition-all duration-300">
  <span id="toastMsg">Added to cart</span>
  <button type="button" onclick="window.openCart()" class="text-accent underline">View Cart</button>
</div>

<!-- Reusable In-Page Dialog Modal (replaces native confirm/prompt) -->
<div id="uiDialogBackdrop" class="fixed inset-0 z-[70] bg-black/50 backdrop-blur-xs hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="uiDialogTitle">
  <div class="w-full max-w-md rounded-2xl bg-surface border border-line p-6 shadow-xl">
    <h3 id="uiDialogTitle" class="font-display font-bold text-lg text-ink">Confirm</h3>
    <p id="uiDialogMsg" class="mt-2 text-sm text-mute leading-relaxed"></p>
    <div id="uiDialogInputWrap" class="mt-4 hidden">
      <input id="uiDialogInput" type="email" class="w-full rounded-xl border border-line bg-bg px-3.5 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-brand" placeholder="you@example.com" />
      <p id="uiDialogInputErr" class="mt-1.5 text-xs text-red-600 hidden">Please enter a valid email address.</p>
    </div>
    <div class="mt-6 flex items-center justify-end gap-3">
      <button id="uiDialogCancelBtn" type="button" class="px-4 py-2 rounded-xl border border-line text-sm font-semibold text-ink hover:bg-bg transition">Cancel</button>
      <button id="uiDialogConfirmBtn" type="button" class="px-4 py-2 rounded-xl bg-brand text-brandink text-sm font-semibold hover:opacity-95 transition">Confirm</button>
    </div>
  </div>
</div>


<!-- Footer -->
<footer class="bg-brand text-brandink mt-16 border-t border-brand/20">
  <div class="max-w-6xl mx-auto px-5 py-14 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-8 text-sm">
    <div>
      <div class="flex items-center gap-2.5 font-display font-extrabold text-2xl tracking-tight text-brandink">
        @if($logoDark !== '' || $logoLight !== '')
          <img src="{{ $logoDark !== '' ? $logoDark : $logoLight }}" alt="{{ $s('brand_name', 'Orelli') }}" style="height: {{ $logoHeight }}px;" class="w-auto object-contain" />
        @else
          <span class="w-8 h-8 rounded-full bg-accent text-brand flex items-center justify-center text-sm font-bold">{{ $s('logo_letter', 'O') }}</span>
          {{ $s('brand_name', 'Orelli') }}
        @endif
      </div>
      <p class="mt-3 text-xs opacity-80 leading-relaxed font-normal">
        {{ $s('footer_description') }}
      </p>
      <div class="mt-4 flex flex-wrap gap-2.5 text-xs opacity-85">
        <span class="inline-flex items-center gap-1">
          <span class="w-2.5 h-2.5 border border-green-500 rounded flex items-center justify-center p-0.5"><span class="w-1.5 h-1.5 rounded-full bg-green-500"></span></span>
          Vegetarian
        </span>
        <span>•</span>
        <span>⚡ 1-2 Day Shipping</span>
        <span>•</span>
        <span>♻️ Aluminium</span>
      </div>
    </div>

    <div>
      <p class="font-bold text-xs uppercase tracking-wider text-accent mb-3">Our {{ $blends->where('product_type', '!=', 'bundle')->count() }} Blends</p>
      <ul class="space-y-2 text-xs opacity-80">
        @foreach($blends as $bIdx => $b)
        @continue($b->product_type === 'bundle')
        <li><button type="button" onclick="window.selectBlendAndGo({{ $bIdx }})" class="hover:underline">{{ $b->name }} ({{ $b->intensity }}/13)</button></li>
        @endforeach
      </ul>
    </div>

    <div>
      <p class="font-bold text-xs uppercase tracking-wider text-accent mb-3">Customer Support</p>
      <ul class="space-y-2 text-xs opacity-80">
        <li><a href="#contact" class="hover:underline">Contact Us Page</a></li>
        <li><a href="#faqs" class="hover:underline">Frequently Asked Questions</a></li>
        <li><a href="/blog" class="hover:underline">Blog</a></li>
        <li><a href="https://wa.me/{{ $waNum }}?text=Hello%20Orelli%20Team%2C%20I%20have%20a%20question" target="_blank" rel="noopener" class="hover:underline">WhatsApp: {{ $s('whatsapp_display') }}</a></li>
        <li><a href="mailto:{{ $s('support_email') }}" class="hover:underline">Email: {{ $s('support_email') }}</a></li>
        <li class="pt-1 leading-relaxed opacity-85">{{ $s('address') }}</li>
      </ul>
    </div>

    <div>
      <p class="font-bold text-xs uppercase tracking-wider text-accent mb-3">Stay Connected</p>
      <p class="text-xs opacity-80 mb-3">DM us on Instagram or chat on WhatsApp:</p>
      <div class="flex flex-wrap gap-2 text-xs">
        <a href="{{ $s('instagram_url') }}" target="_blank" rel="noopener" class="px-3 py-2 rounded-full bg-white/10 hover:bg-white/20 transition font-semibold">📷 {{ $s('instagram_handle') }}</a>
        <a href="https://wa.me/{{ $waNum }}?text=Hello%20Orelli%20Team%2C%20I%20have%20an%20inquiry" target="_blank" rel="noopener" class="px-3 py-2 rounded-full bg-white/10 hover:bg-white/20 transition font-semibold">💬 WhatsApp</a>
      </div>
      <p class="text-[11px] opacity-75 mt-3"><a href="{{ $s('canonical_url', 'https://orellicoffee.com/') }}" target="_blank" rel="noopener" class="hover:underline">{{ parse_url($s('canonical_url', 'https://orellicoffee.com/'), PHP_URL_HOST) ?: 'orellicoffee.com' }}</a></p>
    </div>
  </div>

  <div class="max-w-6xl mx-auto px-5 pb-8 pt-4 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between text-[11px] opacity-70 gap-4">
    <p>{{ $s('footer_copyright') }}</p>
    <div class="flex gap-4">
      <a href="#privacy" class="hover:underline">Privacy Policy</a>
      <a href="#terms" class="hover:underline">Terms of Service</a>
      <a href="#contact" class="hover:underline">Contact</a>
    </div>
  </div>
</footer>


<!-- ========================================== -->
<!-- CORE JAVASCRIPT ARCHITECTURE               -->
<!-- ========================================== -->
<script>
(function() {
  'use strict';

  // Master Data: Dynamically loaded from Orelli Admin CMS
  var BLENDS = @json($blendsForJs);
  var ORELLI_CONFIG = {
    freeShipMin: {{ $freeMin }},
    stdShipFee: {{ $stdShip }},
    subEnabled: @json($subEnabled),
    subTitle: @json($s('subscription_sub_title', 'Subscribe & Save')),
    subDiscountRate: {{ $subPct / 100 }},
    subDiscountPct: {{ $subPct }},
    subGroupRate: {{ $subGroupPct / 100 }},
    subGroupPct: {{ $subGroupPct }},
    subBuilderPct: {{ \App\Models\Subscription::clampDiscountPercent($subBuilderFallbackPct) }},
    subBuilderPcts: @json((object) $subBuilderPcts),
    subFreqs: @json(array_values($subFreqs)),
    grindSizes: @json(\App\Models\Blend::grindSizeOptions($s('grind_sizes', ''))),
    defaultFreq: @json($defaultFreq),
    defaultTheme: @json($defaultTheme),
    welcomeCoupon: @json($welcomeCoupon),
    quizDuoEnabled: @json($quizDuoEnabled),
    quizDuoTitle: @json($s('quiz_duo_title', 'Taste The Duo Bundle (Rank #1 + #2)')),
    quizDuoDiscountPct: {{ $quizDuoDiscount }},
    quizDuoSubtitle: @json($s('quiz_duo_subtitle', 'Explore both signature profiles together. Unlocks FREE Pan-India Express Delivery + 10% discount!')),
    whatsappNumber: @json($waNum),
    supportEmail: @json($supportEmail),
    razorpayEnabled: @json($razorpayEnabled),
    authCustomer: @json($authCustomer ?? null),
    authCustomerCart: @json($authCustomerCart ?? null),
    authCustomerOrders: @json($authCustomerOrders ?? []),
    csrf: (document.querySelector('meta[name="csrf-token"]') || {}).content || '',
    endpoints: @json($endpointsMap)
  };

  // Keep the CSRF token in sync after the server regenerates the session (login / logout).
  function updateCsrfToken(token) {
    if (!token || typeof token !== 'string') return;
    ORELLI_CONFIG.csrf = token;
    var meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) meta.setAttribute('content', token);
  }

  function parseJsonResponse(r) {
    return r.text().then(function(text) {
      var data = null;
      try { data = text ? JSON.parse(text) : {}; } catch (e) { data = null; }
      if (!data || typeof data !== 'object') {
        data = { message: r.status === 419 ? 'Session expired, please refresh the page.' : 'Something went wrong (error ' + r.status + '). Please try again.' };
      }
      if (r.status === 419) {
        data.message = 'Session expired, please refresh the page.';
        if (typeof showToast === 'function') showToast(data.message);
      } else if (r.status === 429) {
        data.message = 'Too many attempts. Please wait a minute and try again.';
      } else if (r.status === 422 && !data.message && data.errors) {
        var firstKey = Object.keys(data.errors)[0];
        if (firstKey && Array.isArray(data.errors[firstKey])) data.message = data.errors[firstKey][0];
      }
      if (data.csrf_token) updateCsrfToken(data.csrf_token);
      return { ok: r.ok, status: r.status, data: data };
    });
  }

  function postJson(url, payload) {
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': ORELLI_CONFIG.csrf
      },
      body: JSON.stringify(payload || {})
    }).then(parseJsonResponse);
  }

  // Shared escaping helper (used by every innerHTML template below).
  function escHtml(v) {
    return String(v === null || v === undefined ? '' : v)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  // Strip parenthetical notes such as "(Most Popular)" so cart variant strings never contain nested parentheses.
  function freqShort(freq) {
    return String(freq || '').replace(/\s*\([^)]*\)/g, '').replace(/\s+/g, ' ').trim() || String(freq || '');
  }

  function blendPieces(b) {
    return Math.max(1, Number(b && b.pieces) || 10);
  }

  // Coffee beans are sold by weight: their pack sizes are grams (250, 500, 1000).
  function isBeans(b) {
    return !!(b && b.productType === 'beans');
  }

  function packLabel(b, n) {
    n = Number(n);
    if (isBeans(b)) return (n >= 1000 && n % 1000 === 0) ? (n / 1000) + 'kg' : n + 'g';
    return n + ' capsules';
  }

  // Grind of a coffee beans cart item: stored on the item, else read from "500g • Espresso (One-time)".
  function cartItemGrind(item) {
    if (item && item.grind) return String(item.grind);
    var m = String((item && item.variant) || '').match(/^\s*[\d.]+\s*(?:kg|g)\s*•\s*([^(]+?)\s*(?:\(|$)/i);
    return m ? m[1] : '';
  }

  // All purchasable packs of a product (base pack first), each with its own admin-set price.
  function blendPacks(b) {
    if (b && Array.isArray(b.packs) && b.packs.length > 0) {
      return b.packs.map(function(pk) { return { n: Number(pk.n), p: Number(pk.p), mrp: pk.mrp != null ? Number(pk.mrp) : null }; });
    }
    return [{ n: blendPieces(b), p: Number(b && b.p) || 0, mrp: b && b.mrp != null ? Number(b.mrp) : null }];
  }

  function findBlendPack(b, n) {
    var packs = blendPacks(b);
    return packs.find(function(pk) { return pk.n === Number(n); }) || null;
  }

  // Capsule count of a single-blend cart item: stored pack, else parsed from its variant, else the base pack.
  function cartItemPackN(item, b) {
    if (item && Number(item.pack) > 0) return Number(item.pack);
    var m = String((item && item.variant) || '').match(/^(\d+)\s+(?:capsules|pods|pcs)/i);
    if (m) return Number(m[1]);
    var w = String((item && item.variant) || '').match(/^\s*(\d+(?:\.\d+)?)\s*(kg|g)\b/i);
    if (w) return Math.round(Number(w[1]) * (w[2].toLowerCase() === 'kg' ? 1000 : 1));
    return blendPieces(b);
  }

  function findBlendById(id) {
    return BLENDS.find(function(b) { return b.id === id; }) || null;
  }

  function findBlendByName(name) {
    var n = String(name || '').trim().toLowerCase();
    return BLENDS.find(function(b) { return String(b.n || '').trim().toLowerCase() === n; }) || null;
  }

  // Serving Suggestions Master Definitions with Uploaded PNG Icons
  var SERVING_TYPES = [
    {
      key: 'espresso',
      name: 'Espresso',
      vol: '40 ml',
      desc: 'Classic cup with crema',
      iconSvg: '<img src="/images/serving-icons/Espresso.png" alt="Espresso" class="w-8 h-8 mx-auto object-contain" />'
    },
    {
      key: 'lungo',
      name: 'Lungo',
      vol: '110 ml',
      desc: 'Extended smooth cup',
      iconSvg: '<img src="/images/serving-icons/Lungo.png" alt="Lungo" class="w-8 h-8 mx-auto object-contain" />'
    },
    {
      key: 'cappuccino',
      name: 'Cappuccino',
      vol: '150 ml',
      desc: 'Rich foam & espresso',
      iconSvg: '<img src="/images/serving-icons/Cappuccino.png" alt="Cappuccino" class="w-8 h-8 mx-auto object-contain" />'
    },
    {
      key: 'latte',
      name: 'Latte',
      vol: '200 ml',
      desc: 'Silky steamed milk',
      iconSvg: '<img src="/images/serving-icons/Latte.png" alt="Latte" class="w-8 h-8 mx-auto object-contain" />'
    },
    {
      key: 'flat-white',
      name: 'Flat White',
      vol: '160 ml',
      desc: 'Velvety micro-foam',
      iconSvg: '<img src="/images/serving-icons/Flat White.png" alt="Flat White" class="w-8 h-8 mx-auto object-contain" />'
    },
    {
      key: 'iced-americano',
      name: 'Iced Americano',
      vol: '180 ml',
      desc: 'Crisp over ice',
      iconSvg: '<img src="/images/serving-icons/Iced Americano.png" alt="Iced Americano" class="w-8 h-8 mx-auto object-contain" />'
    },
    {
      key: 'iced-latte',
      name: 'Iced Latte',
      vol: '220 ml',
      desc: 'Chilled & creamy',
      iconSvg: '<img src="/images/serving-icons/Iced Latte.png" alt="Iced Latte" class="w-8 h-8 mx-auto object-contain" />'
    }
  ];

  // Custom packs are filled in steps of this many capsules per blend (the server enforces the same step).
  var BUILDER_STEP = {{ \App\Http\Controllers\StorefrontController::BUILDER_STEP }};

  // Custom Builder sizes (Admin Managed)
  var BUILDER_SIZES = @json(array_values($builderSizes))
    .filter(function(sz) { return sz && Number(sz.n) > 0 && Number(sz.n) % BUILDER_STEP === 0; })
    .map(function(sz) { return Object.assign({}, sz, { n: Number(sz.n), d: Math.max(0, Math.min(0.8, Number(sz.d) || 0)), label: sz.label || '' }); });

  // Blends that can be picked inside the Custom Pack Builder.
  function isBuilderEligible(b) {
    return !!(b && b.s && b.allowBuilder !== false && b.productType !== 'bundle' && b.productType !== 'beans');
  }

  // Spreads a box evenly over the available blends, BUILDER_STEP capsules at a time.
  function fillBuilderQty(target) {
    var q = BLENDS.map(function() { return 0; });
    var eligibleIdx = [];
    BLENDS.forEach(function(b, i) { if (isBuilderEligible(b)) eligibleIdx.push(i); });
    if (eligibleIdx.length === 0) return q;
    for (var used = 0, ptr = 0; used + BUILDER_STEP <= target; used += BUILDER_STEP, ptr++) {
      q[eligibleIdx[ptr % eligibleIdx.length]] += BUILDER_STEP;
    }
    return q;
  }

  function initialBuilderQty() {
    return fillBuilderQty(BUILDER_SIZES.length > 1 ? BUILDER_SIZES[1].n : (BUILDER_SIZES[0] ? BUILDER_SIZES[0].n : 0));
  }

  // Application State
  var state = {
    product: {
      b: 0,
      k: 0,
      buy: 'once',
      q: 1,
      v: 'v1',
      galleryIdx: 0
    },
    builder: {
      k: BUILDER_SIZES.length > 1 ? 1 : 0,
      q: initialBuilderQty(),
      buy: 'once',
      freq: ORELLI_CONFIG.defaultFreq
    },
    cart: [],
    discountCode: null,
    discountRate: 0,
    discountType: 'percent',
    discountFixed: 0,
    maxDiscount: 0,
    user: null
  };
  window.state = state;
  window.BUILDER_SIZES = BUILDER_SIZES;

  function $(id) {
    return document.getElementById(id);
  }

  function inr(amount) {
    return '₹' + Math.round(amount).toLocaleString('en-IN');
  }

  function openUiDialog(opts) {
    var backdrop = $('uiDialogBackdrop');
    var titleEl = $('uiDialogTitle');
    var msgEl = $('uiDialogMsg');
    var inputWrap = $('uiDialogInputWrap');
    var inputEl = $('uiDialogInput');
    var errEl = $('uiDialogInputErr');
    var cancelBtn = $('uiDialogCancelBtn');
    var confirmBtn = $('uiDialogConfirmBtn');

    titleEl.textContent = opts.title || 'Confirm';
    msgEl.textContent = opts.message || '';
    confirmBtn.textContent = opts.confirmText || 'Confirm';
    errEl.classList.add('hidden');

    if (opts.showInput) {
      inputWrap.classList.remove('hidden');
      inputEl.value = '';
      inputEl.placeholder = opts.inputPlaceholder || 'you@example.com';
    } else {
      inputWrap.classList.add('hidden');
    }

    backdrop.classList.remove('hidden');
    backdrop.classList.add('flex');
    if (opts.showInput) setTimeout(function() { inputEl.focus(); }, 50);

    function close() {
      backdrop.classList.add('hidden');
      backdrop.classList.remove('flex');
      cancelBtn.onclick = null;
      confirmBtn.onclick = null;
      backdrop.onclick = null;
    }

    cancelBtn.onclick = close;
    backdrop.onclick = function(e) { if (e.target === backdrop) close(); };
    confirmBtn.onclick = function() {
      if (opts.showInput) {
        var val = (inputEl.value || '').trim();
        if (!val || !val.includes('@')) {
          errEl.classList.remove('hidden');
          inputEl.focus();
          return;
        }
        close();
        if (opts.onConfirm) opts.onConfirm(val);
      } else {
        close();
        if (opts.onConfirm) opts.onConfirm();
      }
    };
  }

  function showToast(msg) {
    var t = $('toast');
    $('toastMsg').textContent = msg;
    t.classList.remove('hidden');
    clearTimeout(window.__toastTimer);
    window.__toastTimer = setTimeout(function() {
      t.classList.add('hidden');
    }, 3200);
  }

  // -------------------------------------------------------------
  // USER AUTH & OTP SYSTEM
  // -------------------------------------------------------------
  var otpCountdownTimer = null;
  var currentPendingPhone = '';

  function loadAuth() {
    if (ORELLI_CONFIG.authCustomer) {
      state.user = Object.assign({}, ORELLI_CONFIG.authCustomer, {
        orders: Array.isArray(ORELLI_CONFIG.authCustomerOrders) ? ORELLI_CONFIG.authCustomerOrders : []
      });
      saveAuth();
    } else {
      var hadSavedUser = false;
      try {
        var savedUser = localStorage.getItem('orelli_user');
        if (savedUser) {
          state.user = JSON.parse(savedUser);
          hadSavedUser = !!state.user;
        }
      } catch(e) {}
      renderAuthUI();
      if (hadSavedUser) {
        // A locally cached user is only trusted if the server session agrees.
        fetch(ORELLI_CONFIG.endpoints.authMe, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
          .then(function(r) { return r.json(); })
          .then(function(data) {
            if (data && data.authenticated && data.customer) {
              state.user = Object.assign({}, data.customer, { orders: data.orders || [] });
              saveAuth();
            } else if (data && data.authenticated === false) {
              clearLocalUser();
            }
          }).catch(function() {});
      }
    }
  }

  function clearLocalUser() {
    state.user = null;
    saveAuth();
    if (typeof renderAccountView === 'function') renderAccountView();
    if (typeof renderCart === 'function') renderCart();
  }

  function saveAuth() {
    try {
      if (state.user) {
        localStorage.setItem('orelli_user', JSON.stringify(state.user));
      } else {
        localStorage.removeItem('orelli_user');
      }
    } catch(e) {}
    renderAuthUI();
  }

  function renderAuthUI() {
    var btn = $('authBtn');
    var label = $('authLabel');
    var mobLabel = $('mobAuthLabel');

    if (state.user) {
      var shortPhone = (state.user.phone || '').replace('+91 ', '');
      label.textContent = state.user.name && state.user.name !== 'Coffee Enthusiast'
        ? state.user.name.split(' ')[0]
        : (shortPhone.slice(0, 5) + '..');
      if (mobLabel) mobLabel.textContent = 'Account: ' + state.user.phone;
      btn.title = 'Logged in as ' + state.user.phone;
    } else {
      label.textContent = 'Log in';
      if (mobLabel) mobLabel.textContent = 'Login with Mobile & OTP →';
      btn.title = 'Log in with mobile OTP';
    }
  }

  window.handleAuthClick = function() {
    if (state.user) {
      location.hash = 'account';
      fetchCustomerAccountState();
    } else {
      window.backToMobileStep();
      window.openModal('authModal');
    }
  };

  function fetchCustomerAccountState() {
    fetch(ORELLI_CONFIG.endpoints.authMe, { headers: { 'Accept': 'application/json' } })
      .then(function(r) { return r.json(); })
      .then(function(data) {
        if (data && data.authenticated && data.customer) {
          state.user = Object.assign({}, data.customer, { orders: data.orders || [] });
          saveAuth();
          renderAccountView();
        } else if (data && data.authenticated === false) {
          clearLocalUser();
        }
      }).catch(function() {});
  }

  function requestOtpForPhone(inp) {
    return postJson(ORELLI_CONFIG.endpoints.authSend, { phone: inp })
      .then(function(res) {
        if (!res.ok || !res.data || !res.data.ok) {
          showToast((res.data && res.data.message) || 'Could not send OTP.');
          return false;
        }
        currentPendingPhone = res.data.phone || ('+91 ' + inp);
        $('authOtpTarget').textContent = currentPendingPhone;
        if (res.data.demo_otp && $('otpHintBox') && $('otpDemoCode')) {
          $('otpDemoCode').textContent = res.data.demo_otp;
          $('otpHintBox').classList.remove('hidden');
        } else if ($('otpHintBox')) {
          $('otpHintBox').classList.add('hidden');
        }
        showToast(res.data.demo_otp ? ('OTP sent to ' + currentPendingPhone + ' (OTP: ' + res.data.demo_otp + ')') : (res.data.message || ('OTP sent to ' + currentPendingPhone)));
        return true;
      })
      .catch(function() {
        showToast('Could not send OTP. Please check your connection and retry.');
        return false;
      });
  }

  window.handleSendOtp = function(e) {
    e.preventDefault();
    var inp = $('authMobileInput').value.replace(/[^0-9]/g, '');
    if (inp.length !== 10) {
      showToast('Please enter a valid 10-digit mobile number.');
      return;
    }
    requestOtpForPhone(inp).then(function(sent) {
      if (!sent) return;
      $('authStep1').classList.add('hidden');
      $('authStep2').classList.remove('hidden');
      setTimeout(function() {
        $('otp1').value = '';
        $('otp2').value = '';
        $('otp3').value = '';
        $('otp4').value = '';
        $('otp1').focus();
      }, 100);
      startOtpTimer();
    });
  };

  window.backToMobileStep = function() {
    clearInterval(otpCountdownTimer);
    $('authStep1').classList.remove('hidden');
    $('authStep2').classList.add('hidden');
    setTimeout(function() {
      var inp = $('authMobileInput');
      if (inp) inp.focus();
    }, 100);
  };

  function startOtpTimer() {
    clearInterval(otpCountdownTimer);
    var count = 30;
    var timerEl = $('otpCountdown');
    var resendBtn = $('resendOtpBtn');
    var timerWrap = $('otpTimerText');

    resendBtn.classList.add('hidden');
    timerWrap.classList.remove('hidden');
    timerEl.textContent = count;

    otpCountdownTimer = setInterval(function() {
      count--;
      if (count <= 0) {
        clearInterval(otpCountdownTimer);
        timerWrap.classList.add('hidden');
        resendBtn.classList.remove('hidden');
      } else {
        timerEl.textContent = count;
      }
    }, 1000);
  }

  window.resendOtp = function() {
    var inp = (currentPendingPhone || ($('authMobileInput') && $('authMobileInput').value) || '').replace(/[^0-9]/g, '').slice(-10);
    if (inp.length !== 10) return;
    requestOtpForPhone(inp).then(function(sent) {
      if (sent) startOtpTimer();
    });
  };

  var OTP_BOX_IDS = ['otp1', 'otp2', 'otp3', 'otp4'];

  // Spread a run of digits across the OTP boxes starting at `startIdx`.
  function distributeOtpDigits(digits, startIdx) {
    var clean = String(digits || '').replace(/[^0-9]/g, '');
    if (!clean) return;
    var pos = startIdx;
    for (var i = 0; i < clean.length && pos < OTP_BOX_IDS.length; i++, pos++) {
      $(OTP_BOX_IDS[pos]).value = clean.charAt(i);
    }
    var focusIdx = Math.min(pos, OTP_BOX_IDS.length - 1);
    $(OTP_BOX_IDS[focusIdx]).focus();
  }

  OTP_BOX_IDS.forEach(function(id, idx, arr) {
    var el = $(id);
    if (!el) return;
    el.addEventListener('input', function() {
      var digits = el.value.replace(/[^0-9]/g, '');
      if (digits.length > 1) {
        // Autofill (autocomplete="one-time-code") or fast typing dropped several digits into one box.
        el.value = '';
        distributeOtpDigits(digits, idx);
        return;
      }
      el.value = digits;
      if (digits.length === 1 && idx < arr.length - 1) {
        $(arr[idx + 1]).focus();
      }
    });
    el.addEventListener('paste', function(e) {
      var text = (e.clipboardData || window.clipboardData) ? (e.clipboardData || window.clipboardData).getData('text') : '';
      var digits = String(text || '').replace(/[^0-9]/g, '');
      if (!digits) return;
      e.preventDefault();
      distributeOtpDigits(digits, digits.length >= arr.length ? 0 : idx);
    });
    el.addEventListener('keydown', function(e) {
      if (e.key === 'Backspace' && !el.value && idx > 0) {
        $(arr[idx - 1]).focus();
      }
    });
  });

  window.handleVerifyOtp = function(e) {
    e.preventDefault();
    var enteredOtp = $('otp1').value + $('otp2').value + $('otp3').value + $('otp4').value;

    if (enteredOtp.length < 4) {
      showToast('Please enter the complete 4-digit OTP.');
      return;
    }

    postJson(ORELLI_CONFIG.endpoints.authVerify, {
      phone: currentPendingPhone,
      otp: enteredOtp,
      guest_cart: state.cart
    }).then(function(res) {
      if (!res.ok || !res.data || !res.data.ok) {
        showToast((res.data && res.data.message) || 'Invalid OTP. Please check and retry.');
        return;
      }
      state.user = Object.assign({}, res.data.customer, {
        orders: Array.isArray(res.data.orders) ? res.data.orders : []
      });
      if (Array.isArray(res.data.cart)) {
        state.cart = res.data.cart;
        try { localStorage.setItem('orelli_cart', JSON.stringify(state.cart)); } catch(err) {}
        renderCart();
      }
      saveAuth();
      clearInterval(otpCountdownTimer);
      window.closeModal('authModal');
      renderAccountView();
      showToast('✓ Logged in as ' + state.user.phone);
    }).catch(function() {
      showToast('Verification failed. Please retry.');
    });
  };

  var currentAccTab = 'orders';

  window.switchAccountTab = function(tabName) {
    currentAccTab = tabName || 'orders';
    if (currentAccTab === 'orders' && selectedAccountOrderId) {
      selectedAccountOrderId = null;
      renderAccountView();
    }
    ['orders', 'subs', 'addresses', 'profile'].forEach(function(k) {
      var panel = $('accPanel-' + k);
      if (panel) panel.classList.toggle('hidden', k !== currentAccTab);
    });
    document.querySelectorAll('.accTabBtn').forEach(function(btn) {
      var isAct = btn.getAttribute('data-acctab') === currentAccTab;
      btn.className = isAct
        ? 'accTabBtn px-4 py-2 rounded-full text-xs font-bold transition bg-brand text-brandink shadow-xs'
        : 'accTabBtn px-4 py-2 rounded-full text-xs font-bold transition bg-surface border border-line text-ink hover:border-brand';
    });
  };

  function getOrderTimelineHtml(status) {
    if (status === 'Cancelled') {
      return '<div class="rounded-xl bg-brandred/10 border border-brandred/30 px-3 py-2 text-[11px] font-bold text-brandred flex items-center gap-2">✕ This order has been cancelled.</div>';
    }
    var steps = ['Processing (Express 1-2 Days)', 'Dispatched', 'Out for Delivery', 'Delivered'];
    var labels = ['Order Confirmed & Roasted', 'Dispatched', 'Out for Delivery', 'Delivered'];
    var activeIdx = Math.max(0, steps.indexOf(status));
    return '<div class="grid grid-cols-4 gap-1.5 pt-1">' + labels.map(function(lbl, i) {
      var done = i <= activeIdx;
      return '<div class="space-y-1">' +
        '<div class="h-1.5 rounded-full ' + (done ? 'bg-brand' : 'bg-line') + '"></div>' +
        '<p class="text-[10px] leading-tight ' + (done ? 'font-bold text-brand' : 'text-mute') + '">' + (done ? '✓ ' : '') + lbl + '</p>' +
      '</div>';
    }).join('') + '</div>';
  }

  function renderAccountView() {
    var guestCard = $('accGuestCard');
    var mainContent = $('accMainContent');
    if (!guestCard || !mainContent) return;

    if (!state.user) {
      guestCard.classList.remove('hidden');
      mainContent.classList.add('hidden');
      return;
    }

    guestCard.classList.add('hidden');
    mainContent.classList.remove('hidden');

    var displayName = (state.user.name && state.user.name !== 'Coffee Enthusiast') ? state.user.name : (state.user.phone || 'Orelli Member');
    var initial = String(displayName).trim().charAt(0).toUpperCase() || 'O';
    if ($('accHeroAvatar')) $('accHeroAvatar').textContent = initial;
    if ($('accHeroName')) $('accHeroName').textContent = displayName;
    if ($('accHeroMeta')) {
      var metaParts = [state.user.phone];
      if (state.user.email) metaParts.push(state.user.email);
      if (state.user.member_since) metaParts.push('Member since ' + state.user.member_since);
      $('accHeroMeta').textContent = metaParts.join(' • ');
    }

    var orders = Array.isArray(state.user.orders) ? state.user.orders : [];
    var subs = Array.isArray(state.user.subscriptions) ? state.user.subscriptions : [];
    var activeSubs = subs.filter(function(s) { return (s.status || 'Active') === 'Active'; });
    var beans = Number(state.user.beans_balance ?? state.user.points ?? 150);
    var totalSpent = orders.reduce(function(sum, ord) {
      if (ord.status === 'Cancelled') return sum;
      var amt = typeof ord.total_amount === 'number'
        ? ord.total_amount
        : Number(String(ord.total || '0').replace(/[^0-9]/g, ''));
      return sum + (isNaN(amt) ? 0 : amt);
    }, 0);

    if ($('accStatOrders')) $('accStatOrders').textContent = orders.length;
    if ($('accStatSpent')) $('accStatSpent').textContent = inr(totalSpent);
    if ($('accStatSubs')) $('accStatSubs').textContent = activeSubs.length;
    if ($('accStatBeans')) $('accStatBeans').textContent = beans + ' Beans';
    if ($('accStatBeansWorth')) $('accStatBeansWorth').textContent = 'Worth ₹' + beans + ' club value';
    if ($('accProfileBeansBadge')) $('accProfileBeansBadge').textContent = beans + ' Beans';
    if ($('accProfileBeansValue')) $('accProfileBeansValue').textContent = inr(beans) + ' Value';

    if ($('profPhoneDisplay')) $('profPhoneDisplay').value = state.user.phone || '';
    if ($('profName')) $('profName').value = state.user.name === 'Coffee Enthusiast' ? '' : (state.user.name || '');
    if ($('profEmail')) $('profEmail').value = state.user.email || '';
    if ($('profAddress')) $('profAddress').value = state.user.shipping_address || '';
    if ($('profCity')) $('profCity').value = state.user.city || '';
    if ($('profPincode')) $('profPincode').value = state.user.pincode || '';
    if ($('profState')) $('profState').value = state.user.state || '';

    renderAccountOrders(orders);
    renderAccountSubscriptions(subs);
    renderAccountAddresses();
  }
  window.renderAccountView = renderAccountView;

  var selectedAccountOrderId = null;
  window.accOrderPage = 1;

  window.openAccountOrderDetail = function(orderId) {
    selectedAccountOrderId = orderId;
    renderAccountView();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  window.closeAccountOrderDetail = function() {
    selectedAccountOrderId = null;
    renderAccountView();
  };

  function renderAccountOrders(orders) {
    var list = $('accOrdersRichList');
    var detailBox = $('accOrderDetailBox');
    var filterBar = $('accOrderFilterBar');
    if (!list || !detailBox) return;

    if (selectedAccountOrderId) {
      var selectedOrd = orders.find(function(o) { return o.id === selectedAccountOrderId; });
      if (selectedOrd) {
        if (filterBar) filterBar.classList.add('hidden');
        list.classList.add('hidden');
        detailBox.classList.remove('hidden');
        detailBox.innerHTML = buildSingleOrderDetailHtml(selectedOrd);
        return;
      }
      selectedAccountOrderId = null;
    }

    if (filterBar) filterBar.classList.remove('hidden');
    list.classList.remove('hidden');
    detailBox.classList.add('hidden');

    var search = (($('accOrderSearch') && $('accOrderSearch').value) || '').trim().toLowerCase();
    var statusFlt = ($('accOrderStatusFilter') && $('accOrderStatusFilter').value) || 'all';

    var filtered = orders.filter(function(ord) {
      if (statusFlt !== 'all' && ord.status !== statusFlt) return false;
      if (search !== '') {
        var hay = [ord.id, ord.items, ord.city, ord.shipping_address, ord.razorpay_payment_id].join(' ').toLowerCase();
        if (hay.indexOf(search) === -1) return false;
      }
      return true;
    });

    if (filtered.length === 0) {
      list.innerHTML = '<div class="rounded-3xl border border-line bg-surface p-10 text-center text-sm text-mute"><p class="font-bold text-ink text-base">No matching orders found</p><p class="text-xs mt-1">Once you place an order, your order history and printable invoices appear here.</p><a href="#series" class="inline-block mt-4 bg-brand text-brandink px-5 py-2.5 rounded-full text-xs font-bold">Explore Capsules →</a></div>';
      return;
    }

    var pageSize = 10;
    var totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
    var curPage = Math.min(Math.max(1, window.accOrderPage || 1), totalPages);
    window.accOrderPage = curPage;
    var paged = filtered.slice((curPage - 1) * pageSize, curPage * pageSize);

    var rowsHtml = paged.map(function(ord) {
      var ordItems = Array.isArray(ord.items_json) ? ord.items_json : [];
      var hasSub = ordItems.some(function(it) { return !!it.isSub; });
      var invoiceHref = ord.invoice_url || (ORELLI_CONFIG.endpoints.orderInvoiceBase + '/' + encodeURIComponent(ord.id) + '/invoice');
      var stBadgeCls = ord.status === 'Delivered'
        ? 'bg-emerald-600 text-white'
        : (ord.status === 'Cancelled' ? 'bg-brandred/15 text-brandred' : 'bg-brand/10 text-brand');

      return '<tr class="hover:bg-bg/70 transition cursor-pointer" data-action="open-order" data-id="' + escHtml(ord.id) + '">' +
        '<td class="px-4 py-3.5 align-middle">' +
          '<p class="font-mono font-extrabold text-sm text-brand">#' + escHtml(ord.id) + '</p>' +
          '<p class="text-[11px] text-mute whitespace-nowrap">' + escHtml(ord.date) + '</p>' +
        '</td>' +
        '<td class="px-4 py-3.5 align-middle max-w-xs">' +
          '<p class="text-xs font-bold text-ink line-clamp-1">' + escHtml(ord.items || 'Orelli Coffee Order') + '</p>' +
          '<p class="text-[11px] text-mute mt-0.5">' +
            escHtml(ord.city || '') +
            (hasSub ? ' <span class="ml-1 inline-block bg-accent/25 text-ink text-[9px] font-extrabold px-1.5 py-0.2 rounded-full">⚡ Auto-Refill</span>' : '') +
          '</p>' +
        '</td>' +
        '<td class="px-4 py-3.5 align-middle whitespace-nowrap">' +
          (ord.payment_method ? '<span class="text-[10px] font-bold px-2 py-0.5 rounded-full border border-line bg-bg text-ink mr-1">' + escHtml(String(ord.payment_method).toUpperCase()) + '</span>' : '') +
          (ord.payment_status ? '<span class="text-[10px] font-bold px-2 py-0.5 rounded-full ' + (ord.payment_status === 'Paid' ? 'bg-emerald-600 text-white' : 'bg-accent/25 text-ink') + '">' + escHtml(ord.payment_status) + '</span>' : '') +
        '</td>' +
        '<td class="px-4 py-3.5 align-middle">' +
          '<span class="inline-block text-[10px] font-bold px-2.5 py-1 rounded-full whitespace-nowrap ' + stBadgeCls + '">' + escHtml(ord.status) + '</span>' +
        '</td>' +
        '<td class="px-4 py-3.5 align-middle text-right font-bold text-sm text-ink whitespace-nowrap">' +
          escHtml(ord.total || inr(ord.total_amount || 0)) +
        '</td>' +
        '<td class="px-4 py-3.5 align-middle text-right whitespace-nowrap">' +
          '<div class="inline-flex items-center gap-1.5">' +
            '<a href="' + escHtml(invoiceHref) + '" target="_blank" rel="noopener" data-stop-row="1" class="border border-line bg-bg hover:border-brand text-ink px-2.5 py-1.5 rounded-full text-[11px] font-bold transition" title="Tax Invoice">📄 Invoice</a>' +
            '<button type="button" data-action="open-order" data-id="' + escHtml(ord.id) + '" class="bg-brand text-brandink px-3 py-1.5 rounded-full text-[11px] font-bold shadow-2xs hover:opacity-95 transition">View Details →</button>' +
          '</div>' +
        '</td>' +
      '</tr>';
    }).join('');

    var paginationHtml = totalPages > 1
      ? '<div class="flex items-center justify-between px-4 py-3 border-t border-line text-xs text-mute">' +
          '<span>Page <strong>' + curPage + '</strong> of <strong>' + totalPages + '</strong> (' + filtered.length + ' orders)</span>' +
          '<div class="flex gap-1.5">' +
            '<button type="button" ' + (curPage <= 1 ? 'disabled ' : '') + 'data-action="order-page" data-page="' + (curPage - 1) + '" class="px-3 py-1 rounded-full border border-line bg-bg font-bold disabled:opacity-40">← Prev</button>' +
            '<button type="button" ' + (curPage >= totalPages ? 'disabled ' : '') + 'data-action="order-page" data-page="' + (curPage + 1) + '" class="px-3 py-1 rounded-full border border-line bg-bg font-bold disabled:opacity-40">Next →</button>' +
          '</div>' +
        '</div>'
      : '';

    list.innerHTML =
      '<div class="rounded-3xl border border-line bg-surface shadow-xs overflow-hidden">' +
        '<div class="overflow-x-auto">' +
          '<table class="w-full text-left text-xs">' +
            '<thead class="border-b border-line bg-bg/70 text-[10px] font-extrabold uppercase tracking-wider text-mute">' +
              '<tr>' +
                '<th class="px-4 py-3">Order # &amp; Date</th>' +
                '<th class="px-4 py-3">Items</th>' +
                '<th class="px-4 py-3">Payment</th>' +
                '<th class="px-4 py-3">Status</th>' +
                '<th class="px-4 py-3 text-right">Total</th>' +
                '<th class="px-4 py-3 text-right">Actions</th>' +
              '</tr>' +
            '</thead>' +
            '<tbody class="divide-y divide-line">' + rowsHtml + '</tbody>' +
          '</table>' +
        '</div>' +
        paginationHtml +
      '</div>';
  }

  function buildSingleOrderDetailHtml(ord) {
    var ordItems = Array.isArray(ord.items_json) && ord.items_json.length > 0
      ? ord.items_json
      : [{ title: ord.items || 'Coffee Order', variant: '', qty: 1, price: ord.total_amount || 0 }];

    var itemsRowsHtml = ordItems.map(function(it) {
      var qty = Number(it.qty || 1);
      var price = Number(it.price || 0);
      return '<div class="py-2.5 flex items-center justify-between gap-3 text-xs">' +
        '<div class="flex items-center gap-2.5 min-w-0">' +
          '<span class="w-3 h-3 rounded-full shrink-0 border border-black/10" style="background:' + escHtml(it.color || '#154734') + '"></span>' +
          '<div class="min-w-0">' +
            '<p class="font-bold text-ink truncate">' + escHtml(it.title) + (it.isSub ? ' <span class="ml-1 bg-accent/25 text-ink text-[9px] font-extrabold px-1.5 py-0.2 rounded-full">⚡ Subscribed</span>' : '') + '</p>' +
            (it.variant ? '<p class="text-[11px] text-mute truncate">' + escHtml(it.variant) + '</p>' : '') +
          '</div>' +
        '</div>' +
        '<div class="text-right shrink-0">' +
          '<p class="font-bold text-ink">' + (price > 0 ? inr(price * qty) : escHtml(ord.total)) + '</p>' +
          '<p class="text-[10px] text-mute">Qty ' + qty + (price > 0 ? ' × ' + inr(price) : '') + '</p>' +
        '</div>' +
      '</div>';
    }).join('');

    var invoiceHref = ord.invoice_url || (ORELLI_CONFIG.endpoints.orderInvoiceBase + '/' + encodeURIComponent(ord.id) + '/invoice');
    var canCancel = ord.can_cancel !== undefined ? !!ord.can_cancel : (ord.status === 'Processing (Express 1-2 Days)');
    var ordHasSub = ordItems.some(function(it) { return !!it.isSub; });
    var helpWaUrl = 'https://wa.me/' + ORELLI_CONFIG.whatsappNumber + '?text=' + encodeURIComponent('Hi Orelli Support, I need help with Order #' + ord.id);

    return '<div class="space-y-4">' +
      '<div class="flex items-center justify-between">' +
        '<button type="button" data-action="close-order" class="inline-flex items-center gap-1.5 border border-line bg-surface hover:border-brand px-4 py-2 rounded-full text-xs font-bold text-ink transition">← Back to All Orders</button>' +
        '<span class="text-xs font-mono font-bold text-mute">Order #' + escHtml(ord.id) + '</span>' +
      '</div>' +
      '<article class="rounded-3xl border border-line bg-surface p-5 sm:p-6 shadow-xs space-y-4">' +
        '<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-line pb-4">' +
          '<div>' +
            '<div class="flex flex-wrap items-center gap-2">' +
              '<span class="font-mono font-extrabold text-lg text-brand">#' + escHtml(ord.id) + '</span>' +
              '<span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-brand/10 text-brand">' + escHtml(ord.status) + '</span>' +
              (ord.payment_method ? '<span class="text-[10px] font-bold px-2 py-0.5 rounded-full border border-line bg-bg text-ink">' + escHtml(String(ord.payment_method).toUpperCase()) + '</span>' : '') +
              (ord.payment_status ? '<span class="text-[10px] font-bold px-2 py-0.5 rounded-full ' + (ord.payment_status === 'Paid' ? 'bg-emerald-600 text-white' : 'bg-accent/25 text-ink') + '">' + escHtml(ord.payment_status) + '</span>' : '') +
            '</div>' +
            '<p class="text-xs text-mute mt-1">Placed: ' + escHtml(ord.date) + (ord.razorpay_payment_id ? ' &middot; Payment Ref: <span class="font-mono">' + escHtml(ord.razorpay_payment_id) + '</span>' : '') + '</p>' +
          '</div>' +
          '<div class="text-left sm:text-right">' +
            '<p class="text-xs text-mute">Order Total</p>' +
            '<p class="text-2xl font-display font-bold text-ink">' + escHtml(ord.total || inr(ord.total_amount || 0)) + '</p>' +
          '</div>' +
        '</div>' +

        getOrderTimelineHtml(ord.status) +

        '<div class="grid lg:grid-cols-12 gap-4">' +
          '<div class="lg:col-span-7 rounded-2xl border border-line bg-bg/60 px-4 divide-y divide-line">' +
            itemsRowsHtml +
          '</div>' +
          '<div class="lg:col-span-5 rounded-2xl border border-line bg-bg/60 p-4 text-xs space-y-2.5 flex flex-col justify-between">' +
            '<div class="space-y-1">' +
              '<p class="text-[10px] font-extrabold uppercase tracking-wider text-mute">Shipping Address</p>' +
              '<p class="font-bold text-ink">' + escHtml(ord.customer_name || state.user.name || '') + '</p>' +
              '<p class="text-mute leading-snug">' + escHtml([ord.shipping_address, ord.city, ord.state, ord.pincode].filter(Boolean).join(', ') || [state.user.shipping_address, state.user.city, state.user.state, state.user.pincode].filter(Boolean).join(', ')) + '</p>' +
              (ord.customer_phone ? '<p class="text-mute">Phone: ' + escHtml(ord.customer_phone) + '</p>' : '') +
            '</div>' +
            '<div class="border-t border-line pt-2 space-y-1">' +
              (ord.subtotal !== undefined ? '<div class="flex justify-between text-mute"><span>Subtotal</span><span class="font-bold text-ink">' + inr(ord.subtotal) + '</span></div>' : '') +
              (ord.discount_amount > 0 ? '<div class="flex justify-between text-brand font-bold"><span>Discount' + (ord.coupon_code ? ' (' + escHtml(ord.coupon_code) + ')' : '') + '</span><span>−' + inr(ord.discount_amount) + '</span></div>' : '') +
              (ord.shipping_fee !== undefined ? '<div class="flex justify-between text-mute"><span>Express Shipping</span><span class="font-bold text-ink">' + (ord.shipping_fee === 0 ? 'FREE' : inr(ord.shipping_fee)) + '</span></div>' : '') +
              '<div class="flex justify-between font-extrabold text-ink border-t border-line pt-1"><span>Paid / Payable</span><span>' + escHtml(ord.total || inr(ord.total_amount || 0)) + '</span></div>' +
            '</div>' +
          '</div>' +
        '</div>' +

        '<div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-line">' +
          '<div class="flex flex-wrap gap-2">' +
            '<a href="' + escHtml(invoiceHref) + '" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 border border-line bg-bg hover:border-brand text-ink px-4 py-2 rounded-full text-xs font-bold transition">📄 View / Print Invoice</a>' +
            '<button type="button" data-action="reorder" data-id="' + escHtml(ord.id) + '" class="inline-flex items-center gap-1.5 bg-brand text-brandink px-4 py-2 rounded-full text-xs font-bold shadow-xs hover:opacity-95 transition">🔄 Buy Again</button>' +
            (ordHasSub ? '<button type="button" data-action="acc-tab" data-tab="subs" class="inline-flex items-center gap-1.5 border border-brand/40 bg-brand/5 text-brand px-3.5 py-2 rounded-full text-xs font-bold hover:bg-brand/10 transition">📅 Auto-Refill Schedule →</button>' : '') +
            '<a href="' + escHtml(helpWaUrl) + '" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 border border-line bg-surface hover:border-brand text-ink px-3.5 py-2 rounded-full text-xs font-bold transition">💬 Order Help</a>' +
          '</div>' +
          (canCancel ? '<button type="button" data-action="cancel-order" data-id="' + escHtml(ord.id) + '" class="text-xs font-bold text-brandred hover:underline px-3 py-1.5">✕ Cancel Order</button>' : '') +
        '</div>' +
      '</article>' +
    '</div>';
  }

  function renderAccountSubscriptions(subs) {
    var list = $('accSubsList');
    if (!list) return;

    if (!subs || subs.length === 0) {
      list.innerHTML = '<div class="rounded-3xl border border-line bg-surface p-10 text-center text-sm text-mute"><p class="font-bold text-ink text-base">No active capsule subscriptions yet</p><p class="text-xs mt-1">Select "Subscribe &amp; Save ' + ORELLI_CONFIG.subDiscountPct + '%" on any blend or custom pack to set automatic recurring deliveries.</p><a href="#series" class="inline-block mt-4 bg-brand text-brandink px-5 py-2.5 rounded-full text-xs font-bold">Explore Subscriptions →</a></div>';
      return;
    }

    var freqs = getAvailableSubFreqs();
    list.innerHTML = subs.map(function(sub) {
      var st = sub.status || 'Active';
      var badgeCls = st === 'Active' ? 'bg-emerald-600 text-white' : (st === 'Paused' ? 'bg-accent/30 text-ink' : 'bg-brandred/15 text-brandred');
      var freqOptions = freqs.map(function(f) {
        return '<option value="' + escHtml(f) + '"' + (f === sub.frequency ? ' selected' : '') + '>' + escHtml(f) + '</option>';
      }).join('');

      var daysLeft = Number(sub.days_until_next);
      var dueText = st !== 'Active'
        ? (st === 'Paused' ? 'Paused (Auto-dispatch on hold)' : 'Cancelled')
        : (daysLeft <= 0 ? 'Due for dispatch today' : (daysLeft === 1 ? 'Tomorrow' : 'In ' + daysLeft + ' days'));

      var upcomingHtml = (st === 'Active' && Array.isArray(sub.upcoming_dates) && sub.upcoming_dates.length > 0)
        ? '<div class="mt-3 pt-3 border-t border-line">' +
            '<p class="text-[10px] font-extrabold uppercase tracking-wider text-mute mb-1.5">Upcoming Refill Schedule (Kab Kab Aayegi):</p>' +
            '<div class="flex flex-wrap gap-1.5">' +
              sub.upcoming_dates.map(function(dt, i) {
                return '<span class="px-2.5 py-1 rounded-full text-[11px] font-bold ' + (i === 0 ? 'bg-brand text-brandink shadow-2xs' : 'bg-bg border border-line text-ink') + '">' +
                  (i === 0 ? 'Next: ' : '') + escHtml(dt) +
                '</span>';
              }).join('') +
            '</div>' +
          '</div>'
        : '';

      return '<article class="rounded-3xl border border-line bg-surface p-5 shadow-xs space-y-3">' +
        '<div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">' +
          '<div class="flex items-start gap-3.5 min-w-0">' +
            '<div class="w-12 h-12 rounded-2xl flex items-center justify-center text-white font-bold shrink-0 shadow-xs text-lg" style="background:' + escHtml(sub.color || '#154734') + '">☕</div>' +
            '<div class="min-w-0 space-y-1">' +
              '<div class="flex flex-wrap items-center gap-2">' +
                '<h3 class="font-display font-bold text-base sm:text-lg text-ink">' + escHtml(sub.title) + '</h3>' +
                '<span class="text-[10px] font-extrabold px-2.5 py-0.5 rounded-full ' + badgeCls + '">' + escHtml(st) + '</span>' +
                '<span class="text-[10px] font-bold text-mute font-mono">Orig #' + escHtml(sub.source_order || '') + '</span>' +
              '</div>' +
              '<p class="text-xs text-mute">' + escHtml(sub.variant) + '</p>' +
              '<p class="text-xs font-bold text-brand">' +
                'Qty ' + (sub.qty || 1) + ' &times; ' + inr(sub.price || 499) + ' • ' + escHtml(sub.frequency || '') +
              '</p>' +
              '<p class="text-[11px] text-ink/80 font-medium">' +
                '📅 Next Dispatch: <strong>' + escHtml(sub.next_dispatch_date || 'Scheduled') + '</strong> (' + escHtml(dueText) + ')' +
                (sub.shipping_summary ? ' • 📍 ' + escHtml(sub.shipping_summary) : '') +
              '</p>' +
            '</div>' +
          '</div>' +
          '<div class="flex flex-wrap items-center gap-2 shrink-0">' +
            (st !== 'Cancelled'
              ? '<select data-change-action="sub-freq" data-id="' + escHtml(sub.id) + '" class="rounded-xl border border-line bg-bg px-3 py-1.5 text-xs font-bold text-ink" aria-label="Change cadence">' + freqOptions + '</select>'
              : '') +
            (st === 'Active'
              ? '<button type="button" data-action="sub-skip" data-id="' + escHtml(sub.id) + '" class="border border-line bg-bg hover:border-brand px-3 py-1.5 rounded-full text-xs font-bold transition">⏭ Skip Next</button>' +
                '<button type="button" data-action="sub-pause" data-id="' + escHtml(sub.id) + '" class="border border-line bg-bg hover:border-brand px-3 py-1.5 rounded-full text-xs font-bold transition">⏸ Pause</button>'
              : (st === 'Paused'
                ? '<button type="button" data-action="sub-resume" data-id="' + escHtml(sub.id) + '" class="bg-brand text-brandink px-4 py-1.5 rounded-full text-xs font-bold shadow-xs">▶ Resume Plan</button>'
                : '')) +
            (st !== 'Cancelled' ? '<button type="button" data-action="sub-cancel" data-id="' + escHtml(sub.id) + '" data-title="' + escHtml(sub.title) + '" class="text-xs font-bold text-brandred hover:underline px-2.5 py-1.5">✕ Cancel Plan</button>' : '') +
          '</div>' +
        '</div>' +
        upcomingHtml +
      '</article>';
    }).join('');
  }

  function renderAccountAddresses() {
    var grid = $('accAddressGrid');
    if (!grid || !state.user) return;
    var addrs = Array.isArray(state.user.addresses) ? state.user.addresses : [];

    if (addrs.length === 0) {
      grid.innerHTML = '<div class="sm:col-span-2 lg:col-span-3 rounded-2xl border border-dashed border-line bg-surface p-8 text-center text-xs text-mute">No delivery addresses saved yet. Tap <strong>+ Add New Address</strong> above to save your Home or Office address.</div>';
      return;
    }

    grid.innerHTML = addrs.map(function(addr) {
      return '<div class="rounded-2xl border ' + (addr.is_default ? 'border-brand ring-1 ring-brand/20 bg-surface' : 'border-line bg-surface') + ' p-4 flex flex-col justify-between gap-3 shadow-2xs">' +
        '<div class="space-y-1 text-xs">' +
          '<div class="flex items-center justify-between gap-2">' +
            '<span class="font-extrabold uppercase tracking-wider text-[10px] px-2.5 py-0.5 rounded-full bg-bg border border-line text-ink">' + escHtml(addr.label || 'Home') + '</span>' +
            (addr.is_default ? '<span class="text-[10px] font-extrabold text-brand bg-brand/10 px-2 py-0.5 rounded-full">✓ Default</span>' : '') +
          '</div>' +
          '<p class="font-bold text-sm text-ink pt-1">' + escHtml(addr.name) + '</p>' +
          '<p class="text-mute leading-relaxed">' + escHtml(addr.address_line) + (addr.landmark ? ', Near ' + escHtml(addr.landmark) : '') + '</p>' +
          '<p class="text-ink font-medium">' + escHtml([addr.city, addr.state].filter(Boolean).join(', ')) + ' &ndash; ' + escHtml(addr.pincode) + '</p>' +
          '<p class="text-mute">Phone: ' + escHtml(addr.phone) + '</p>' +
        '</div>' +
        '<div class="flex items-center justify-between gap-2 border-t border-line pt-2.5 text-xs">' +
          '<div class="flex gap-3">' +
            '<button type="button" data-action="addr-edit" data-id="' + escHtml(addr.id) + '" class="font-bold text-brand hover:underline">Edit</button>' +
            (!addr.is_default ? '<button type="button" data-action="addr-default" data-id="' + escHtml(addr.id) + '" class="font-bold text-ink hover:underline">Set Default</button>' : '') +
          '</div>' +
          '<button type="button" data-action="addr-delete" data-id="' + escHtml(addr.id) + '" class="font-bold text-brandred hover:underline">Delete</button>' +
        '</div>' +
      '</div>';
    }).join('');
  }

  window.openAddressForm = function(addrId) {
    var form = $('accAddressForm');
    if (!form) return;
    var existing = (state.user && Array.isArray(state.user.addresses) && addrId)
      ? state.user.addresses.find(function(a) { return a.id === addrId; })
      : null;

    $('addrFormTitle').textContent = existing ? 'Edit Delivery Address' : 'Add New Delivery Address';
    $('addrEditId').value = existing ? existing.id : '';
    $('addrLabel').value = existing ? (existing.label || 'Home') : 'Home';
    $('addrName').value = existing ? (existing.name || '') : (state.user && state.user.name !== 'Coffee Enthusiast' ? state.user.name : '');
    $('addrPhone').value = existing ? (existing.phone || '') : ((state.user && state.user.phone) || '');
    $('addrLine').value = existing ? (existing.address_line || '') : '';
    $('addrLandmark').value = existing ? (existing.landmark || '') : '';
    $('addrCity').value = existing ? (existing.city || '') : '';
    $('addrPin').value = existing ? (existing.pincode || '') : '';
    $('addrState').value = existing ? (existing.state || '') : '';
    $('addrDefault').checked = existing ? !!existing.is_default : (!(state.user && state.user.addresses && state.user.addresses.length));

    form.classList.remove('hidden');
    form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  };

  window.closeAddressForm = function() {
    if ($('accAddressForm')) $('accAddressForm').classList.add('hidden');
  };

  window.saveAddressBookEntry = function(e) {
    e.preventDefault();
    postJson(ORELLI_CONFIG.endpoints.authAddressesSave, {
      id: $('addrEditId').value || null,
      label: $('addrLabel').value,
      name: $('addrName').value.trim(),
      phone: $('addrPhone').value.trim(),
      address_line: $('addrLine').value.trim(),
      landmark: $('addrLandmark').value.trim(),
      city: $('addrCity').value.trim(),
      state: $('addrState').value,
      pincode: $('addrPin').value.trim(),
      is_default: $('addrDefault').checked
    }).then(function(res) {
      if (res.ok && res.data && res.data.customer) {
        state.user = Object.assign({}, res.data.customer, { orders: (state.user && state.user.orders) || [] });
        saveAuth();
        window.closeAddressForm();
        renderAccountView();
        showToast('✓ Delivery address saved!');
      } else {
        showToast((res.data && res.data.message) || 'Could not save address. Please check fields.');
      }
    }).catch(function() {
      showToast('Could not save address. Please check your connection and retry.');
    });
  };

  window.setDefaultAddress = function(addrId) {
    var existing = (state.user && Array.isArray(state.user.addresses))
      ? state.user.addresses.find(function(a) { return a.id === addrId; })
      : null;
    if (!existing) return;
    postJson(ORELLI_CONFIG.endpoints.authAddressesSave, Object.assign({}, existing, { is_default: true }))
      .then(function(res) {
        if (res.ok && res.data && res.data.customer) {
          state.user = Object.assign({}, res.data.customer, { orders: (state.user && state.user.orders) || [] });
          saveAuth();
          renderAccountView();
          showToast('✓ Default address updated!');
        } else {
          showToast((res.data && res.data.message) || 'Could not update default address.');
        }
      })
      .catch(function() { showToast('Could not update default address. Please retry.'); });
  };

  window.deleteSavedAddress = function(addrId) {
    openUiDialog({
      title: 'Remove Saved Address',
      message: 'Are you sure you want to remove this saved address?',
      confirmText: 'Remove',
      onConfirm: function() {
        fetch(ORELLI_CONFIG.endpoints.authAddressesDeleteBase + '/' + encodeURIComponent(addrId), {
          method: 'DELETE',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': ORELLI_CONFIG.csrf
          }
        }).then(parseJsonResponse).then(function(res) {
          var data = res.data;
          if (res.ok && data && data.ok && data.customer) {
            state.user = Object.assign({}, data.customer, { orders: (state.user && state.user.orders) || [] });
            saveAuth();
            renderAccountView();
            showToast('Address removed.');
          } else {
            showToast((data && data.message) || 'Could not remove address.');
          }
        }).catch(function() { showToast('Could not remove address. Please retry.'); });
      }
    });
  };

  window.updateCustomerSub = function(subId, changes) {
    postJson(ORELLI_CONFIG.endpoints.authSubscriptions, Object.assign({ id: subId }, changes))
      .then(function(res) {
        if (res.ok && res.data && res.data.customer) {
          state.user = Object.assign({}, res.data.customer, { orders: (state.user && state.user.orders) || [] });
          saveAuth();
          renderAccountView();
          showToast(changes.action === 'skip' ? '✓ Next delivery skipped cleanly!' : '✓ Subscription schedule updated!');
        } else {
          showToast((res.data && res.data.message) || 'Could not update subscription.');
          renderAccountView();
        }
      })
      .catch(function() {
        showToast('Could not update subscription. Please check your connection and retry.');
        renderAccountView();
      });
  };

  window.cancelCustomerSubscription = function(subId, title) {
    openUiDialog({
      title: 'Cancel Auto-Refill',
      message: 'Cancel your auto-refill subscription for "' + (title || 'capsules') + '"? Future automatic dispatches will stop immediately.',
      confirmText: 'Cancel Subscription',
      onConfirm: function() {
        window.updateCustomerSub(subId, { status: 'Cancelled' });
      }
    });
  };

  window.reorderFromAccount = function(orderNum) {
    if (!state.user || !Array.isArray(state.user.orders)) return;
    var ord = state.user.orders.find(function(o) { return o.id === orderNum; });
    if (!ord || !Array.isArray(ord.items_json) || ord.items_json.length === 0) return;

    var added = 0;
    var skipped = 0;
    ord.items_json.forEach(function(it, idx) {
      var isSub = !!(ORELLI_CONFIG.subEnabled && it.isSub);
      var freq = isSub ? (it.subFreq || ORELLI_CONFIG.defaultFreq) : null;
      var qty = Math.max(1, Math.min(MAX_CART_QTY, Number(it.qty || 1)));

      if (isBuilderCartItem(it)) {
        var sz = builderSizeForItem(it);
        var breakdownStr = stripVariantSuffix(it.variant);
        var packBase = builderPackBaseFromBreakdown(breakdownStr, sz);
        if (!(packBase > 0)) { skipped++; return; }
        addItemToCart({
          id: 'custom-pack-' + sz.n + (isSub ? '-sub-' + slugifyFreq(freq) : '') + '-' + Date.now() + '-' + idx,
          title: it.title,
          variant: breakdownStr + builderVariantSuffix(isSub, freq),
          price: builderSubPrice(packBase, isSub, freq),
          packBase: packBase,
          qty: qty,
          color: it.color || '#154734',
          isSub: isSub,
          subFreq: freq
        });
        added++;
        return;
      }

      var blendObj = findBlendByName(it.title);
      if (!blendObj || !blendObj.s) { skipped++; return; }
      if (isSub && blendObj.allowSub === false) { isSub = false; freq = null; }
      // Re-add the same pack size if it is still offered, otherwise the blend's main pack.
      var reorderPack = findBlendPack(blendObj, cartItemPackN({ variant: it.variant }, blendObj)) || blendPacks(blendObj)[0];
      var pct = isSub ? getBlendSubPct(reorderPack.n, blendObj, freq) : 0;
      addItemToCart({
        id: getBlendCartItemId(blendObj.id, reorderPack.n, isSub, freq),
        blendId: blendObj.id,
        pack: reorderPack.n,
        title: blendObj.n,
        variant: buildBlendVariant(blendObj, isSub, freq, pct, reorderPack),
        price: isSub ? Math.round(reorderPack.p * (1 - pct / 100)) : Math.round(reorderPack.p),
        qty: qty,
        color: blendObj.c || it.color || '#154734',
        isSub: isSub,
        subFreq: freq
      });
      added++;
    });
    if (added === 0) {
      showToast('These items are no longer available.');
      return;
    }
    if (skipped > 0) {
      showToast('✓ ' + added + ' item(s) added. ' + skipped + ' item(s) are no longer available.');
      window.openCart();
      return;
    }
    showToast('✓ Items added back to your cart!');
    window.openCart();
  };

  window.cancelCustomerOrder = function(orderNum) {
    openUiDialog({
      title: 'Cancel Order #' + orderNum,
      message: 'Are you sure you want to cancel Order #' + orderNum + '?',
      confirmText: 'Cancel Order',
      onConfirm: function() {
        postJson(ORELLI_CONFIG.endpoints.authOrderCancelBase + '/' + encodeURIComponent(orderNum) + '/cancel', {})
          .then(function(res) {
            if (res.ok && res.data && res.data.ok) {
              if (res.data.customer) {
                state.user = Object.assign({}, res.data.customer, { orders: res.data.orders || state.user.orders });
              } else {
                state.user.orders = res.data.orders || state.user.orders;
              }
              saveAuth();
              renderAccountView();
              showToast('Order #' + orderNum + ' cancelled.');
            } else {
              showToast((res.data && res.data.message) || 'Could not cancel order.');
            }
          })
          .catch(function() { showToast('Could not cancel order. Please retry.'); });
      }
    });
  };

  window.saveCustomerProfile = function(e) {
    e.preventDefault();
    postJson(ORELLI_CONFIG.endpoints.authProfile, {
      name: ($('profName') && $('profName').value.trim()) || '',
      email: ($('profEmail') && $('profEmail').value.trim()) || '',
      shipping_address: ($('profAddress') && $('profAddress').value.trim()) || '',
      city: ($('profCity') && $('profCity').value.trim()) || '',
      state: ($('profState') && $('profState').value) || '',
      pincode: ($('profPincode') && $('profPincode').value.trim()) || ''
    }).then(function(res) {
      if (res.ok && res.data && res.data.customer) {
        state.user = Object.assign({}, res.data.customer, { orders: (state.user && state.user.orders) || [] });
        saveAuth();
        renderAccountView();
        showToast('✓ Profile & default address saved!');
      } else {
        showToast((res.data && res.data.message) || 'Please verify your profile fields.');
      }
    }).catch(function() { showToast('Could not save profile. Please retry.'); });
  };

  window.logout = function() {
    postJson(ORELLI_CONFIG.endpoints.authLogout, {}).catch(function() {});
    state.user = null;
    saveAuth();
    renderAccountView();
    if (location.hash === '#account') {
      location.hash = '';
    }
    showToast('Logged out successfully.');
  };

  // -------------------------------------------------------------
  // CONTACT PAGE
  // -------------------------------------------------------------
  window.handleContactSubmit = function(e) {
    e.preventDefault();
    var name = ($('cntName') && $('cntName').value.trim()) || '';
    var phone = ($('cntPhone') && $('cntPhone').value.trim()) || '';
    var email = ($('cntEmail') && $('cntEmail').value.trim()) || '';
    var message = ($('cntMessage') && $('cntMessage').value.trim()) || '';

    postJson(ORELLI_CONFIG.endpoints.inquiries, { name: name, phone: phone, email: email, message: message })
      .then(function(res) {
        if (!res.ok || !res.data || !res.data.ok) {
          if ($('contactSuccess')) $('contactSuccess').classList.add('hidden');
          showToast((res.data && res.data.message) || 'Please check your inquiry details and try again.');
          return;
        }
        var tkt = res.data.ticket_no || '';
        var waText = encodeURIComponent(
          'Hello Orelli Team! (Ticket #' + tkt + ')\nName: ' + name + '\nNumber: ' + phone + '\nEmail: ' + email + '\nReason: ' + message
        );
        var mailSubject = encodeURIComponent('Orelli Inquiry #' + tkt + ' - ' + name);
        var mailBody = encodeURIComponent(
          'Name: ' + name + '\nNumber: ' + phone + '\nEmail: ' + email + '\n\nReason:\n' + message
        );
        if ($('cntWaFollowup')) $('cntWaFollowup').href = 'https://wa.me/' + ORELLI_CONFIG.whatsappNumber + '?text=' + waText;
        if ($('cntMailFollowup')) $('cntMailFollowup').href = 'mailto:' + ORELLI_CONFIG.supportEmail + '?subject=' + mailSubject + '&body=' + mailBody;
        $('ticketNum').textContent = '#' + tkt;
        $('contactSuccess').classList.remove('hidden');
        $('contactForm').reset();
        showToast('Inquiry ticket #' + tkt + ' saved!');
      })
      .catch(function() {
        showToast('Please check your inquiry details and try again.');
      });
  };

  // -------------------------------------------------------------
  // CART OPERATIONS & SYNC
  // -------------------------------------------------------------
  function loadCart() {
    if (Array.isArray(ORELLI_CONFIG.authCustomerCart) && ORELLI_CONFIG.authCustomerCart.length > 0) {
      state.cart = ORELLI_CONFIG.authCustomerCart;
      try { localStorage.setItem('orelli_cart', JSON.stringify(state.cart)); } catch(e) {}
    } else {
      try {
        var saved = localStorage.getItem('orelli_cart');
        if (saved) state.cart = JSON.parse(saved);
      } catch(e) {}
    }
    if (!Array.isArray(state.cart)) state.cart = [];
    // Drop malformed entries and clamp quantities from older stored carts.
    state.cart = state.cart.filter(function(it) { return it && it.id && Number(it.price) > 0; }).map(function(it) {
      it.qty = Math.max(1, Math.min(MAX_CART_QTY, Math.floor(Number(it.qty) || 1)));
      return it;
    });
    // Custom packs saved before the "multiples of 10" rule can no longer be ordered.
    var beforeCount = state.cart.length;
    state.cart = state.cart.filter(function(it) {
      return !isBuilderCartItem(it) || builderLinesAreWholeSteps(it.variant);
    });
    var droppedPacks = beforeCount - state.cart.length;
    var repriced = state.cart.filter(refreshCartItemPrice).length > 0;
    try {
      var coupon = localStorage.getItem('orelli_coupon');
      if (coupon && couponSubtotal() > 0) {
        var subForCoupon = couponSubtotal();
        postJson(ORELLI_CONFIG.endpoints.coupon, { code: coupon, subtotal: subForCoupon })
          .then(function(res) {
            if (isCouponResponseValid(res) && !res.data.cleared) {
              applyCouponState(res.data);
            } else {
              clearCouponState();
            }
            renderCart();
          })
          .catch(function() {});
      } else if (coupon) {
        localStorage.removeItem('orelli_coupon');
      }
    } catch(e) {}
    if (droppedPacks > 0) {
      saveCart();
      showToast('Custom packs now come in multiples of ' + BUILDER_STEP + ' capsules per blend. Please build your pack again.');
      return;
    }
    if (repriced) {
      saveCart();
      showToast('Prices in your cart were updated.');
      return;
    }
    renderCart();
  }
  window.loadCart = loadCart;

  var MAX_CART_QTY = 100;

  function cartSubtotal() {
    return state.cart.reduce(function(sum, it) { return sum + (Number(it.price) * Number(it.qty)); }, 0);
  }

  // Subscription items already carry their own discount, so coupons only count one-time items (same rule as the server).
  function couponSubtotal() {
    return state.cart.reduce(function(sum, it) { return it.isSub ? sum : sum + (Number(it.price) * Number(it.qty)); }, 0);
  }

  function cartHasSubItems() {
    return state.cart.some(function(it) { return !!it.isSub; });
  }

  var COUPON_SUB_ONLY_MSG = 'Coupons do not apply to subscription items. They already include the subscription discount.';

  function couponErrorMessage(message) {
    message = message || '✕ Invalid coupon code.';
    return (cartHasSubItems() && /minimum order/i.test(message)) ? message + ' Only one-time items count.' : message;
  }

  // Coupon endpoint returns `valid` (and, after the backend update, `ok` too).
  function isCouponResponseValid(res) {
    return !!(res && res.ok && res.data && (res.data.valid || res.data.ok));
  }

  function applyCouponState(data) {
    state.discountCode = data.code;
    state.discountType = data.discount_type || 'percent';
    state.discountRate = state.discountType === 'fixed'
      ? 0
      : (data.discount_rate !== undefined && data.discount_rate !== null
          ? Number(data.discount_rate) || 0
          : (Number(data.discount_percent) || 0) / 100);
    state.discountFixed = state.discountType === 'fixed' ? (Number(data.discount_percent) || 0) : 0;
    state.maxDiscount = Number(data.max_discount_amount) || 0;
    try { localStorage.setItem('orelli_coupon', data.code); } catch(e) {}
  }

  function clearCouponState() {
    state.discountCode = null;
    state.discountRate = 0;
    state.discountType = 'percent';
    state.discountFixed = 0;
    state.maxDiscount = 0;
    try { localStorage.removeItem('orelli_coupon'); } catch(e) {}
  }

  function describeCouponDiscount() {
    if (state.discountType === 'fixed') return inr(state.discountFixed) + ' OFF';
    var lbl = Math.round((Number(state.discountRate) || 0) * 100) + '% OFF';
    if (state.maxDiscount > 0) lbl += ' up to ' + inr(state.maxDiscount);
    return lbl;
  }

  var couponRevalidateTimer = null;
  function saveCart() {
    if (state.cart.length === 0) {
      clearCouponState();
    } else if (state.discountCode && couponSubtotal() <= 0) {
      showToast('Coupon ' + state.discountCode + ' removed. ' + COUPON_SUB_ONLY_MSG);
      clearCouponState();
    } else if (state.discountCode) {
      // Debounced re-validation (min-order / usage limits may change with the cart).
      clearTimeout(couponRevalidateTimer);
      couponRevalidateTimer = setTimeout(function() {
        var codeAtRequest = state.discountCode;
        if (!codeAtRequest) return;
        postJson(ORELLI_CONFIG.endpoints.coupon, { code: codeAtRequest, subtotal: couponSubtotal() })
          .then(function(res) {
            if (state.discountCode !== codeAtRequest) return;
            if (isCouponResponseValid(res) && !res.data.cleared) {
              applyCouponState(res.data);
            } else {
              clearCouponState();
              if (res && res.data && res.data.message) showToast(couponErrorMessage(res.data.message));
            }
            renderCart();
          })
          .catch(function() {});
      }, 300);
    }
    try {
      localStorage.setItem('orelli_cart', JSON.stringify(state.cart));
      if (state.discountCode) {
        localStorage.setItem('orelli_coupon', state.discountCode);
      }
    } catch(e) {}
    if (state.user) {
      postJson(ORELLI_CONFIG.endpoints.authCart, { cart: state.cart }).catch(function() {});
    }
    renderCart();
  }
  window.saveCart = saveCart;

  function addItemToCart(item) {
    item.qty = Math.max(1, Math.floor(Number(item.qty) || 1));
    var existing = state.cart.find(function(it) { return it.id === item.id; });
    if (existing) {
      existing.qty = Math.min(MAX_CART_QTY, existing.qty + item.qty);
      // Prices may have changed (e.g. a different plan discount) — keep the latest computed price.
      if (Number(item.price) > 0) existing.price = item.price;
      if (item.variant) existing.variant = item.variant;
      if (existing.qty >= MAX_CART_QTY) showToast('Maximum ' + MAX_CART_QTY + ' units per item.');
    } else {
      item.qty = Math.min(MAX_CART_QTY, item.qty);
      state.cart.push(item);
    }
    saveCart();
    var cartBtn = $('cartBtn');
    if (cartBtn) {
      cartBtn.classList.add('ring-2', 'ring-accent', 'scale-105');
      setTimeout(function() {
        cartBtn.classList.remove('ring-2', 'ring-accent', 'scale-105');
      }, 500);
    }
  }
  window.addItemToCart = addItemToCart;

  window.updateCartQty = function(id, delta) {
    var item = state.cart.find(function(it) { return it.id === id; });
    if (!item) return;
    var nextQty = item.qty + Number(delta || 0);
    if (nextQty > MAX_CART_QTY) {
      showToast('Maximum ' + MAX_CART_QTY + ' units per item.');
      nextQty = MAX_CART_QTY;
    }
    item.qty = nextQty;
    if (item.qty <= 0) {
      state.cart = state.cart.filter(function(it) { return it.id !== id; });
    }
    saveCart();
  };

  // ---- Cart item pricing helpers (mirror server-side authoritative pricing) ----
  function stripVariantSuffix(variant) {
    // Removes the trailing balanced "( ... )" group, even if it contains nested parentheses.
    var v = String(variant || '').trim();
    if (v.charAt(v.length - 1) !== ')') return v;
    var depth = 0;
    for (var i = v.length - 1; i >= 0; i--) {
      var ch = v.charAt(i);
      if (ch === ')') depth++;
      else if (ch === '(') {
        depth--;
        if (depth === 0) return v.slice(0, i).trim();
      }
    }
    return v;
  }

  function isBuilderCartItem(item) {
    return /^Custom\s+\d+-Capsule\s+Pack$/i.test(String(item && item.title || ''));
  }

  function cartItemBlend(item) {
    if (!item) return null;
    if (item.blendId) {
      var byId = findBlendById(item.blendId);
      if (byId) return byId;
    }
    if (typeof item.id === 'string' && item.id.indexOf('blend-') === 0) {
      var slug = item.id.slice(6).replace(/-sub(-.*)?$/, '').replace(/-\d+$/, '');
      var bySlug = findBlendById(slug);
      if (bySlug) return bySlug;
    }
    return findBlendByName(item.title);
  }

  // Parses "10× Blend A, 20× Blend B (suffix)" into the builder pack price before subscription discount.
  function builderPackBaseFromBreakdown(breakdownStr, sz) {
    if (!sz) return null;
    var parts = String(breakdownStr || '').split(',').map(function(p) { return p.trim(); }).filter(Boolean);
    if (parts.length === 0) return null;
    var subtotal = 0;
    var pods = 0;
    for (var i = 0; i < parts.length; i++) {
      var pm = parts[i].match(/^(\d+)\s*[×xX]\s*(.+)$/);
      if (!pm) return null;
      var bObj = findBlendByName(pm[2]);
      if (!bObj || Number(pm[1]) % BUILDER_STEP !== 0) return null;
      pods += Number(pm[1]);
      subtotal += Number(pm[1]) * (bObj.p / blendPieces(bObj));
    }
    if (pods !== Number(sz.n)) return null;
    return Math.round(subtotal) - Math.round(subtotal * (Number(sz.d) || 0));
  }

  function builderLinesAreWholeSteps(variant) {
    return stripVariantSuffix(variant).split(',').every(function(line) {
      var m = line.trim().match(/^(\d+)\s*[×xX]/);
      return !m || Number(m[1]) % BUILDER_STEP === 0;
    });
  }

  function builderSizeForItem(item) {
    var m = String(item && item.title || '').match(/^Custom\s+(\d+)-Capsule\s+Pack$/i);
    if (!m) return null;
    return BUILDER_SIZES.find(function(s) { return Number(s.n) === Number(m[1]); }) || null;
  }

  // Mirrors Subscription::builderDiscountPercent(): per-cadence discount, else the store-wide default.
  function builderSubPct(freq) {
    var needle = String(freq || '').trim().toLowerCase();
    var pcts = ORELLI_CONFIG.subBuilderPcts || {};
    var key = Object.keys(pcts).find(function(k) { return k.trim().toLowerCase() === needle; });
    return Number(key !== undefined ? pcts[key] : ORELLI_CONFIG.subBuilderPct) || 0;
  }

  function builderSubDiscount(packBase, freq) {
    return Math.round(packBase * builderSubPct(freq) / 100);
  }

  function builderSubPrice(packBase, isSub, freq) {
    return isSub ? (packBase - builderSubDiscount(packBase, freq)) : packBase;
  }

  function getCartItemSubPct(item, freq) {
    if (isBuilderCartItem(item)) return builderSubPct(freq || item.subFreq);
    var b = cartItemBlend(item);
    if (b) return getBlendSubPct(cartItemPackN(item, b), b, freq || item.subFreq);
    return Number(ORELLI_CONFIG.subDiscountPct);
  }

  function getCartItemFreqChoices(item) {
    var b = isBuilderCartItem(item) ? null : cartItemBlend(item);
    if (b && Array.isArray(b.subPlans) && b.subPlans.some(function(sp) { return sp && sp.active !== false && sp.label; })) {
      return getProductSubPlans(b).map(function(sp) { return { label: String(sp.label), pct: Number(sp.discount_percent) || 0 }; });
    }
    return getAvailableSubFreqs().map(function(f) { return { label: f, pct: getCartItemSubPct(item, f) }; });
  }

  function buildBlendVariant(b, isSub, freq, pct, pk, grind) {
    var suffix = isSub ? ' (' + freqShort(freq) + ' • ' + pct + '% Off)' : ' (One-time)';
    if (isBeans(b)) {
      return packLabel(b, pk ? pk.n : blendPieces(b)) + (grind ? ' • ' + grind : '') + suffix;
    }
    return (pk ? pk.n : blendPieces(b)) + ' capsules (' + b.i + '/13 Intensity)' + suffix;
  }

  function builderVariantSuffix(isSub, freq) {
    return isSub ? ' (' + freqShort(freq) + ' • ' + builderSubPct(freq) + '% Sub Off)' : ' (One-time)';
  }

  // Admin may change a price after an item was saved in the cart; the server always charges the current one.
  // Returns true when the saved price was out of date.
  function refreshCartItemPrice(item) {
    var oldPrice = Number(item.price);
    var isSub = !!item.isSub;
    if (isBuilderCartItem(item)) {
      var lines = stripVariantSuffix(item.variant);
      var packBase = builderPackBaseFromBreakdown(lines, builderSizeForItem(item));
      if (!(packBase > 0)) return false;
      item.packBase = packBase;
      item.price = builderSubPrice(packBase, isSub, item.subFreq);
      if (item.price !== oldPrice) item.variant = lines + builderVariantSuffix(isSub, item.subFreq);
      return item.price !== oldPrice;
    }
    var b = cartItemBlend(item);
    var pk = b && findBlendPack(b, cartItemPackN(item, b));
    if (!pk) return false;
    var pct = isSub ? getBlendSubPct(pk.n, b, item.subFreq) : 0;
    item.price = Math.round(isSub ? pk.p * (1 - pct / 100) : pk.p);
    if (item.price !== oldPrice) item.variant = buildBlendVariant(b, isSub, item.subFreq, pct, pk, cartItemGrind(item));
    return item.price !== oldPrice;
  }

  window.removeCartItem = function(id) {
    state.cart = state.cart.filter(function(it) { return it.id !== id; });
    saveCart();
  };

  window.updateCartItemFreq = function(id, newFreq) {
    var idx = state.cart.findIndex(function(it) { return it.id === id; });
    if (idx === -1) return;
    var item = state.cart[idx];
    if (!item || !item.isSub) return;

    item.subFreq = newFreq;
    var pct = getCartItemSubPct(item, newFreq);

    if (isBuilderCartItem(item)) {
      var breakdownStr = stripVariantSuffix(item.variant);
      var packBase = Number(item.packBase) > 0 ? Number(item.packBase) : builderPackBaseFromBreakdown(breakdownStr, builderSizeForItem(item));
      if (packBase > 0) {
        item.packBase = packBase;
        item.price = builderSubPrice(packBase, true, newFreq);
      }
      item.variant = breakdownStr + builderVariantSuffix(true, newFreq);
    } else {
      var b = cartItemBlend(item);
      if (b) {
        var itemPack = findBlendPack(b, cartItemPackN(item, b)) || blendPacks(b)[0];
        item.blendId = b.id;
        item.pack = itemPack.n;
        item.price = Math.round(itemPack.p * (1 - pct / 100));
        item.variant = buildBlendVariant(b, true, newFreq, pct, itemPack, cartItemGrind(item));
        var nextId = getBlendCartItemId(b.id, itemPack.n, true, newFreq, cartItemGrind(item));
        var mergeTarget = state.cart.find(function(other, oIdx) { return oIdx !== idx && other.id === nextId; });
        if (mergeTarget) {
          mergeTarget.qty = Math.min(MAX_CART_QTY, mergeTarget.qty + item.qty);
          mergeTarget.price = item.price;
          mergeTarget.variant = item.variant;
          mergeTarget.subFreq = newFreq;
          state.cart.splice(idx, 1);
        } else {
          item.id = nextId;
        }
      } else if (typeof item.variant === 'string') {
        item.variant = stripVariantSuffix(item.variant) + ' (' + freqShort(newFreq) + ' • ' + pct + '% Off)';
      }
    }
    saveCart();
  };

  function renderCart() {
    var totalQty = state.cart.reduce(function(sum, it) { return sum + it.qty; }, 0);
    $('cartCountBadge').textContent = totalQty;
    $('drawerBadge').textContent = totalQty;

    var container = $('cartItemsList');
    if (!container) return;

    if (state.cart.length === 0) {
      container.innerHTML = `
        <div class="h-full flex flex-col items-center justify-center text-center p-8 text-mute">
          <span class="text-5xl mb-3">☕</span>
          <p class="font-bold text-base text-ink font-display">Your cart is empty</p>
          <p class="text-xs mt-1">Explore our 5 signature blends (100% Vegetarian & Recyclable).</p>
          <button type="button" onclick="window.closeCart(); location.hash='series';" class="mt-4 bg-brand text-brandink px-5 py-2.5 rounded-full text-xs font-bold">
            Shop Capsules
          </button>
        </div>
      `;
    } else {
      container.innerHTML = state.cart.map(function(item) {
        var safeId = escHtml(item.id);
        var subBadgeHtml = '';
        if (item.isSub) {
          var currentFreq = item.subFreq || ORELLI_CONFIG.defaultFreq;
          var freqChoices = getCartItemFreqChoices(item);
          if (!freqChoices.some(function(fc) { return fc.label === currentFreq; })) {
            freqChoices.unshift({ label: currentFreq, pct: getCartItemSubPct(item, currentFreq) });
          }
          var freqOpts = freqChoices.map(function(fc) {
            return '<option value="' + escHtml(fc.label) + '"' + (fc.label === currentFreq ? ' selected' : '') + '>' + escHtml(fc.label) + ' (' + fc.pct + '% off)</option>';
          }).join('');
          subBadgeHtml =
            '<div class="mt-1 flex flex-wrap items-center gap-1">' +
              '<span class="inline-block bg-accent/20 border border-accent/40 text-ink text-[9px] font-extrabold px-1.5 py-0.2 rounded-full">⚡ Save ' + escHtml(getCartItemSubPct(item, currentFreq)) + '%</span>' +
              '<select data-change-action="cart-freq" data-id="' + safeId + '" class="rounded border border-brand/30 bg-bg text-ink px-1.5 py-0.5 text-[9px] font-bold max-w-[145px] truncate cursor-pointer" aria-label="Delivery frequency">' + freqOpts + '</select>' +
            '</div>';
        }
        var safeColor = /^#[0-9a-fA-F]{3,8}$/.test(String(item.color || '')) ? item.color : 'var(--brand)';
        return `
          <div class="py-2.5 sm:py-3.5 flex gap-2.5 sm:gap-3 items-center">
            <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl flex items-center justify-center font-bold text-white shrink-0 shadow-sm text-base" style="background:${safeColor}">
              ☕
            </div>
            <div class="flex-1 min-w-0">
              <h4 class="font-bold text-xs sm:text-sm text-ink truncate">${escHtml(item.title)}</h4>
              <p class="text-[10px] sm:text-[11px] text-mute line-clamp-1">${escHtml(item.variant)}</p>
              ${subBadgeHtml}
              <p class="text-xs font-bold text-ink mt-0.5">${inr(item.price)}</p>
            </div>
            <div class="flex items-center border border-line rounded-full bg-bg shrink-0">
              <button type="button" data-action="cart-qty" data-id="${safeId}" data-delta="-1" class="w-6 h-6 sm:w-7 sm:h-7 text-xs sm:text-sm font-bold hover:text-brand flex items-center justify-center" aria-label="Decrease">−</button>
              <span class="w-5 sm:w-6 text-center text-xs font-bold">${escHtml(item.qty)}</span>
              <button type="button" data-action="cart-qty" data-id="${safeId}" data-delta="1" class="w-6 h-6 sm:w-7 sm:h-7 text-xs sm:text-sm font-bold hover:text-brand flex items-center justify-center disabled:opacity-30" aria-label="Increase" ${Number(item.qty) >= MAX_CART_QTY ? 'disabled' : ''}>+</button>
            </div>
            <button type="button" data-action="cart-remove" data-id="${safeId}" class="text-mute hover:text-brandred p-1 shrink-0" title="Remove" aria-label="Remove item">
              🗑️
            </button>
          </div>
        `;
      }).join('') + '<div class="h-4"></div>';
    }

    var subtotal = state.cart.reduce(function(sum, it) { return sum + (it.price * it.qty); }, 0);
    var discount = calcCartDiscount();
    var shipping = (subtotal - discount >= ORELLI_CONFIG.freeShipMin || subtotal === 0) ? 0 : ORELLI_CONFIG.stdShipFee;
    var total = Math.max(0, subtotal - discount + shipping);

    $('cartSubtotal').textContent = inr(subtotal);

    if (discount > 0) {
      $('cartDiscountRow').classList.remove('hidden');
      $('cartDiscountLbl').textContent = 'Discount (' + state.discountCode + ')';
      $('cartDiscountVal').textContent = '−' + inr(discount);
      if ($('couponMsg') && state.discountCode) {
        $('couponMsg').textContent = '✓ ' + state.discountCode + ' applied (' + describeCouponDiscount() + ')';
        $('couponMsg').className = 'text-[11px] font-bold text-brand block mt-1';
      }
      if ($('couponInput') && !$('couponInput').value) {
        $('couponInput').value = state.discountCode;
      }
    } else {
      $('cartDiscountRow').classList.add('hidden');
      if ($('couponMsg') && (!$('couponInput').value || (!state.discountCode && $('couponMsg').textContent.charAt(0) === '✓'))) {
        $('couponMsg').textContent = '';
        $('couponMsg').className = 'text-[11px] font-bold hidden';
      }
    }

    if ($('couponSubNote')) {
      $('couponSubNote').textContent = couponSubtotal() > 0
        ? 'Coupons apply to one-time items only. Subscription items already include their discount.'
        : COUPON_SUB_ONLY_MSG;
      $('couponSubNote').classList.toggle('hidden', !cartHasSubItems());
    }

    $('cartShippingVal').textContent = shipping === 0 ? 'FREE (1-2 Days)' : inr(shipping);
    $('cartTotalVal').textContent = inr(total);

    // Free-shipping progress uses the same basis as the fee: subtotal after coupon discount.
    var shipBasis = Math.max(0, subtotal - discount);
    var shipRemain = Math.max(0, ORELLI_CONFIG.freeShipMin - shipBasis);
    var shipPct = ORELLI_CONFIG.freeShipMin > 0 ? Math.min(100, Math.round((shipBasis / ORELLI_CONFIG.freeShipMin) * 100)) : 100;
    $('freeShipBar').style.width = shipPct + '%';

    if (subtotal === 0) {
      $('freeShipText').textContent = 'Add items for free express 1-2 day delivery';
    } else if (shipRemain > 0) {
      $('freeShipText').textContent = 'Add ' + inr(shipRemain) + ' more for FREE Express Shipping (1-2 Days)';
    } else {
      $('freeShipText').textContent = '🎉 FREE Pan-India Express Shipping (1-2 Days) Unlocked!';
    }

    if (typeof window.syncHomeCardsWithCart === 'function') {
      window.syncHomeCardsWithCart();
    }
    if ($('productView') && !$('productView').hidden && BLENDS.length > 0 && typeof renderProductView === 'function') {
      renderProductView();
    }
  }

  window.openCart = function() {
    $('cartDrawerBackdrop').classList.remove('hidden');
    setTimeout(function() {
      $('cartDrawerBackdrop').classList.remove('opacity-0');
      $('cartDrawer').classList.remove('translate-x-full');
    }, 10);
  };

  window.closeCart = function() {
    $('cartDrawerBackdrop').classList.add('opacity-0');
    $('cartDrawer').classList.add('translate-x-full');
    setTimeout(function() {
      $('cartDrawerBackdrop').classList.add('hidden');
    }, 300);
  };

  $('cartBtn').addEventListener('click', window.openCart);

  // Delegated handlers for dynamically rendered cart / account markup (no user data inside inline JS).
  document.addEventListener('click', function(e) {
    var el = e.target.closest('[data-action]');
    if (!el) return;
    var id = el.getAttribute('data-id');
    switch (el.getAttribute('data-action')) {
      case 'cart-qty': window.updateCartQty(id, Number(el.getAttribute('data-delta')) || 0); break;
      case 'cart-remove': window.removeCartItem(id); break;
      case 'open-order':
        if (e.target.closest('[data-stop-row]')) return;
        window.openAccountOrderDetail(id);
        break;
      case 'close-order': window.closeAccountOrderDetail(); break;
      case 'order-page':
        window.accOrderPage = Number(el.getAttribute('data-page')) || 1;
        renderAccountView();
        break;
      case 'reorder': window.reorderFromAccount(id); break;
      case 'cancel-order': window.cancelCustomerOrder(id); break;
      case 'acc-tab': window.switchAccountTab(el.getAttribute('data-tab')); break;
      case 'sub-skip': window.updateCustomerSub(id, { action: 'skip' }); break;
      case 'sub-pause': window.updateCustomerSub(id, { status: 'Paused' }); break;
      case 'sub-resume': window.updateCustomerSub(id, { status: 'Active' }); break;
      case 'sub-cancel': window.cancelCustomerSubscription(id, el.getAttribute('data-title') || ''); break;
      case 'addr-edit': window.openAddressForm(id); break;
      case 'addr-default': window.setDefaultAddress(id); break;
      case 'addr-delete': window.deleteSavedAddress(id); break;
      case 'fill-checkout-addr': window.fillCheckoutAddress(id); break;
    }
  });

  document.addEventListener('change', function(e) {
    var el = e.target.closest('[data-change-action]');
    if (!el) return;
    var id = el.getAttribute('data-id');
    switch (el.getAttribute('data-change-action')) {
      case 'cart-freq': window.updateCartItemFreq(id, el.value); break;
      case 'sub-freq': window.updateCustomerSub(id, { frequency: el.value }); break;
    }
  });

  function calcCartDiscount() {
    var subtotal = couponSubtotal();
    if (subtotal <= 0) return 0;
    if (state.discountType === 'fixed') {
      return Math.min(subtotal, Math.max(0, Number(state.discountFixed) || 0));
    }
    var d = Math.round(subtotal * (Number(state.discountRate) || 0));
    if (state.maxDiscount && Number(state.maxDiscount) > 0) {
      d = Math.min(d, Number(state.maxDiscount));
    }
    return Math.min(subtotal, Math.max(0, d));
  }

  window.applyCoupon = function() {
    var code = $('couponInput').value.trim().toUpperCase();
    var msg = $('couponMsg');
    return validateAndApplyCoupon(code).then(function(result) {
      if (!msg) return result;
      if (result.ok && result.cleared) {
        msg.textContent = '';
        msg.className = 'text-[11px] font-bold hidden';
      } else if (result.ok) {
        msg.textContent = result.message || ('✓ ' + state.discountCode + ' applied (' + describeCouponDiscount() + ')');
        msg.className = 'text-[11px] font-bold text-brand block mt-1';
      } else {
        msg.textContent = result.message || '✕ Invalid coupon code.';
        msg.className = 'text-[11px] font-bold text-brandred block mt-1';
      }
      return result;
    });
  };

  // Server-validated coupon application; resolves to { ok, cleared, message }.
  function validateAndApplyCoupon(code) {
    code = String(code || '').trim().toUpperCase();
    if (code && state.cart.length > 0 && couponSubtotal() <= 0) {
      return Promise.resolve({ ok: false, cleared: false, message: '✕ Coupon not applied. Your cart has only subscription items.' });
    }
    return postJson(ORELLI_CONFIG.endpoints.coupon, { code: code, subtotal: couponSubtotal() })
      .then(function(res) {
        if (isCouponResponseValid(res)) {
          if (res.data.cleared || !res.data.code) {
            clearCouponState();
            saveCart();
            return { ok: true, cleared: true, message: '' };
          }
          applyCouponState(res.data);
          saveCart();
          return { ok: true, cleared: false, message: res.data.message || '' };
        }
        return { ok: false, cleared: false, message: couponErrorMessage(res && res.data && res.data.message) };
      })
      .catch(function() {
        return { ok: false, cleared: false, message: 'Could not validate the coupon. Please check your connection and retry.' };
      });
  }
  window.validateAndApplyCoupon = validateAndApplyCoupon;

  window.orderViaWhatsApp = function() {
    if (state.cart.length === 0) {
      showToast('Your cart is empty!');
      return;
    }
    var lines = ['*Hello Orelli Coffee!* I would like to place an order:%0A'];
    var subtotal = 0;
    state.cart.forEach(function(it) {
      lines.push('• ' + it.qty + 'x ' + it.title + ' (' + it.variant + ') - ' + inr(it.price * it.qty));
      subtotal += it.price * it.qty;
    });
    var discount = calcCartDiscount();
    var shipping = (subtotal - discount >= ORELLI_CONFIG.freeShipMin) ? 0 : ORELLI_CONFIG.stdShipFee;
    var total = subtotal - discount + shipping;

    lines.push('%0A*Subtotal:* ' + inr(subtotal));
    if (discount > 0) lines.push('*Discount:* -' + inr(discount));
    lines.push('*Express Shipping (1-2 Days):* ' + (shipping === 0 ? 'FREE' : inr(shipping)));
    lines.push('*Estimated Total:* ' + inr(total));
    lines.push('%0APlease share payment details for express delivery.');

    var url = 'https://wa.me/' + ORELLI_CONFIG.whatsappNumber + '?text=' + lines.join('%0A');
    window.open(url, '_blank');
  };

  window.openCheckout = function() {
    if (state.cart.length === 0) {
      showToast('Your cart is empty! Please add some coffee first.');
      return;
    }
    window.closeCart();
    var subtotal = cartSubtotal();
    var discount = calcCartDiscount();
    var shipping = (subtotal - discount >= ORELLI_CONFIG.freeShipMin || subtotal === 0) ? 0 : ORELLI_CONFIG.stdShipFee;
    var total = Math.max(0, subtotal - discount + shipping);
    window._checkoutBaseTotal = total;
    window.refreshCheckoutTotal = function() {
      var base = Number(window._checkoutBaseTotal || 0);
      var beans = (state.user && Number(state.user.beans_balance || 0)) || 0;
      var useBeans = !!(state.user && $('useBeansChk') && $('useBeansChk').checked);
      var finalAmt = useBeans ? Math.max(0, base - Math.min(base, beans)) : base;
      $('checkoutTotalAmount').textContent = inr(finalAmt);
    };
    if ($('checkoutBeansRow')) {
      // Beans can only be redeemed by logged-in customers (server ignores use_beans for guests).
      var userBeans = (state.user && Number(state.user.beans_balance || 0)) || 0;
      if ($('useBeansChk')) {
        $('useBeansChk').checked = false;
        $('useBeansChk').disabled = !state.user;
      }
      if (state.user && userBeans > 0) {
        $('checkoutBeansRow').classList.remove('hidden');
        if ($('checkoutBeansAvail')) $('checkoutBeansAvail').textContent = userBeans + ' Beans';
        if ($('checkoutBeansVal')) $('checkoutBeansVal').textContent = Math.min(total, userBeans);
        if ($('useBeansChk')) $('useBeansChk').checked = false;
      } else {
        $('checkoutBeansRow').classList.add('hidden');
      }
    }
    $('checkoutTotalAmount').textContent = inr(total);

    if (state.user) {
      if ($('custName') && state.user.name && state.user.name !== 'Coffee Enthusiast' && !$('custName').value) $('custName').value = state.user.name;
      if ($('custPhone') && state.user.phone) $('custPhone').value = (state.user.phone || '').replace('+91 ', '');
      if ($('custEmail') && state.user.email && !$('custEmail').value) $('custEmail').value = state.user.email;
      if ($('custAddress') && state.user.shipping_address && !$('custAddress').value) $('custAddress').value = state.user.shipping_address;
      if ($('custCity') && state.user.city && !$('custCity').value) $('custCity').value = state.user.city;
      if ($('custPin') && state.user.pincode && !$('custPin').value) $('custPin').value = state.user.pincode;
      if ($('custState') && state.user.state && !$('custState').value) $('custState').value = state.user.state;

      var savedWrap = $('checkoutSavedWrap');
      var savedPills = $('checkoutSavedPills');
      var addrs = Array.isArray(state.user.addresses) ? state.user.addresses : [];
      if (savedWrap && savedPills) {
        if (addrs.length > 0) {
          savedWrap.classList.remove('hidden');
          savedPills.innerHTML = addrs.map(function(a) {
            return '<button type="button" data-action="fill-checkout-addr" data-id="' + escHtml(a.id) + '" class="px-3 py-1.5 rounded-full border border-line bg-bg hover:border-brand text-[11px] font-bold text-ink transition">' +
              '📍 ' + escHtml(a.label || 'Address') + ' (' + escHtml(a.city) + ')' +
            '</button>';
          }).join('');
        } else {
          savedWrap.classList.add('hidden');
        }
      }
    }
    window.openModal('checkoutModal');
  };

  window.fillCheckoutAddress = function(addrId) {
    if (!state.user || !Array.isArray(state.user.addresses)) return;
    var a = state.user.addresses.find(function(x) { return x.id === addrId; });
    if (!a) return;
    if ($('custName') && a.name) $('custName').value = a.name;
    if ($('custPhone') && a.phone) $('custPhone').value = String(a.phone).replace('+91 ', '');
    if ($('custAddress') && a.address_line) $('custAddress').value = a.address_line + (a.landmark ? ', Near ' + a.landmark : '');
    if ($('custCity') && a.city) $('custCity').value = a.city;
    if ($('custPin') && a.pincode) $('custPin').value = a.pincode;
    if ($('custState')) $('custState').value = a.state || '';
    showToast('✓ Filled ' + (a.label || 'Saved') + ' address');
  };

  function finalizeOrderSuccess(orderId, total, name, city, phone, email, address, pin, statusText, payStatus, rzpPayId, fullOrder) {
    pendingRazorpay = null;
    // Guests are NOT logged in locally: only a real server session (OTP login) creates an account state.
    if (state.user) {
      state.user.name = name;
      state.user.email = email;
      state.user.shipping_address = address;
      state.user.city = city;
      state.user.pincode = pin;
      state.user.state = $('custState').value;
      var itemsDesc = state.cart.map(function(i) { return i.qty + ' × ' + i.title; }).join(', ');
      state.user.orders = state.user.orders || [];
      var orderRecord = fullOrder || {
        id: orderId,
        date: 'Today',
        items: itemsDesc,
        items_json: state.cart.slice(),
        shipping_address: address,
        city: city,
        pincode: pin,
        customer_name: name,
        customer_phone: phone,
        total: total,
        status: statusText || 'Processing (Express 1-2 Days)',
        payment_status: payStatus || '',
        razorpay_payment_id: rzpPayId || null,
        can_cancel: true
      };
      state.user.orders = state.user.orders.filter(function(o) { return o.id !== orderRecord.id; });
      state.user.orders.unshift(orderRecord);
      saveAuth();
      // Refresh beans balance / subscriptions from the server rather than guessing locally.
      fetchCustomerAccountState();
    }

    window.closeModal('checkoutModal');
    $('confOrderId').textContent = orderId;
    $('confName').textContent = name;
    $('confCity').textContent = city;
    $('confAmount').textContent = total + (rzpPayId ? (' (' + payStatus + ')') : '');

    state.cart = [];
    saveCart();
    window.openModal('orderSuccessModal');
  }

  window.updatePayMethodUI = function() {
    document.querySelectorAll('.payOptCard').forEach(function(lbl) {
      var radio = lbl.querySelector('input[type="radio"]');
      var active = radio && radio.checked;
      lbl.className = 'payOptCard rounded-xl p-3 flex flex-col items-center justify-center gap-1 cursor-pointer transition ' +
        (active ? 'border-2 border-brand bg-bg' : 'border border-line bg-surface');
    });
  };

  function setCheckoutSubmitting(busy) {
    var btn = $('checkoutSubmitBtn');
    if (!btn) return;
    btn.disabled = !!busy;
    if (busy) {
      btn.textContent = 'Opening Razorpay...';
    } else {
      btn.textContent = ORELLI_CONFIG.razorpayEnabled ? '🔒 Pay Securely with Razorpay' : 'Place Prepaid Order & Pay';
    }
  }

  // Razorpay order created for the current cart whose popup was dismissed (re-used on retry).
  var pendingRazorpay = null;

  function checkoutSignature(payload) {
    return JSON.stringify({
      items: (payload.items || []).map(function(i) { return [i.title, i.variant, i.qty, i.price, i.isSub, i.subFreq]; }),
      coupon: payload.coupon_code || null,
      beans: !!payload.use_beans,
      pay: payload.payment_method,
      who: [payload.customer_name, payload.customer_phone, payload.customer_email, payload.shipping_address, payload.city, payload.state, payload.pincode]
    });
  }

  function openRazorpayModalWithSdk(resData, ctx) {
    var rzp = resData.razorpay;
    var rzpInstance = new window.Razorpay({
      key: rzp.key,
      amount: rzp.amount,
      currency: rzp.currency || 'INR',
      name: rzp.name || 'Orelli Coffee',
      description: rzp.description || ('Order #' + resData.order_number),
      order_id: rzp.order_id,
      prefill: rzp.prefill || {},
      notes: { order_number: resData.order_number },
      theme: { color: rzp.theme_color || '#154734' },
      handler: function(paymentResponse) {
        postJson(ORELLI_CONFIG.endpoints.razorpayVerify, {
          order_number: resData.order_number,
          razorpay_order_id: paymentResponse.razorpay_order_id,
          razorpay_payment_id: paymentResponse.razorpay_payment_id,
          razorpay_signature: paymentResponse.razorpay_signature
        }).then(function(verifyRes) {
          setCheckoutSubmitting(false);
          if (verifyRes.ok && verifyRes.data && verifyRes.data.ok) {
            finalizeOrderSuccess(
              verifyRes.data.order_number,
              verifyRes.data.total_formatted || ctx.totalFormatted,
              ctx.name, ctx.city, ctx.phone, ctx.email, ctx.address, ctx.pin,
              verifyRes.data.status,
              verifyRes.data.payment_status,
              verifyRes.data.razorpay_payment_id,
              verifyRes.data.order || null
            );
          } else {
            showToast((verifyRes.data && verifyRes.data.message) || 'Payment signature verification failed.');
          }
        }).catch(function() {
          setCheckoutSubmitting(false);
          showToast('Could not verify payment. Contact support with Order #' + resData.order_number);
        });
      },
      modal: {
        ondismiss: function() {
          setCheckoutSubmitting(false);
          showToast('Payment paused for #' + resData.order_number + '. Tap Pay to retry.');
        }
      }
    });
    rzpInstance.on('payment.failed', function(failResp) {
      setCheckoutSubmitting(false);
      var errMsg = (failResp && failResp.error && failResp.error.description) || 'Payment failed. Please retry via UPI, Card, or NetBanking.';
      showToast(errMsg);
    });
    rzpInstance.open();
  }

  function launchRazorpayPopup(resData, ctx) {
    if (typeof window.Razorpay !== 'undefined') {
      openRazorpayModalWithSdk(resData, ctx);
      return;
    }
    var script = document.createElement('script');
    script.src = 'https://checkout.razorpay.com/v1/checkout.js';
    script.onload = function() {
      if (typeof window.Razorpay !== 'undefined') {
        openRazorpayModalWithSdk(resData, ctx);
      } else {
        setCheckoutSubmitting(false);
        showToast('Razorpay SDK unavailable. Please refresh and try again.');
      }
    };
    script.onerror = function() {
      setCheckoutSubmitting(false);
      showToast('Razorpay checkout failed to load. Check internet connection.');
    };
    document.head.appendChild(script);
  }

  window.submitOrder = function(e) {
    e.preventDefault();
    setCheckoutSubmitting(true);
    var name = $('custName').value;
    var phone = $('custPhone').value;
    var email = $('custEmail').value;
    var address = $('custAddress').value;
    var city = $('custCity').value;
    var pin = $('custPin').value;
    var payRadio = document.querySelector('input[name="payMethod"]:checked');
    var payMethod = payRadio ? payRadio.value : 'UPI';

    var orderPayload = {
      customer_name: name,
      customer_phone: phone,
      customer_email: email,
      shipping_address: address,
      city: city,
      state: $('custState').value,
      pincode: pin,
      payment_method: payMethod,
      coupon_code: state.discountCode,
      use_beans: !!(state.user && $('useBeansChk') && $('useBeansChk').checked),
      items: state.cart.map(function(i) {
        return {
          title: i.title,
          variant: i.variant || '',
          price: Math.round(i.price),
          qty: i.qty,
          color: i.color || '#154734',
          isSub: !!i.isSub,
          subFreq: i.subFreq || null
        };
      })
    };
    var signature = checkoutSignature(orderPayload);

    // Popup was dismissed earlier and nothing changed: reopen Razorpay for the same order instead of creating a duplicate.
    if (pendingRazorpay && pendingRazorpay.signature === signature && pendingRazorpay.resData && pendingRazorpay.resData.razorpay && pendingRazorpay.resData.razorpay.order_id) {
      launchRazorpayPopup(pendingRazorpay.resData, pendingRazorpay.ctx);
      return;
    }
    pendingRazorpay = null;

    postJson(ORELLI_CONFIG.endpoints.orders, orderPayload).then(function(res) {
      if (!res.ok || !res.data || !res.data.ok) {
        setCheckoutSubmitting(false);
        var errMsg = (res.data && res.data.message) || 'Could not process order. Check fields or payment gateway settings.';
        if (res.status === 422 && /coupon/i.test(errMsg)) {
          // Coupon became invalid/exhausted: drop it so the shown total matches what the server will charge.
          clearCouponState();
          renderCart();
        }
        showToast(errMsg);
        if ($('checkoutErrorMsg')) {
          $('checkoutErrorMsg').textContent = errMsg;
          $('checkoutErrorMsg').classList.remove('hidden');
        }
        return;
      }
      if ($('checkoutErrorMsg')) $('checkoutErrorMsg').classList.add('hidden');

      if (res.data.requires_razorpay && res.data.razorpay) {
        var rzpCtx = {
          name: name, phone: phone, email: email, address: address, city: city, pin: pin,
          totalFormatted: res.data.total_formatted
        };
        pendingRazorpay = { signature: signature, resData: res.data, ctx: rzpCtx };
        launchRazorpayPopup(res.data, rzpCtx);
        return;
      }

      setCheckoutSubmitting(false);
      finalizeOrderSuccess(
        res.data.order_number,
        res.data.total_formatted || $('checkoutTotalAmount').textContent,
        name, city, phone, email, address, pin,
        res.data.status || 'Processing (Express 1-2 Days)',
        res.data.payment_status || payMethod,
        null,
        res.data.order || null
      );
    }).catch(function() {
      setCheckoutSubmitting(false);
      showToast('Could not submit order. Please verify fields.');
    });
  };

  window.closeSuccessModal = function() {
    window.closeModal('orderSuccessModal');
  };

  window.handleBusinessQuote = function(e) {
    e.preventDefault();
    postJson(ORELLI_CONFIG.endpoints.corporate, {
      company: ($('bizCompany') && $('bizCompany').value) || '',
      email: ($('bizEmail') && $('bizEmail').value) || '',
      phone: ($('bizPhone') && $('bizPhone').value) || '',
      monthly_requirement: ($('bizReq') && $('bizReq').value) || ''
    }).then(function(res) {
      if (!res.ok || !res.data || !res.data.ok) {
        showToast((res.data && res.data.message) || 'Could not submit your request. Please check the details.');
        return;
      }
      $('bizSuccess').classList.remove('hidden');
      if ($('businessForm')) $('businessForm').reset();
      setTimeout(function() {
        window.closeModal('businessModal');
        $('bizSuccess').classList.add('hidden');
      }, 2500);
    }).catch(function() {
      showToast('Could not submit your request. Please check your connection and retry.');
    });
  };

  window.handleNewsletter = function(e) {
    e.preventDefault();
    var email = ($('newsEmail') && $('newsEmail').value) || '';
    var successEl = $('newsSuccess');
    postJson(ORELLI_CONFIG.endpoints.newsletter, { email: email })
      .then(function(res) {
        if (!res.ok || !res.data || !res.data.ok) {
          if (successEl) successEl.classList.add('hidden');
          showToast((res.data && res.data.message) || 'Please enter a valid email address.');
          return;
        }
        var code = res.data.code ? String(res.data.code) : '';
        if (!code) {
          if (successEl) {
            successEl.textContent = '🎉 You are subscribed!';
            successEl.classList.remove('hidden');
          }
          return;
        }
        var showCode = function(applied) {
          if (successEl) {
            successEl.textContent = applied
              ? ('🎉 Code ' + code + ' has been applied to your cart!')
              : ('🎉 Your code: ' + code + ' — enter it in the cart at checkout.');
            successEl.classList.remove('hidden');
          }
          showToast(applied ? ('Code ' + code + ' applied!') : ('Your code: ' + code));
        };
        if (state.cart.length > 0) {
          // Apply through the normal server-validated coupon path so the cart discount matches checkout.
          validateAndApplyCoupon(code).then(function(result) { showCode(result.ok && !result.cleared); });
        } else {
          if ($('couponInput')) $('couponInput').value = code;
          showCode(false);
        }
      })
      .catch(function() {
        showToast('Could not subscribe right now. Please retry.');
      });
  };

  // -------------------------------------------------------------
  // HOME VIEW CARDS & PRODUCTS RENDERING
  // -------------------------------------------------------------
  function getAvailableSubFreqs() {
    if (Array.isArray(ORELLI_CONFIG.subFreqs) && ORELLI_CONFIG.subFreqs.length > 0) {
      return ORELLI_CONFIG.subFreqs.map(function(f) {
        return (typeof f === 'object' && f !== null && f.label) ? String(f.label) : String(f);
      });
    }
    return [ORELLI_CONFIG.defaultFreq || 'Every 4 weeks (Most Popular)'];
  }

  function slugifyFreq(freq) {
    return String(freq || 'monthly').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'monthly';
  }

  var homeCardState = {
    v3: BLENDS.map(function() { return { pk: 0, sub: false, freq: ORELLI_CONFIG.defaultFreq }; })
  };

  function getBlendCartItemId(blendId, packPods, isSub, freq, grind) {
    return 'blend-' + blendId + '-' + packPods + (grind ? '-g-' + slugifyFreq(grind) : '') + (isSub ? '-sub-' + slugifyFreq(freq || ORELLI_CONFIG.defaultFreq) : '');
  }

  function getHomeCardItemId(b, pk, isSub, freq, grind) {
    return getBlendCartItemId(b.id, pk.n, isSub, freq, grind);
  }

  function getCartQtyForItemId(itemId) {
    return state.cart.reduce(function(sum, it) {
      return it.id === itemId ? sum + (it.qty || 0) : sum;
    }, 0);
  }

  function getCartQtyForBlend(bId) {
    var prefix = 'blend-' + bId + '-';
    return state.cart.reduce(function(sum, it) {
      return (typeof it.id === 'string' && it.id.indexOf(prefix) === 0) ? sum + (it.qty || 0) : sum;
    }, 0);
  }

  // 4 weeks is pre-selected whenever the product offers it (mirrors Subscription::defaultFrequencyLabel()).
  function defaultPlanLabel(plans) {
    var fourWeeks = plans.find(function(sp) { return /\b4\s*-?\s*weeks?\b/i.test(String(sp.label)); });
    var sameAsStore = plans.find(function(sp) { return sp.label === ORELLI_CONFIG.defaultFreq; });
    var pick = fourWeeks || sameAsStore || plans[0];
    return (pick && pick.label) || ORELLI_CONFIG.defaultFreq;
  }

  function getProductSubPlans(b) {
    if (b && Array.isArray(b.subPlans) && b.subPlans.length > 0) {
      var activePlans = b.subPlans.filter(function(sp) { return sp && sp.active !== false && sp.label; });
      if (activePlans.length > 0) return activePlans;
    }
    return getAvailableSubFreqs().map(function(lbl) {
      return { label: lbl, discount_percent: Number(ORELLI_CONFIG.subDiscountPct), active: true };
    });
  }

  // Mirrors Blend::resolveSubDiscountPercent(): a product plan matches when the chosen frequency contains its label;
  // otherwise the global single/group subscription discount applies.
  function getBlendSubPct(packPods, b, freq) {
    var fallbackPct = (b && Number(packPods) > blendPieces(b)) || (!b && Number(packPods) > 10)
      ? Number(ORELLI_CONFIG.subGroupPct)
      : Number(ORELLI_CONFIG.subDiscountPct);
    if (b && Array.isArray(b.subPlans) && b.subPlans.length > 0) {
      var plans = b.subPlans.filter(function(sp) { return sp && sp.active !== false && sp.label; });
      var needle = String(freq || '').trim().toLowerCase();
      if (needle) {
        var matched = plans.find(function(sp) {
          var lbl = String(sp.label || '').trim().toLowerCase();
          return lbl !== '' && needle.indexOf(lbl) !== -1;
        });
        if (matched) return Math.max(0, Math.min(90, Number(matched.discount_percent) || 0));
        return fallbackPct;
      }
      // No frequency chosen yet (badge display): show the default plan's discount.
      var defLabel = defaultPlanLabel(plans);
      var defPlan = plans.find(function(sp) { return sp.label === defLabel; });
      if (defPlan) return Math.max(0, Math.min(90, Number(defPlan.discount_percent) || 0));
    }
    return fallbackPct;
  }

  function renderHomeCardFooter(variantKey, bIdx) {
    var b = BLENDS[bIdx];
    if (!b) return;
    if (!homeCardState[variantKey]) {
      homeCardState[variantKey] = BLENDS.map(function() { return { pk: 0, sub: false, freq: ORELLI_CONFIG.defaultFreq }; });
    }
    var st = homeCardState[variantKey][bIdx] || { pk: 0, sub: false, freq: ORELLI_CONFIG.defaultFreq };
    var subCheckbox = $('homeSub-' + variantKey + '-' + bIdx);
    var isSub = subCheckbox ? subCheckbox.checked : !!st.sub;
    st.sub = isSub;

    var plans = getProductSubPlans(b);
    var freqWrap = $('homeFreqWrap-' + variantKey + '-' + bIdx);
    var freqSelect = $('homeFreq-' + variantKey + '-' + bIdx);
    if (freqSelect && freqSelect.value) {
      st.freq = freqSelect.value;
    } else if (!st.freq || !plans.some(function(sp) { return sp.label === st.freq; })) {
      st.freq = defaultPlanLabel(plans);
    }
    if (freqWrap) {
      freqWrap.classList.toggle('hidden', !isSub);
    }

    var pk = { n: blendPieces(b), m: 1 };
    var modeSubPct = getBlendSubPct(pk.n, b, st.freq);
    var modeSubRate = modeSubPct / 100;
    var subBadgeEl = $('homeSubBadge-' + variantKey + '-' + bIdx);
    if (subBadgeEl) {
      subBadgeEl.textContent = modeSubPct + '% OFF';
    }
    var basePrice = b.p;
    var compareMrp = Number(b.mrp) > b.p ? Number(b.mrp) : b.p;
    var finalPrice = isSub ? Math.round(basePrice * (1 - modeSubRate)) : basePrice;
    var itemId = getHomeCardItemId(b, pk, isSub, st.freq);
    var variantQty = getCartQtyForItemId(itemId);
    var blendTotalQty = getCartQtyForBlend(b.id);

    var cardEl = $('homeCard-' + variantKey + '-' + bIdx);
    if (cardEl) {
      if (blendTotalQty > 0) {
        cardEl.classList.add('border-brand', 'ring-2', 'ring-brand/20', 'bg-surface', 'shadow-md');
        cardEl.classList.remove('border-line', 'bg-surface/70');
      } else {
        cardEl.classList.remove('border-brand', 'ring-2', 'ring-brand/20', 'bg-surface', 'shadow-md');
        cardEl.classList.add('border-line', 'bg-surface/70');
      }
    }

    var badgeEl = $('homeInCartBadge-' + variantKey + '-' + bIdx);
    if (badgeEl) {
      if (blendTotalQty > 0) {
        badgeEl.textContent = '✓ ' + blendTotalQty + ' in cart';
        badgeEl.classList.remove('hidden');
      } else {
        badgeEl.classList.add('hidden');
      }
    }

    var ctaWrap = $('homeCtaWrap-' + variantKey + '-' + bIdx);
    if (ctaWrap && b.s) {
      var showStrike = compareMrp > finalPrice;
      var priceHtml = showStrike
        ? '<span class="line-through opacity-65 text-[10px] mr-1 font-medium">' + inr(compareMrp) + '</span>' + inr(finalPrice)
        : inr(finalPrice);
      // Inside the narrow "Add to Cart" pill the struck MRP sits above the price, so 4-digit
      // prices (bundles, big packs) still fit the card.
      var pillHtml = showStrike
        ? '<span class="block line-through opacity-65 text-[9px] font-medium leading-none">' + inr(compareMrp) + '</span><span class="block leading-tight">' + inr(finalPrice) + '</span>'
        : inr(finalPrice);

      if (variantQty > 0) {
        ctaWrap.innerHTML =
          '<div class="w-full rounded-xl border-2 border-brand bg-brand/10 p-1 flex items-center justify-between gap-1.5 shadow-sm">' +
            '<button type="button" data-action="cart-qty" data-id="' + escHtml(itemId) + '" data-delta="-1" class="w-8 h-8 rounded-lg bg-surface border border-line text-ink hover:border-brand hover:text-brand font-extrabold text-sm flex items-center justify-center transition shrink-0" aria-label="Decrease quantity">−</button>' +
            '<button type="button" onclick="window.openCart()" class="flex-1 min-w-0 text-center px-1 py-0.5 rounded-lg hover:bg-surface/60 transition" title="Open Cart">' +
              '<span class="block text-[11px] font-extrabold text-brand leading-tight truncate">✓ ' + variantQty + ' in cart</span>' +
              '<span id="homePrice-' + variantKey + '-' + bIdx + '" class="block text-[10px] font-bold text-ink/80 leading-tight whitespace-nowrap">' + priceHtml + '</span>' +
            '</button>' +
            '<button type="button" data-action="cart-qty" data-id="' + escHtml(itemId) + '" data-delta="1" class="w-8 h-8 rounded-lg bg-brand text-brandink hover:opacity-90 font-extrabold text-sm flex items-center justify-center transition shrink-0 shadow-xs" aria-label="Increase quantity">+</button>' +
          '</div>';
      } else {
        ctaWrap.innerHTML =
          '<button type="button" onclick="window.addHomeCardToCart(\'' + variantKey + '\', ' + bIdx + ')" class="w-full min-h-[44px] bg-brand text-brandink py-2 px-2.5 rounded-xl text-xs font-bold flex items-center justify-between gap-1.5 shadow hover:opacity-95 transition">' +
            '<span class="flex items-center gap-1 whitespace-nowrap"><span>🛒</span> Add to Cart</span>' +
            '<span id="homePrice-' + variantKey + '-' + bIdx + '" class="bg-accent text-ink font-extrabold px-1.5 py-0.5 rounded-md text-[11px] shadow-xs whitespace-nowrap shrink-0 text-right">' + pillHtml + '</span>' +
          '</button>';
      }
    }

    var perEl = $('homePer-' + variantKey + '-' + bIdx) || $('homePer-' + bIdx);
    if (perEl) {
      var perText = inr(Math.round(finalPrice / pk.n)) + ' / capsule' + (isSub ? ' • ' + st.freq : ' • 1-2 day express');
      if (variantQty > 0) {
        perEl.innerHTML = '<span class="text-brand font-bold">' + perText + '</span> • <button type="button" onclick="window.openCart()" class="underline font-bold text-brand hover:opacity-80">View Cart →</button>';
      } else {
        perEl.textContent = perText;
      }
    }
  }

  window.syncHomeCardsWithCart = function() {
    BLENDS.forEach(function(_, idx) {
      renderHomeCardFooter('v3', idx);
    });
  };

  window.updateHomeCardPrice = function(variantKey, bIdx) {
    if (bIdx === undefined && typeof variantKey === 'number') {
      bIdx = variantKey;
      variantKey = 'v3';
    }
    renderHomeCardFooter(variantKey || 'v3', bIdx);
  };

  window.updateHomeCardFreq = function(variantKey, bIdx) {
    var freqSelect = $('homeFreq-' + (variantKey || 'v3') + '-' + bIdx);
    if (homeCardState[variantKey || 'v3'] && homeCardState[variantKey || 'v3'][bIdx] && freqSelect) {
      homeCardState[variantKey || 'v3'][bIdx].freq = freqSelect.value;
    }
    renderHomeCardFooter(variantKey || 'v3', bIdx);
  };

  window.addHomeCardToCart = function(variantKey, bIdx) {
    if (bIdx === undefined && typeof variantKey === 'number') {
      bIdx = variantKey;
      variantKey = 'v3';
    }
    if (!homeCardState[variantKey]) {
      homeCardState[variantKey] = BLENDS.map(function() { return { pk: 0, sub: false, freq: ORELLI_CONFIG.defaultFreq }; });
    }
    var st = homeCardState[variantKey][bIdx] || { pk: 0, sub: false, freq: ORELLI_CONFIG.defaultFreq };
    var freqSelect = $('homeFreq-' + variantKey + '-' + bIdx);
    var freq = (freqSelect && freqSelect.value) || st.freq || ORELLI_CONFIG.defaultFreq;
    st.freq = freq;

    var b = BLENDS[bIdx];
    if (!b) return;
    var plans = getProductSubPlans(b);
    var pk = { n: blendPieces(b), m: 1 };
    if (!freq || !plans.some(function(sp) { return sp.label === freq; })) {
      freq = defaultPlanLabel(plans);
    }
    var modeSubPct = getBlendSubPct(pk.n, b, freq);
    var modeSubRate = modeSubPct / 100;
    var basePrice = b.p;
    var finalPrice = st.sub ? Math.round(basePrice * (1 - modeSubRate)) : basePrice;

    var item = {
      id: getHomeCardItemId(b, pk, st.sub, freq),
      blendId: b.id,
      title: b.n,
      variant: buildBlendVariant(b, st.sub, freq, modeSubPct),
      price: finalPrice,
      qty: 1,
      color: b.c,
      isSub: st.sub,
      subFreq: st.sub ? freq : null
    };

    addItemToCart(item);
    showToast('✓ ' + b.n + ' (' + pk.n + ' pods' + (st.sub ? ' • ' + freq : '') + ') added to cart');
  };

  // -------------------------------------------------------------
  // RENDER BOUTIQUE LUXE PRODUCT GRID
  // -------------------------------------------------------------
  function renderAllHomeProductVariants() {
    renderVariantGrid('v3', $('homeProductsGrid-v3'));
    renderBeansGrid();
  }

  // Coffee beans cards: the shopper picks weight, grind and subscription on the product page.
  function renderBeansGrid() {
    var grid = $('beansGrid');
    if (!grid) return;
    var html = BLENDS.map(function(b, idx) {
      if (!isBeans(b)) return '';
      var packs = blendPacks(b);
      var base = packs[0];
      var basePer = base.p / base.n;
      var bestSave = packs.reduce(function(best, pk) {
        return Math.max(best, Math.round((1 - (pk.p / pk.n) / basePer) * 100));
      }, 0);
      var sizes = packs.map(function(pk) { return packLabel(b, pk.n); }).join(' • ');
      return `
        <article class="rounded-3xl border border-line bg-surface/70 hover:bg-surface p-3.5 flex flex-col justify-between shadow-sm hover:shadow-xl hover:border-brand transition-all duration-300 group cursor-pointer" onclick="window.selectBlendAndGo(${idx})">
          <div>
            <div class="aspect-square rounded-2xl bg-bg relative overflow-hidden">
              <div class="${b.bgClass} w-full h-full rounded-2xl transition-transform duration-500 group-hover:scale-108" ${b.imageUrl ? 'style="background-image:url(\'' + b.imageUrl + '\')"' : ''} role="img" aria-label="${escHtml(b.n)}"></div>
              ${b.tag ? `<span class="absolute top-2.5 left-2.5 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full bg-brand text-brandink shadow">${escHtml(b.tag)}</span>` : ''}
              ${bestSave > 0 ? `<span class="absolute bottom-2.5 left-2.5 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full bg-accent text-ink shadow">Save up to ${bestSave}%</span>` : ''}
            </div>
            <h3 class="mt-2.5 font-display font-bold text-base sm:text-lg text-ink group-hover:text-brand transition leading-tight">${escHtml(b.n)}</h3>
            <p class="text-[11px] text-mute mt-0.5 line-clamp-1 italic">${escHtml(b.t || '')}</p>
            <p class="mt-1.5 text-[11px] font-semibold text-ink">${escHtml(b.r || '')}</p>
            <p class="mt-1 text-[11px] text-mute">${sizes}</p>
          </div>
          <div class="mt-3 pt-2.5 border-t border-line">
            <p class="text-sm font-bold text-ink">From ${inr(base.p)} <span class="text-[11px] font-medium text-mute">/ ${packLabel(b, base.n)}</span></p>
            <span class="mt-2 block w-full text-center ${b.s ? 'bg-brand text-brandink' : 'bg-mute text-white'} py-2.5 rounded-xl text-xs font-bold">${b.s ? 'Choose Options' : 'Sold Out'}</span>
          </div>
        </article>
      `;
    }).join('');
    grid.innerHTML = html;
    grid.classList.toggle('hidden', html.trim() === '');
    if ($('beansEmpty')) $('beansEmpty').classList.toggle('hidden', html.trim() !== '');
  }

  function renderVariantGrid(variantKey, grid) {
    if (!grid) return;

    grid.innerHTML = BLENDS.map(function(b, idx) {
      if (isBeans(b)) return '';
      // 13-point intensity mini bar
      var miniBar = Array.from({ length: 13 }, function(_, j) {
        return `<span class="h-1.5 flex-1 rounded-full ${j < b.i ? 'bg-brand' : 'bg-line'}"></span>`;
      }).join('');

      var shortRoast = b.r.replace(' Roast', '').replace('Medium-Light', 'Med-Light').replace('Light-Medium', 'Light-Med');

      return `
        <article id="homeCard-v3-${idx}" class="w-[80vw] max-w-[285px] sm:w-auto shrink-0 snap-start rounded-3xl border border-line bg-surface/70 hover:bg-surface p-3.5 flex flex-col justify-between shadow-sm hover:shadow-xl hover:border-brand transition-all duration-300 group">
          <div>
            <div class="aspect-square rounded-2xl bg-bg relative overflow-hidden cursor-pointer shrink-0" onclick="window.selectBlendAndGo(${idx})">
              <div class="${b.bgClass} w-full h-full rounded-2xl transition-transform duration-500 group-hover:scale-108" ${b.imageUrl ? 'style="background-image:url(\'' + b.imageUrl + '\')"' : ''} role="img" aria-label="${b.n}"></div>
              <div class="absolute top-2.5 left-2.5 flex items-center gap-1.5">
                <span class="text-[10px] font-extrabold px-2.5 py-0.5 rounded-full bg-brand text-brandink shadow">
                  ${b.tag}
                </span>
                <span class="w-4 h-4 bg-surface border border-green-600 rounded flex items-center justify-center p-0.5 shadow-xs" title="100% Vegetarian">
                  <span class="w-2 h-2 rounded-full bg-green-600"></span>
                </span>
              </div>
              <span id="homeInCartBadge-v3-${idx}" class="hidden absolute top-2.5 right-2.5 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full bg-emerald-600 text-white shadow-md"></span>
            </div>

            <div class="mt-2.5">
              <div class="flex items-baseline justify-between gap-1">
                <h3 class="font-display font-bold text-base sm:text-lg text-ink cursor-pointer hover:text-brand transition leading-tight" onclick="window.selectBlendAndGo(${idx})">${b.n}</h3>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-brand/10 text-brand shrink-0">${shortRoast}</span>
              </div>
              <p class="text-[11px] text-mute mt-0.5 line-clamp-1 italic">${b.t}</p>

              <!-- Intensity Scale Minimal Strip -->
              <div class="mt-2 flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-mute">Intensity:</span>
                <div class="flex items-center gap-1">
                  <div class="flex gap-0.5 w-20">${miniBar}</div>
                  <span class="text-[10px] font-extrabold text-brand bg-bg px-1.5 py-0.2 rounded border border-line">${b.i}/13</span>
                </div>
              </div>

              <!-- Extraction Icons Row (Visual Bar) -->
              <div class="mt-2.5 pt-2 border-t border-line">
                <span class="text-[10px] font-bold text-mute uppercase tracking-wider block mb-1.5">Serving Suggestions:</span>
                <div class="grid grid-cols-7 gap-1">
                  ${SERVING_TYPES.map(function(s) {
                    var isRec = b.serveIcons.includes(s.key);
                    return `
                      <div class="aspect-square rounded-lg border p-0.5 flex items-center justify-center transition ${isRec ? 'border-brand bg-brand/10 shadow-2xs' : 'border-line/60 bg-bg/50 opacity-35'}" title="${s.name}">
                        ${s.iconSvg.replace('w-8 h-8 mx-auto', 'w-full h-full')}
                      </div>
                    `;
                  }).join('')}
                </div>
              </div>
            </div>

            <!-- Product Pack & Pieces Info -->
            <div class="mt-2.5">
              <div class="bg-bg border border-line rounded-xl px-2.5 py-1.5 text-[11px] font-semibold text-ink flex items-center justify-between">
                <span>${b.productType === 'bundle' ? '🎁 Bundle • ' : ''}${b.pieces || 10} capsules</span>
                ${Number(b.mrp) > b.p ? `<span class="text-[10px] font-bold text-brand">${Math.round(((Number(b.mrp) - b.p) / Number(b.mrp)) * 100)}% OFF</span>` : ''}
              </div>
            </div>

            ${ORELLI_CONFIG.subEnabled && b.allowSub !== false ? `
              <label class="mt-2 flex items-center justify-between text-[11px] cursor-pointer font-medium select-none bg-bg border border-line hover:border-brand px-2 py-1.5 rounded-lg transition" for="homeSub-v3-${idx}">
                <span class="flex items-center gap-1.5 text-ink font-semibold">
                  <input type="checkbox" id="homeSub-v3-${idx}" class="accent-brand rounded cursor-pointer" onchange="window.updateHomeCardPrice('v3', ${idx})">
                  <span>${ORELLI_CONFIG.subTitle}</span>
                </span>
                <span id="homeSubBadge-v3-${idx}" class="bg-accent text-ink text-[9px] font-extrabold px-1.5 py-0.2 rounded shadow-2xs">${getBlendSubPct(b.pieces || 10, b)}% OFF</span>
              </label>
              <div id="homeFreqWrap-v3-${idx}" class="hidden mt-1.5 flex items-center justify-between gap-1.5 bg-bg border border-brand/40 rounded-lg px-2 py-1">
                <span class="text-[10px] font-bold text-mute shrink-0">Deliver:</span>
                <select id="homeFreq-v3-${idx}" onchange="window.updateHomeCardFreq('v3', ${idx})" class="flex-1 min-w-0 bg-transparent text-[10px] font-bold text-ink focus:outline-none cursor-pointer truncate" aria-label="Subscription delivery frequency">
                  ${getProductSubPlans(b).map(function(sp, spIdx, allPlans) {
                    var safeFreq = String(sp.label).replace(/"/g, '&quot;');
                    var isSel = (sp.label === defaultPlanLabel(allPlans));
                    return '<option value="' + safeFreq + '"' + (isSel ? ' selected' : '') + '>' + safeFreq + ' (' + sp.discount_percent + '% OFF)</option>';
                  }).join('')}
                </select>
              </div>
            ` : ''}
          </div>

          <!-- Integrated Luxury Buy CTA Button / Cart Stepper -->
          <div class="mt-2.5 pt-2.5 border-t border-line shrink-0">
            <div id="homeCtaWrap-v3-${idx}">
              ${b.s ? `
                <button type="button" onclick="window.addHomeCardToCart('v3', ${idx})" class="w-full min-h-[44px] bg-brand text-brandink py-2 px-2.5 rounded-xl text-xs font-bold flex items-center justify-between gap-1.5 shadow hover:opacity-95 transition">
                  <span class="flex items-center gap-1 whitespace-nowrap"><span>🛒</span> Add to Cart</span>
                  <span id="homePrice-v3-${idx}" class="bg-accent text-ink font-extrabold px-1.5 py-0.5 rounded-md text-[11px] shadow-xs whitespace-nowrap shrink-0 text-right">
                    ${inr(b.p)}
                  </span>
                </button>
              ` : `
                <button type="button" onclick="window.notifySoldOut('${b.n}')" class="w-full bg-mute text-white py-2.5 rounded-xl text-xs font-bold">
                  Sold Out • Notify Me
                </button>
              `}
            </div>
            <span id="homePer-v3-${idx}" class="block text-center text-[10px] text-mute mt-1 font-medium">
              ${inr(Math.round(b.p / (b.pieces || 10)))} / capsule • 1-2 day express
            </span>
          </div>
        </article>
      `;
    }).join('');

    window.syncHomeCardsWithCart();
  }

  // Alias for backward compatibility
  function renderHomeProducts() {
    renderAllHomeProductVariants();
  }



  function productPath(idx) {
    return '/product/' + encodeURIComponent((BLENDS[idx] && BLENDS[idx].id) || '');
  }

  window.selectBlendAndGo = function(idx) {
    state.product.b = idx;
    state.product.k = 0;
    state.product.buy = 'once';
    state.product.q = 1;
    state.product.galleryIdx = 0;
    var target = productPath(idx);
    if (location.pathname + location.hash !== target) {
      history.pushState({}, '', target);
    }
    route();
  };

  window.notifySoldOut = function(blendName) {
    openUiDialog({
      title: 'Notify Me When Back in Stock',
      message: 'Enter your email to be notified when ' + blendName + ' is back in stock:',
      confirmText: 'Notify Me',
      showInput: true,
      inputPlaceholder: 'you@example.com',
      onConfirm: function(email) {
        postJson(ORELLI_CONFIG.endpoints.notify, { email: email, blend_name: blendName })
          .then(function(res) {
            if (res.ok && res.data && res.data.ok) {
              showToast('Thank you! We will email you once ' + blendName + ' is available.');
            } else {
              showToast((res.data && res.data.message) || 'Could not save your request. Please check the email.');
            }
          })
          .catch(function() { showToast('Could not save your request. Please retry.'); });
      }
    });
  };

  // -------------------------------------------------------------
  // PRODUCT DETAIL VIEW RENDERING
  // -------------------------------------------------------------
  function renderProductView() {
    var b = BLENDS[state.product.b];
    if (!b) return;

    document.documentElement.style.setProperty('--bx', b.c);

    $('pTitle').textContent = b.n;
    $('pCrumb').textContent = b.n;
    if ($('pCrumbShop')) {
      $('pCrumbShop').textContent = b.productType === 'beans' ? 'Coffee Beans' : 'Capsules';
      $('pCrumbShop').setAttribute('href', b.productType === 'beans' ? '#coffee-beans' : '#series');
    }
    $('pNotes').textContent = b.t;
    if ($('pDesc')) $('pDesc').textContent = b.desc;

    // Single capsule blends: intensity scale and serving suggestions up top, the description below the cart button.
    // Bundles and coffee beans keep the description up top.
    var profileFirst = !b.productType || b.productType === 'single';
    var pTop = $('pTopSlot'), pBottom = $('pBottomSlot'), pProfile = $('pProfile'), pDescEl = $('pDesc');
    if (pTop && pBottom && pProfile && pDescEl) {
      if (profileFirst) {
        pTop.appendChild(pProfile);
        pBottom.appendChild(pDescEl);
        pDescEl.className = 'mt-6 border-t border-line pt-5 text-mute leading-relaxed text-sm sm:text-base';
      } else {
        pTop.appendChild(pDescEl);
        pBottom.appendChild(pProfile);
        pDescEl.className = 'mt-3.5 text-mute leading-relaxed text-sm sm:text-base';
      }
      var intBlock = $('pIntBlock');
      if (intBlock) intBlock.className = profileFirst ? 'mt-5' : 'mt-6 border-t border-line pt-5';
    }
    $('pRoast').textContent = b.r;
    $('pInt').textContent = b.i + ' of 13';

    // 13 segment intensity scale bar
    $('pBar').innerHTML = Array.from({ length: 13 }, function(_, j) {
      return `<span class="h-2.5 flex-1 rounded-full ${j < b.i ? 'bg-brand' : 'bg-line'}"></span>`;
    }).join('');

    // Dynamic Serving Suggestions Rendering with active indicators
    $('pServingIcons').innerHTML = SERVING_TYPES.map(function(s) {
      var isRecommended = b.serveIcons.includes(s.key);
      return `
        <div class="p-2.5 sm:p-3 rounded-2xl border transition-all flex flex-col justify-between items-center text-center ${isRecommended ? 'border-brand bg-brand/10 shadow-sm' : 'border-line bg-surface opacity-60'}">
          <div>
            <div class="${isRecommended ? 'text-brand' : 'text-mute'} mb-1">${s.iconSvg}</div>
            <p class="font-bold text-xs sm:text-sm text-ink">${s.name}</p>
          </div>
          <div class="mt-2 pt-0.5">
            ${isRecommended ? '<span class="inline-block bg-brand text-brandink text-[9px] sm:text-[10px] font-bold px-2.5 py-0.5 rounded-full shadow-2xs whitespace-nowrap">Recommended</span>' : '<span class="inline-block text-[9px] sm:text-[10px] text-mute font-medium bg-line/40 px-2 py-0.5 rounded-full whitespace-nowrap">Compatible</span>'}
          </div>
        </div>
      `;
    }).join('');

    var badge = $('pStockBadge');
    if (b.s) {
      badge.textContent = 'In Stock';
      badge.className = 'absolute top-4 left-4 bg-brand text-brandink text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full';
    } else {
      badge.textContent = 'Sold Out';
      badge.className = 'absolute top-4 left-4 bg-brandred text-white text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full';
    }

    var isBundle = b.productType === 'bundle';
    var beans = isBeans(b);
    var pieces = blendPieces(b);
    if ($('pBlendLegend')) $('pBlendLegend').textContent = beans ? 'Select Coffee' : 'Select Blend';
    if ($('pPackLegend')) $('pPackLegend').textContent = beans ? 'Quantity' : 'Pack Size';

    // Grind size dropdown (coffee beans only); keeps the choice while the shopper stays on this product.
    var grindSizes = Array.isArray(ORELLI_CONFIG.grindSizes) ? ORELLI_CONFIG.grindSizes : [];
    var pGrindEl = $('pGrind');
    var selectedGrind = '';
    if ($('pGrindWrap')) $('pGrindWrap').classList.toggle('hidden', !(beans && grindSizes.length > 0));
    if (pGrindEl && beans && grindSizes.length > 0) {
      var prevGrind = pGrindEl.dataset.blend === String(b.id) ? pGrindEl.value : '';
      var grindSel = grindSizes.indexOf(prevGrind) !== -1 ? prevGrind : grindSizes[0];
      pGrindEl.dataset.blend = String(b.id);
      pGrindEl.innerHTML = grindSizes.map(function(g) {
        return '<option value="' + escHtml(g) + '"' + (g === grindSel ? ' selected' : '') + '>' + escHtml(g) + '</option>';
      }).join('');
      selectedGrind = pGrindEl.value;
    }
    var productPacks = blendPacks(b);
    if (!(state.product.k >= 0 && state.product.k < productPacks.length)) state.product.k = 0;
    var activePk = productPacks[state.product.k];

    // Populate per-product dynamic delivery frequencies in #pFreq
    var plans = getProductSubPlans(b);
    var pFreqEl = $('pFreq');
    if (pFreqEl) {
      var prevVal = pFreqEl.value;
      // Keep the shopper's choice while they stay on this product; every newly opened product starts at the default.
      var hasPrev = pFreqEl.dataset.blend === String(b.id) && plans.some(function(sp) { return sp.label === prevVal; });
      var selLabel = hasPrev ? prevVal : defaultPlanLabel(plans);
      pFreqEl.dataset.blend = String(b.id);
      pFreqEl.innerHTML = plans.map(function(sp) {
        var sel = sp.label === selLabel;
        return '<option value="' + String(sp.label).replace(/"/g, '&quot;') + '"' + (sel ? ' selected' : '') + '>' + sp.label + ' (Save ' + sp.discount_percent + '%)</option>';
      }).join('');
    }
    var selectedFreq = pFreqEl ? pFreqEl.value : defaultPlanLabel(plans);

    var full = activePk.p;
    var mrpUnit = Number(activePk.mrp) > activePk.p ? Number(activePk.mrp) : activePk.p;
    var modeSubPct = getBlendSubPct(activePk.n, b, selectedFreq);
    var modeSubRate = modeSubPct / 100;
    if ($('pSubTitle')) $('pSubTitle').textContent = ORELLI_CONFIG.subTitle + ' ' + modeSubPct + '%';
    if ($('pSubBadge')) $('pSubBadge').textContent = 'Save ' + modeSubPct + '%';
    var pricePerPack = state.product.buy === 'sub' ? full * (1 - modeSubRate) : full;
    var totalPrice = pricePerPack * state.product.q;
    var wasPrice = mrpUnit * state.product.q;

    $('pPrice').textContent = inr(totalPrice);
    if (Math.round(wasPrice) > Math.round(totalPrice)) {
      $('pWas').textContent = inr(wasPrice);
      $('pWas').classList.remove('hidden');
    } else {
      $('pWas').classList.add('hidden');
    }
    $('pPer').textContent = beans
      ? inr(pricePerPack / activePk.n * 100) + ' per 100g'
      : inr(pricePerPack / activePk.n) + ' per capsule';

    // Coffee beans list only other coffee beans; capsule products list only capsules.
    $('pBlends').innerHTML = BLENDS.map(function(x, j) {
      if (isBeans(x) !== beans) return '';
      return `
        <button type="button" class="opt min-w-0 text-xs ${j === state.product.b ? 'border-brand' : ''}" 
          data-b="${j}" aria-pressed="${j === state.product.b}">
          <div class="flex items-center justify-between gap-1.5">
            <div class="flex items-center gap-2 min-w-0">
              <span class="inline-block w-3 h-3 rounded-full shrink-0" style="background:${x.c}"></span>
              <span class="font-bold truncate">${x.n}</span>
            </div>
            <span class="text-[10px] font-extrabold text-mute shrink-0">${x.i}/13</span>
          </div>
          <span class="block text-[10px] text-mute mt-0.5 truncate">${x.r}</span>
        </button>
      `;
    }).join('');

    if (isBundle) {
      var bundleDesc = (Array.isArray(b.bundleItems) && b.bundleItems.length > 0)
        ? b.bundleItems.map(function(bi) { return bi.qty + '× ' + bi.name; }).join(', ')
        : (pieces + ' capsules combo');
      $('pPacks').innerHTML = `
        <div class="col-span-3 rounded-xl border border-brand bg-brand/5 p-3 text-xs">
          <div class="flex items-center justify-between font-bold text-ink">
            <span>🎁 Bundle Pack • ${pieces} capsules</span>
            <span>${inr(b.p)}</span>
          </div>
          <p class="mt-1 text-[11px] text-mute">Includes: ${bundleDesc}</p>
        </div>
      `;
    } else if (productPacks.length > 1) {
      var basePerCapsule = productPacks[0].p / productPacks[0].n;
      $('pPacks').innerHTML = productPacks.map(function(pk, kIdx) {
        var selected = kIdx === state.product.k;
        var mrpDisc = Number(pk.mrp) > pk.p ? Math.round(((Number(pk.mrp) - pk.p) / Number(pk.mrp)) * 100) : 0;
        var bulkSave = kIdx > 0 ? Math.round((1 - (pk.p / pk.n) / basePerCapsule) * 100) : 0;
        // Coffee beans: bigger packs show how much they save against the 250g price.
        var saveLabel = beans
          ? (bulkSave > 0 ? 'Save ' + bulkSave + '%' : (mrpDisc > 0 ? mrpDisc + '% OFF' : ''))
          : (mrpDisc > 0 ? mrpDisc + '% OFF' : (bulkSave > 0 ? 'Save ' + bulkSave + '%' : ''));
        return '<button type="button" class="opt text-left text-xs ' + (selected ? 'border-brand bg-brand/5' : '') + '" data-k="' + kIdx + '" aria-pressed="' + selected + '">' +
          '<span class="block font-bold text-ink">' + packLabel(b, pk.n) + '</span>' +
          '<span class="block mt-0.5 font-bold text-ink">' + inr(pk.p) +
            (Number(pk.mrp) > pk.p ? ' <span class="font-normal text-mute line-through">' + inr(pk.mrp) + '</span>' : '') + '</span>' +
          '<span class="block text-[10px] text-mute">' + (beans ? inr(pk.p / pk.n * 100) + ' / 100g' : inr(pk.p / pk.n) + ' / capsule') + '</span>' +
          (saveLabel ? '<span class="inline-block mt-1 rounded-full bg-accent px-2 py-0.5 text-[10px] font-bold text-ink">' + saveLabel + '</span>' : '') +
          '</button>';
      }).join('');
    } else {
      var singleDisc = Number(activePk.mrp) > activePk.p ? Math.round(((Number(activePk.mrp) - activePk.p) / Number(activePk.mrp)) * 100) : 0;
      $('pPacks').innerHTML = `
        <div class="col-span-3 rounded-xl border border-brand bg-brand/5 p-3 text-xs">
          <div class="flex items-center justify-between font-bold text-ink">
            <span>☕ ${packLabel(b, activePk.n)}</span>
            <span>${singleDisc > 0 ? '<span class="text-brand mr-2">' + singleDisc + '% OFF</span>' : ''}${inr(activePk.p)}</span>
          </div>
        </div>
      `;
    }

    if (b.allowSub === false && state.product.buy === 'sub') {
      state.product.buy = 'once';
    }
    document.querySelectorAll('[data-buy]').forEach(function(e) {
      if (e.dataset.buy === 'sub') {
        e.classList.toggle('hidden', b.allowSub === false);
      }
      e.setAttribute('aria-pressed', e.dataset.buy === state.product.buy);
    });
    if ($('pFreqWrap')) $('pFreqWrap').classList.toggle('hidden', state.product.buy !== 'sub');

    $('pQty').textContent = state.product.q;

    var cta = $('pCta');
    var pdpFreq = $('pFreq') ? $('pFreq').value : ORELLI_CONFIG.defaultFreq;
    var pdpItemId = getHomeCardItemId(b, activePk, state.product.buy === 'sub', pdpFreq, selectedGrind);
    var inCartQty = getCartQtyForItemId(pdpItemId);
    if (b.s) {
      cta.textContent = inCartQty > 0
        ? '✓ In Cart (' + inCartQty + ') • Add ' + state.product.q + ' More (' + inr(totalPrice) + ')'
        : 'Add to Cart (' + inr(totalPrice) + ')';
      cta.className = 'flex-1 bg-brand text-brandink font-bold rounded-full py-3.5 text-sm shadow hover:opacity-95 transition';
      if ($('pMsg')) {
        if (inCartQty > 0) {
          $('pMsg').innerHTML = '✓ <strong>' + inCartQty + '</strong> in your cart • <button type="button" onclick="window.openCart()" class="underline font-bold">View Cart →</button>';
        } else {
          $('pMsg').textContent = '';
        }
      }
    } else {
      cta.textContent = 'Notify Me When in Stock';
      cta.className = 'flex-1 bg-accent text-ink font-bold rounded-full py-3.5 text-sm shadow hover:opacity-95 transition';
    }

    var galleryList = [];
    if (b.imageUrl) galleryList.push(b.imageUrl);
    if (Array.isArray(b.galleryImages)) {
      b.galleryImages.forEach(function(u) {
        if (u && galleryList.indexOf(u) === -1) galleryList.push(u);
      });
    }

    var pMainImg = $('pMainImg');
    var pMainSvg = $('pMain');
    var pThumbs = $('pThumbs');

    if (galleryList.length > 0 && pMainImg && pThumbs) {
      var activeIdx = Math.min(state.product.galleryIdx || 0, galleryList.length - 1);
      pMainImg.src = galleryList[activeIdx];
      pMainImg.alt = b.n;
      pMainImg.classList.remove('hidden');
      pMainSvg.classList.add('hidden');
      pThumbs.className = 'mt-4 grid ' + (galleryList.length >= 4 ? 'grid-cols-4' : 'grid-cols-3') + ' gap-3';
      pThumbs.innerHTML = galleryList.map(function(imgUrl, gIdx) {
        return '<button type="button" class="pthumb rounded-2xl overflow-hidden border-2 ' + (gIdx === activeIdx ? 'border-brand' : 'border-line') + ' p-1 bg-surface transition" data-gallery-idx="' + gIdx + '" aria-label="View photo ' + (gIdx + 1) + '">' +
          '<img src="' + imgUrl + '" alt="' + b.n + ' ' + (gIdx + 1) + '" class="w-full aspect-square object-cover rounded-xl" />' +
          '</button>';
      }).join('');
    } else if (pThumbs) {
      if (pMainImg) pMainImg.classList.add('hidden');
      pMainSvg.classList.remove('hidden');
      pMainSvg.innerHTML = '<use href="#' + state.product.v + '"/>';
      pThumbs.className = 'mt-4 grid grid-cols-3 gap-3';
      pThumbs.innerHTML = '' +
        '<button type="button" class="pthumb rounded-2xl overflow-hidden border-2 p-1 bg-surface transition" data-v="v1" aria-label="Box view"><svg viewBox="0 0 400 400" class="w-full aspect-square"><use href="#v1"/></svg></button>' +
        '<button type="button" class="pthumb rounded-2xl overflow-hidden border-2 p-1 bg-surface transition" data-v="v2" aria-label="Pod view"><svg viewBox="0 0 400 400" class="w-full aspect-square"><use href="#v2"/></svg></button>' +
        '<button type="button" class="pthumb rounded-2xl overflow-hidden border-2 p-1 bg-surface transition" data-v="v3" aria-label="Brewed espresso view"><svg viewBox="0 0 400 400" class="w-full aspect-square"><use href="#v3"/></svg></button>';
      pThumbs.querySelectorAll('.pthumb').forEach(function(t) {
        t.style.borderColor = t.dataset.v === state.product.v ? 'var(--brand)' : 'var(--line)';
      });
    }
  }

  $('productView').addEventListener('click', function(e) {
    var t = e.target.closest('button');
    if (!t) return;

    if (t.dataset.b !== undefined) {
      state.product.b = +t.dataset.b;
      state.product.k = 0;
      state.product.galleryIdx = 0;
      $('pMsg').textContent = '';
      if (BLENDS[state.product.b] && !$('productView').hidden) {
        history.replaceState(null, '', productPath(state.product.b) + location.search);
        lastRoutedLocation = location.pathname + location.search + location.hash;
      }
      renderProductView();
    } else if (t.dataset.k !== undefined) {
      state.product.k = +t.dataset.k;
      renderProductView();
    } else if (t.dataset.buy) {
      state.product.buy = t.dataset.buy;
      renderProductView();
    } else if (t.dataset.galleryIdx !== undefined) {
      state.product.galleryIdx = +t.dataset.galleryIdx;
      renderProductView();
    } else if (t.dataset.v) {
      state.product.v = t.dataset.v;
      renderProductView();
    } else if (t.id === 'pMinus') {
      state.product.q = Math.max(1, state.product.q - 1);
      renderProductView();
    } else if (t.id === 'pPlus') {
      state.product.q = Math.min(10, state.product.q + 1);
      renderProductView();
    } else if (t.id === 'pCta') {
      var b = BLENDS[state.product.b];
      if (!b) return;
      if (!b.s) {
        window.notifySoldOut(b.n);
        return;
      }
      var pk = blendPacks(b)[state.product.k] || blendPacks(b)[0];
      var isSub = state.product.buy === 'sub';
      var pdpFreq = $('pFreq') ? $('pFreq').value : ORELLI_CONFIG.defaultFreq;
      var modeSubPct = getBlendSubPct(pk.n, b, pdpFreq);
      var modeSubRate = modeSubPct / 100;
      var basePackPrice = pk.p;
      var unitPrice = Math.round(isSub ? (basePackPrice * (1 - modeSubRate)) : basePackPrice);
      var grind = isBeans(b) && $('pGrind') && !$('pGrindWrap').classList.contains('hidden') ? $('pGrind').value : '';

      var item = {
        id: getHomeCardItemId(b, pk, isSub, pdpFreq, grind),
        blendId: b.id,
        title: b.n,
        variant: buildBlendVariant(b, isSub, pdpFreq, modeSubPct, pk, grind),
        pack: pk.n,
        grind: grind || undefined,
        price: unitPrice,
        qty: state.product.q,
        color: b.c,
        isSub: isSub,
        subFreq: isSub ? pdpFreq : null
      };

      addItemToCart(item);
      $('pMsg').textContent = '✓ Added ' + state.product.q + ' pack(s) to your cart!';
      showToast('Added ' + b.n + ' to cart');
    }
  });
  window.syncProductView = renderProductView;

  // -------------------------------------------------------------
  // BUILDER VIEW
  // -------------------------------------------------------------
  var builderInitialized = false;

  function initBuilderDOM() {
    if (builderInitialized) return;
    builderInitialized = true;

    $('bSizes').innerHTML = BUILDER_SIZES.map(function(s, j) {
      return `
        <button type="button" class="opt text-xs" data-size="${j}" aria-pressed="false">
          <span class="font-bold text-sm block">${s.n} pods</span>
          <span class="text-xs text-brand font-bold block mt-0.5">${s.label}</span>
        </button>
      `;
    }).join('');

    if (!BLENDS.some(isBuilderEligible)) {
      $('bList').innerHTML = '<p class="py-6 text-center text-sm text-mute">No capsules are available for custom packs right now. Please check back soon.</p>';
      return;
    }
    $('bList').innerHTML = BLENDS.map(function(b, i) {
      if (b.allowBuilder === false || b.productType === 'bundle' || b.productType === 'beans') return '';
      return `
        <div class="flex items-center gap-4 py-4">
          <div class="w-14 h-14 rounded-2xl ${b.bgClass} shrink-0 border border-line bg-cover bg-center" ${b.imageUrl ? 'style="background-image:url(\'' + b.imageUrl + '\')"' : ''} role="img" aria-label="${b.n}"></div>
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2">
              <span class="w-2.5 h-2.5 rounded-full" style="background:${b.c}"></span>
              <p class="font-bold text-sm sm:text-base text-ink">${b.n}</p>
              <span class="text-[10px] bg-surface border border-line font-extrabold px-1.5 py-0.2 rounded">${b.i}/13</span>
            </div>
            <p class="text-xs text-mute mt-0.5 line-clamp-1">${b.t}</p>
            <p class="text-[11px] text-mute font-medium mt-0.5">${inr(b.p / blendPieces(b))} / capsule${b.serve && b.serve[0] ? ' • ' + b.serve[0] : ''}</p>
          </div>
          ${b.s ? `
            <div class="flex items-center border-2 border-line rounded-full bg-surface">
              <button type="button" class="w-9 h-9 text-lg font-bold hover:text-brand disabled:opacity-30" data-i="${i}" data-d="-1" aria-label="Remove ${BUILDER_STEP} ${b.n} capsules">−</button>
              <span class="bq w-7 text-center font-bold text-xs" data-q="${i}">0</span>
              <button type="button" class="w-9 h-9 text-lg font-bold hover:text-brand disabled:opacity-30" data-i="${i}" data-d="1" aria-label="Add ${BUILDER_STEP} ${b.n} capsules">+</button>
            </div>
          ` : `
            <span class="text-xs font-bold text-mute bg-bg border border-line px-3 py-1 rounded-full">Sold out</span>
          `}
        </div>
      `;
    }).join('');
  }

  function clampBuilderSizeIdx(k) {
    if (BUILDER_SIZES.length === 0) return 0;
    k = Math.floor(Number(k) || 0);
    return Math.max(0, Math.min(BUILDER_SIZES.length - 1, k));
  }

  function currentBuilderSize() {
    state.builder.k = clampBuilderSizeIdx(state.builder.k);
    return BUILDER_SIZES[state.builder.k] || null;
  }

  // Same arithmetic as the server: per-capsule = price / pieces, pack = round(subtotal) - round(subtotal * d).
  function computeBuilderTotals(sz) {
    var subtotal = 0;
    var breakdown = [];
    state.builder.q.forEach(function(q, i) {
      var b = BLENDS[i];
      if (q > 0 && b) {
        breakdown.push(q + '× ' + b.n);
        subtotal += q * (b.p / blendPieces(b));
      }
    });
    var packDiscount = Math.round(subtotal * (sz ? Number(sz.d) || 0 : 0));
    var packPrice = Math.round(subtotal) - packDiscount;
    var isSub = !!(ORELLI_CONFIG.subEnabled && state.builder.buy === 'sub');
    var subDiscount = isSub ? builderSubDiscount(packPrice, state.builder.freq) : 0;
    return {
      subtotal: subtotal,
      breakdown: breakdown,
      packDiscount: packDiscount,
      packPrice: packPrice,
      isSub: isSub,
      subDiscount: subDiscount,
      total: packPrice - subDiscount
    };
  }

  function syncBuilderFreqSelects(freq) {
    ['bFreq', 'bStepFreq', 'bMobFreq'].forEach(function(id) {
      var sel = document.getElementById(id);
      if (sel && freq && sel.value !== freq) {
        var hasOpt = Array.prototype.some.call(sel.options, function(o) { return o.value === freq; });
        if (hasOpt) sel.value = freq;
      }
    });
  }

  // Called by every builder cadence <select>; keeps them in sync and stores the chosen frequency.
  window.syncBuilderFreq = function(freq) {
    if (!freq) return;
    state.builder.freq = freq;
    syncBuilderFreqSelects(freq);
    if (typeof renderBuilderView === 'function' && $('builderView') && !$('builderView').hidden) renderBuilderView();
  };

  function sumBuilderPods() {
    return state.builder.q.reduce(function(a, b) { return a + b; }, 0);
  }

  function renderBuilderView() {
    initBuilderDOM();

    var sz = currentBuilderSize();
    if (!sz) {
      document.querySelectorAll('.bCta').forEach(function(btn) { btn.disabled = true; });
      return;
    }
    var target = sz.n;
    var current = sumBuilderPods();
    var remaining = target - current;

    document.querySelectorAll('[data-size]').forEach(function(e) {
      e.setAttribute('aria-pressed', +e.dataset.size === state.builder.k);
    });

    document.querySelectorAll('[data-q]').forEach(function(e) {
      e.textContent = state.builder.q[+e.dataset.q];
    });

    document.querySelectorAll('[data-d]').forEach(function(e) {
      var i = +e.dataset.i;
      var d = +e.dataset.d;
      e.disabled = d > 0 ? (remaining < BUILDER_STEP || !isBuilderEligible(BLENDS[i])) : (state.builder.q[i] <= 0);
    });

    var calc = computeBuilderTotals(sz);
    var subtotal = calc.subtotal;
    var packDiscount = calc.packDiscount;
    var isSub = calc.isSub;
    var subDiscount = calc.subDiscount;
    var total = calc.total;

    var pct = Math.min(100, Math.round((current / target) * 100));
    $('bCount').textContent = current + ' of ' + target + ' capsules added';
    $('bPct').textContent = pct + '%';
    $('bFill').style.width = pct + '%';

    $('bMobCount').textContent = current + ' of ' + target + ' selected' + (isSub ? ' • Subscribed' : '');
    $('bMobTotal').textContent = inr(total);

    var builderPct = builderSubPct(state.builder.freq);
    document.querySelectorAll('.bSubPct').forEach(function(el) { el.textContent = builderPct; });

    var mobSubToggle = $('bMobSubToggle');
    if (mobSubToggle) {
      if (isSub) {
        mobSubToggle.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full border border-brand bg-brand/10 text-brand shadow-xs';
        mobSubToggle.textContent = '✓ Subscribed (' + builderPct + '% Off)';
      } else {
        mobSubToggle.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full border border-line bg-bg text-mute hover:border-brand';
        mobSubToggle.textContent = '+ Subscribe & Save ' + builderPct + '%';
      }
    }

    var remBadge = $('bRemainingBadge');
    if (remaining > 0) {
      remBadge.textContent = remaining + ' more to complete box';
      remBadge.className = 'text-xs font-bold bg-accent/20 text-ink border border-accent px-3 py-1 rounded-full';
    } else {
      remBadge.textContent = '✓ Box Complete (' + target + ' pods)';
      remBadge.className = 'text-xs font-bold bg-brand text-brandink px-3 py-1 rounded-full';
    }

    var breakdown = [];
    state.builder.q.forEach(function(q, i) {
      if (q > 0) breakdown.push(q + '× ' + BLENDS[i].n);
    });
    $('bSel').textContent = breakdown.length ? breakdown.join(', ') : 'Nothing added yet. Use the + buttons to fill your box.';

    $('bSub').textContent = inr(subtotal);
    $('bDiscLbl').textContent = 'Pack discount (' + Math.round(sz.d * 100) + '%)';
    $('bDisc').textContent = '−' + inr(packDiscount);

    if ($('bSubRow')) {
      if (isSub) {
        $('bSubRow').classList.remove('hidden');
        $('bSubDisc').textContent = '−' + inr(subDiscount);
      } else {
        $('bSubRow').classList.add('hidden');
      }
    }

    $('bTotal').textContent = inr(total);
    $('bPer').textContent = current > 0 ? inr(total / current) : '—';

    // Update Plan UI active states
    document.querySelectorAll('[data-bbuy]').forEach(function(btn) {
      var active = btn.dataset.bbuy === state.builder.buy;
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
      if (btn.classList.contains('bBuyBtn')) {
        btn.className = 'bBuyBtn opt p-2.5 rounded-xl border text-left text-xs transition flex flex-col justify-between ' + 
          (active ? 'border-brand bg-brand/10 font-bold text-brand shadow-xs' : 'border-line bg-surface text-ink');
      } else if (btn.classList.contains('bBuyStepBtn')) {
        btn.className = 'bBuyStepBtn opt p-3.5 rounded-2xl border text-left transition flex items-center justify-between ' + 
          (active ? 'border-brand bg-brand/10 shadow-xs' : 'border-line bg-surface');
      }
    });

    document.querySelectorAll('.bBuyDotOnce').forEach(function(dot) {
      dot.className = 'bBuyDotOnce w-2 h-2 rounded-full ' + (isSub ? 'bg-transparent' : 'bg-brand');
    });
    document.querySelectorAll('.bBuyDotSub').forEach(function(dot) {
      dot.className = 'bBuyDotSub w-2 h-2 rounded-full ' + (isSub ? 'bg-brand' : 'bg-transparent');
    });

    if ($('bFreqWrap')) {
      $('bFreqWrap').classList.toggle('hidden', !isSub);
    }
    if ($('bStepFreqWrap')) {
      $('bStepFreqWrap').classList.toggle('hidden', !isSub);
    }
    if ($('bMobFreq')) {
      $('bMobFreq').classList.toggle('hidden', !isSub);
    }

    var builderFreeShip = total >= ORELLI_CONFIG.freeShipMin || total === 0;
    $('bShip').textContent = total >= ORELLI_CONFIG.freeShipMin
      ? '✓ Free Pan India Express Shipping (1-2 Days) applied!'
      : 'Add ' + inr(ORELLI_CONFIG.freeShipMin - total) + ' more for Free Delivery (Standard shipping ₹' + ORELLI_CONFIG.stdShipFee + ').';
    if ($('bShipFee')) {
      $('bShipFee').textContent = builderFreeShip ? 'FREE' : inr(ORELLI_CONFIG.stdShipFee);
      $('bShipFee').className = builderFreeShip ? 'font-bold text-brand' : 'font-bold text-ink';
    }
    syncBuilderFreqSelects(state.builder.freq);

    document.querySelectorAll('.bCta').forEach(function(btn) {
      btn.disabled = (remaining !== 0);
      btn.textContent = remaining > 0 ? ('Add ' + remaining + ' more pods') : ('Add Pack to Cart (' + inr(total) + (isSub ? ' • Sub' : '') + ')');
    });
  }
  window.renderBuilderView = renderBuilderView;

  $('builderView').addEventListener('click', function(e) {
    var t = e.target.closest('button');
    if (!t) return;

    if (t.dataset.bbuy !== undefined) {
      state.builder.buy = t.dataset.bbuy;
      $('bMsg').textContent = '';
      renderBuilderView();
    } else if (t.dataset.act === 'toggle-sub') {
      state.builder.buy = (state.builder.buy === 'sub') ? 'once' : 'sub';
      $('bMsg').textContent = '';
      renderBuilderView();
    } else if (t.dataset.size !== undefined) {
      state.builder.k = clampBuilderSizeIdx(+t.dataset.size);
      $('bMsg').textContent = '';
      var sizeMax = currentBuilderSize() ? currentBuilderSize().n : 0;
      while (sumBuilderPods() > sizeMax) {
        var trimmed = false;
        for (var i = state.builder.q.length - 1; i >= 0; i--) {
          if (state.builder.q[i] > 0) {
            state.builder.q[i] = Math.max(0, state.builder.q[i] - BUILDER_STEP);
            trimmed = true;
            break;
          }
        }
        if (!trimmed) break;
      }
      renderBuilderView();
    } else if (t.dataset.i !== undefined) {
      var idx = +t.dataset.i;
      var dir = +t.dataset.d * BUILDER_STEP;
      if (!currentBuilderSize()) return;
      var max = currentBuilderSize().n;
      if (dir > 0 && (sumBuilderPods() + dir > max || !isBuilderEligible(BLENDS[idx]))) return;
      if (dir < 0 && state.builder.q[idx] <= 0) return;
      state.builder.q[idx] = Math.max(0, state.builder.q[idx] + dir);
      $('bMsg').textContent = '';
      renderBuilderView();
    } else if (t.dataset.act === 'clear') {
      state.builder.q = BLENDS.map(function() { return 0; });
      $('bMsg').textContent = '';
      renderBuilderView();
    } else if (t.dataset.act === 'fill') {
      var available = [];
      BLENDS.forEach(function(b, i) { if (isBuilderEligible(b)) available.push(i); });
      if (available.length === 0 || !currentBuilderSize()) {
        $('bMsg').textContent = 'No capsules are available for custom packs right now.';
        return;
      }
      state.builder.q = fillBuilderQty(currentBuilderSize().n);
      $('bMsg').textContent = '';
      renderBuilderView();
    } else if (t.dataset.act === 'add') {
      window.addBuilderPackToCart();
    }
  });

  window.addBuilderPackToCart = function() {
      var sz = currentBuilderSize();
      if (!sz) return;
      var currentPods = Number(sumBuilderPods());
      var targetPods = Number(sz.n);
      if (currentPods !== targetPods) {
        showToast('Please select exactly ' + targetPods + ' capsules (currently ' + currentPods + ').');
        return;
      }

      var calc = computeBuilderTotals(sz);
      if (calc.breakdown.length === 0) return;
      var isSub = calc.isSub;
      var notSubscribable = isSub && BLENDS.find(function(b, i) { return state.builder.q[i] > 0 && b.allowSub === false; });
      if (notSubscribable) {
        showToast(notSubscribable.n + ' is not available on subscription. Remove it or choose one-time purchase.');
        return;
      }
      var freq = state.builder.freq || ORELLI_CONFIG.defaultFreq;

      var item = {
        id: 'custom-pack-' + sz.n + (isSub ? '-sub-' + slugifyFreq(freq) : '') + '-' + Date.now(),
        title: 'Custom ' + sz.n + '-Capsule Pack',
        variant: calc.breakdown.join(', ') + builderVariantSuffix(isSub, freq),
        price: calc.total,
        packBase: calc.packPrice,
        qty: 1,
        color: '#154734',
        isSub: isSub,
        subFreq: isSub ? freq : null
      };

      addItemToCart(item);
      $('bMsg').textContent = '✓ Custom pack ' + (isSub ? 'subscription ' : '') + 'added to cart!';
      showToast('Custom ' + sz.n + '-pack' + (isSub ? ' subscription' : '') + ' added to cart');
  };

  // -------------------------------------------------------------
  // MODALS & GENERAL EVENTS
  // -------------------------------------------------------------
  window.openModal = function(id) {
    var m = $(id);
    if (m) m.classList.remove('hidden');
  };

  window.closeModal = function(id) {
    var m = $(id);
    if (m) m.classList.add('hidden');
  };

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      ['checkoutModal', 'orderSuccessModal', 'businessModal', 'faqModal', 'authModal', 'quizModal'].forEach(window.closeModal);
      window.closeCart();
      window.closeMobileMenu();
    }
  });

  window.openMobileMenu = function() {
    var backdrop = $('mobileMenuBackdrop');
    var drawer = $('mobileMenuDrawer');
    if (!backdrop || !drawer) return;
    backdrop.classList.remove('hidden');
    setTimeout(function() {
      backdrop.classList.remove('opacity-0');
      drawer.classList.remove('translate-x-full');
    }, 10);
    document.body.classList.add('overflow-hidden');
  };

  window.closeMobileMenu = function() {
    var backdrop = $('mobileMenuBackdrop');
    var drawer = $('mobileMenuDrawer');
    if (!backdrop || !drawer) return;
    backdrop.classList.add('opacity-0');
    drawer.classList.add('translate-x-full');
    setTimeout(function() {
      backdrop.classList.add('hidden');
    }, 300);
    document.body.classList.remove('overflow-hidden');
  };

  $('mobileMenuBtn').addEventListener('click', window.openMobileMenu);

// Dark/Light Theme Switcher
  var themeBtn = $('themeBtn');
  var sunIcon = $('themeIconSun');
  var moonIcon = $('themeIconMoon');

  function applyTheme(theme) {
    if (theme === 'dark') {
      document.documentElement.setAttribute('data-theme', 'dark');
      if (sunIcon) sunIcon.classList.remove('hidden');
      if (moonIcon) moonIcon.classList.add('hidden');
      if ($('sidebarThemeIcon')) $('sidebarThemeIcon').textContent = '☀️';
      if ($('sidebarThemeLabel')) $('sidebarThemeLabel').textContent = 'Light Mode';
    } else {
      document.documentElement.setAttribute('data-theme', 'light');
      if (sunIcon) sunIcon.classList.add('hidden');
      if (moonIcon) moonIcon.classList.remove('hidden');
      if ($('sidebarThemeIcon')) $('sidebarThemeIcon').textContent = '🌙';
      if ($('sidebarThemeLabel')) $('sidebarThemeLabel').textContent = 'Dark Mode';
    }
  }

  window.toggleTheme = function() {
    var current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    var next = current === 'dark' ? 'light' : 'dark';
    applyTheme(next);
    localStorage.setItem('orelli_theme', next);
  };

  var defaultSiteTheme = ORELLI_CONFIG.defaultTheme === 'system'
    ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
    : (ORELLI_CONFIG.defaultTheme || 'light');
  var savedTheme = localStorage.getItem('orelli_theme') || defaultSiteTheme;
  applyTheme(savedTheme);

  if (themeBtn) {
    themeBtn.addEventListener('click', window.toggleTheme);
  }


  // -------------------------------------------------------------
  // COFFEE SOULMATE MATCH QUIZ ENGINE & DATA
  // -------------------------------------------------------------
  var QUIZ_BLENDS = @json($quizBlendsMap);

  var QUIZ_QUESTIONS = @json($quizQuestionsForJs);

  var QUIZ_SCORING = @json($quizScoring);

  var QUIZ_FALLBACK_ORDER = @json($quizFallbackOrder);

  var QUIZ_TOTAL_STEPS = Math.max(1, Array.isArray(QUIZ_QUESTIONS) ? QUIZ_QUESTIONS.length : 5);

  var quizState = window.quizState = {
    step: 0, // 0 = start, 1..5 = questions, 6 = loading, 7 = results
    answers: {},
    result: null
  };

  window.openQuizModal = function() {
    window.openModal('quizModal');
    if (quizState.step === 0) {
      window.showQuizStart();
    }
  };

  window.closeQuizModal = function() {
    window.closeModal('quizModal');
    if (location.hash === '#quiz') {
      history.replaceState(null, '', location.pathname === '/quiz' ? '/' : location.pathname + location.search);
      lastRoutedLocation = location.pathname + location.search + location.hash;
    } else if (location.pathname === '/quiz') {
      history.replaceState(null, '', '/');
      lastRoutedLocation = '/';
    }
  };

  window.showQuizStart = function() {
    quizState.step = 0;
    quizState.answers = {};
    quizState.result = null;

    $('quizProgressWrap').classList.add('hidden');
    $('quizStepIndicator').textContent = '45-Second Sensory Calibration';

    $('quizStartScreen').classList.remove('hidden');
    $('quizQuestionScreen').classList.add('hidden');
    $('quizLoadingScreen').classList.add('hidden');
    $('quizResultsScreen').classList.add('hidden');
  };

  window.startQuiz = function() {
    quizState.step = 1;
    $('quizStartScreen').classList.add('hidden');
    $('quizQuestionScreen').classList.remove('hidden');
    $('quizProgressWrap').classList.remove('hidden');
    window.renderQuizQuestion();
  };

  window.renderQuizQuestion = function() {
    var qIdx = quizState.step - 1;
    var qData = QUIZ_QUESTIONS[qIdx];
    if (!qData) return;

    var pct = Math.round((quizState.step / QUIZ_TOTAL_STEPS) * 100);
    $('quizProgressBar').style.width = pct + '%';
    $('quizProgressPercent').textContent = pct + '%';
    $('quizStepIndicator').textContent = 'Step ' + quizState.step + ' of ' + QUIZ_TOTAL_STEPS + ': ' + qData.topic;

    $('quizQuestionCategory').textContent = qData.category;
    $('quizQuestionText').textContent = qData.question;

    if (quizState.step === 1) {
      $('quizBackBtn').classList.add('invisible');
    } else {
      $('quizBackBtn').classList.remove('invisible');
    }

    var selectedCode = quizState.answers['q' + quizState.step] || null;

    var html = qData.options.map(function(opt) {
      var isSel = (opt.code === selectedCode);
      return `
        <button type="button" data-quiz-code="${escHtml(opt.code)}" aria-pressed="${isSel}" class="w-full text-left p-3.5 sm:p-4 rounded-2xl border transition-all cursor-pointer flex items-center justify-between group focus:outline-none focus-visible:ring-2 focus-visible:ring-brand ${isSel ? 'border-brand bg-brand/10 shadow-sm' : 'border-line bg-bg/50 hover:border-brand/60 hover:bg-bg'}">
          <div class="flex items-center gap-3.5 min-w-0">
            <span class="w-7 h-7 rounded-xl flex items-center justify-center font-bold text-xs shrink-0 transition ${isSel ? 'bg-brand text-brandink' : 'bg-surface border border-line text-mute group-hover:text-ink'}">
              ${escHtml(opt.code)}
            </span>
            <div class="min-w-0">
              <h4 class="font-bold text-xs sm:text-sm text-ink leading-snug">${escHtml(opt.title)}</h4>
              <p class="text-[11px] text-mute line-clamp-1 mt-0.5">${escHtml(opt.subtitle)}</p>
            </div>
          </div>
          <div class="shrink-0 text-mute group-hover:text-brand pl-2 transition">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
          </div>
        </button>
      `;
    }).join('');

    $('quizOptionsContainer').innerHTML = html;
    $('quizOptionsContainer').querySelectorAll('[data-quiz-code]').forEach(function(btn) {
      btn.addEventListener('click', function() { window.selectQuizOption(btn.getAttribute('data-quiz-code')); });
    });
  };

  window.selectQuizOption = function(code) {
    quizState.answers['q' + quizState.step] = code;

    if (quizState.step < QUIZ_TOTAL_STEPS) {
      quizState.step++;
      window.renderQuizQuestion();
    } else {
      window.finishQuiz();
    }
  };

  window.prevQuizQuestion = function() {
    if (quizState.step > 1) {
      quizState.step--;
      window.renderQuizQuestion();
    }
  };

  window.finishQuiz = function() {
    quizState.step = 6;
    $('quizQuestionScreen').classList.add('hidden');
    $('quizProgressWrap').classList.add('hidden');
    $('quizLoadingScreen').classList.remove('hidden');
    $('quizStepIndicator').textContent = 'Brewing Match...';

    var statuses = [
      'Analyzing roast body & extraction notes...',
      'Matching flavor terroir & aroma preferences...',
      'Calibrating your top 2 signature blends...'
    ];
    var sIdx = 0;
    var statusInterval = setInterval(function() {
      sIdx++;
      if ($('quizLoadingStatus') && statuses[sIdx]) {
        $('quizLoadingStatus').textContent = statuses[sIdx];
      }
    }, 450);

    setTimeout(function() {
      clearInterval(statusInterval);
      window.computeQuizResults();
    }, 1400);
  };

  function quizScoreMatrix(qNum, code) {
    var qData = QUIZ_QUESTIONS[qNum - 1];
    var table = (qData && qData.id && QUIZ_SCORING[qData.id]) || QUIZ_SCORING['q' + qNum] || null;
    if (!table || code === undefined || code === null) return null;
    var m = table[code];
    return (m && typeof m === 'object') ? m : null;
  }

  window.computeQuizResults = function() {
    var keys = Object.keys(QUIZ_BLENDS || {});
    if (keys.length === 0) {
      $('quizLoadingScreen').classList.add('hidden');
      $('quizResultsScreen').classList.remove('hidden');
      $('quizResultsScreen').innerHTML = '<div class="p-6 text-center text-sm text-mute">Our quiz recommendations are being updated. <a href="#series" class="underline font-bold text-brand" onclick="window.closeQuizModal()">Browse all blends →</a></div>';
      return;
    }
    var scores = {};
    keys.forEach(function(k) { scores[k] = 0; });

    for (var q = 1; q <= QUIZ_TOTAL_STEPS; q++) {
      var matrix = quizScoreMatrix(q, quizState.answers['q' + q]);
      if (matrix) {
        keys.forEach(function(k) { scores[k] += Number(matrix[k]) || 0; });
      }
    }

    var fallbackIdx = function(k) {
      var i = Array.isArray(QUIZ_FALLBACK_ORDER) ? QUIZ_FALLBACK_ORDER.indexOf(k) : -1;
      return i === -1 ? 999 : i;
    };
    var tieScore = function(qNum, k) {
      var m = quizScoreMatrix(qNum, quizState.answers['q' + qNum]);
      return m ? (Number(m[k]) || 0) : 0;
    };

    var blendsList = keys.slice();
    blendsList.sort(function(a, b) {
      if (scores[b] !== scores[a]) return scores[b] - scores[a];
      // Tie-breakers: Q2 (Guilty Pleasure), then Q1 (Brew Style), then fallback priority.
      var q2 = tieScore(2, b) - tieScore(2, a);
      if (q2 !== 0) return q2;
      var q1 = tieScore(1, b) - tieScore(1, a);
      if (q1 !== 0) return q1;
      return fallbackIdx(a) - fallbackIdx(b);
    });

    quizState.result = {
      bestKey: blendsList[0],
      runnerKey: blendsList[1] || null,
      scores: scores
    };

    window.renderQuizResults();
  };

  // Real catalog pricing for a quiz recommendation (pieces + per-frequency subscription discount).
  function quizBlendPricing(key, isSub, freq) {
    var qb = QUIZ_BLENDS[key];
    if (!qb) return null;
    var b = findBlendById(qb.id);
    var pieces = b ? blendPieces(b) : 10;
    var base = b ? Number(b.p) : Number(qb.price);
    var canSub = !!(isSub && ORELLI_CONFIG.subEnabled && (!b || b.allowSub !== false));
    var pct = canSub ? (b ? getBlendSubPct(pieces, b, freq) : Number(ORELLI_CONFIG.subDiscountPct)) : 0;
    return {
      quiz: qb,
      blend: b,
      pieces: pieces,
      base: Math.round(base),
      isSub: canSub,
      pct: pct,
      price: canSub ? Math.round(base * (1 - pct / 100)) : Math.round(base),
      inStock: b ? !!b.s : qb.inStock !== false
    };
  }

  function quizCartItem(pr, freq) {
    var b = pr.blend;
    var qb = pr.quiz;
    var f = pr.isSub ? freq : null;
    return {
      id: getBlendCartItemId(qb.id, pr.pieces, pr.isSub, f),
      blendId: qb.id,
      title: b ? b.n : qb.name,
      variant: b
        ? buildBlendVariant(b, pr.isSub, f, pr.pct)
        : (pr.pieces + ' capsules (' + qb.intensity + ' Intensity)' + (pr.isSub ? ' (' + freqShort(f) + ' • ' + pr.pct + '% Off)' : ' (One-time)')),
      price: pr.price,
      qty: 1,
      color: (b && b.c) || qb.color,
      isSub: pr.isSub,
      subFreq: f
    };
  }

  function stripFreeDeliveryClaim(text) {
    var parts = String(text || '').match(/[^.!?]+[.!?]*/g) || [];
    return parts.filter(function(p) { return !/free[^.!?]*(deliver|shipping)/i.test(p); }).join(' ').trim();
  }

  function stripDiscountClaim(text) {
    var parts = String(text || '').match(/[^.!?]+[.!?]*/g) || [];
    return parts.filter(function(p) { return !/discount|%|coupon/i.test(p); }).join(' ').trim();
  }

  window.renderQuizResults = function() {
    quizState.step = 7;
    $('quizLoadingScreen').classList.add('hidden');
    $('quizResultsScreen').classList.remove('hidden');
    $('quizStepIndicator').textContent = 'Your Taste Profile';

    var quizSubChecked = !!(ORELLI_CONFIG.subEnabled && quizState.isSub);
    var quizFreqVal = quizState.subFreq || ORELLI_CONFIG.defaultFreq;
    var bestPr = quizBlendPricing(quizState.result.bestKey, quizSubChecked, quizFreqVal);
    var runnerPr = quizState.result.runnerKey ? quizBlendPricing(quizState.result.runnerKey, quizSubChecked, quizFreqVal) : null;
    if (!bestPr) return;
    var best = bestPr.quiz;
    var runner = runnerPr ? runnerPr.quiz : null;

    var duoSubtotal = bestPr.price + (runnerPr ? runnerPr.price : 0);
    var duoAllSub = !!(bestPr.isSub && (!runnerPr || runnerPr.isSub)); // coupons never apply to subscription items
    var duoCoupon = duoAllSub ? '' : String(ORELLI_CONFIG.welcomeCoupon || '').trim();
    var duoQualifiesFreeShip = duoSubtotal >= ORELLI_CONFIG.freeShipMin;
    var duoSubtitle = duoQualifiesFreeShip ? ORELLI_CONFIG.quizDuoSubtitle : stripFreeDeliveryClaim(ORELLI_CONFIG.quizDuoSubtitle);
    if (duoAllSub) duoSubtitle = stripDiscountClaim(duoSubtitle);
    var duoShipLine = duoQualifiesFreeShip
      ? '✓ Qualifies for FREE express delivery.'
      : 'Add ' + inr(ORELLI_CONFIG.freeShipMin - duoSubtotal) + ' more for free delivery.';

    var quizSubPctLabel = bestPr.isSub ? bestPr.pct : getBlendSubPct(bestPr.pieces, bestPr.blend, quizFreqVal);

    var quizSubControlHtml = ORELLI_CONFIG.subEnabled ? `
      <div class="p-3 rounded-2xl border border-line bg-surface flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <label class="flex items-center gap-2 text-xs font-bold text-ink cursor-pointer select-none">
          <input type="checkbox" id="quizSubToggle" ${quizSubChecked ? 'checked' : ''} onchange="window.toggleQuizSub(this.checked)" class="accent-brand rounded cursor-pointer">
          <span>${escHtml(ORELLI_CONFIG.subTitle)}</span>
          <span class="bg-accent text-ink text-[10px] font-extrabold px-1.5 py-0.2 rounded">${escHtml(quizSubPctLabel)}% OFF</span>
        </label>
        <div class="${quizSubChecked ? 'flex' : 'hidden'} items-center gap-1.5">
          <span class="text-[11px] text-mute font-medium">Deliver:</span>
          <select id="quizSubFreq" onchange="window.updateQuizSubFreq(this.value)" class="rounded-lg border border-brand/40 bg-bg text-ink px-2 py-1 text-[11px] font-bold">
            ${getAvailableSubFreqs().map(function(freqLabel) {
              return '<option value="' + escHtml(freqLabel) + '"' + (freqLabel === quizFreqVal ? ' selected' : '') + '>' + escHtml(freqLabel) + '</option>';
            }).join('')}
          </select>
        </div>
      </div>
    ` : '';

    var runnerHtml = runner ? `
        <!-- RANK #2: THE RUNNER-UP (Secondary Card) -->
        <div class="p-3.5 sm:p-4 rounded-2xl border border-line bg-surface/70 flex items-center justify-between gap-3">
          <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center font-bold text-white text-base shrink-0 shadow-2xs" style="background:${escHtml(runner.color)}">
              ☕
            </div>
            <div class="min-w-0">
              <span class="text-[9px] font-bold bg-accent/30 text-accent px-1.5 py-0.2 rounded">🥈 Rank #2 • Runner-Up</span>
              <h5 class="font-bold text-xs sm:text-sm text-ink truncate mt-0.5">${escHtml(runner.name)} (${escHtml(runner.intensity)})</h5>
              <p class="text-[11px] text-mute truncate">${escHtml(runner.notes)}</p>
            </div>
          </div>
          ${runnerPr.inStock ? `
          <button type="button" onclick="window.addQuizBlendToCart('${escHtml(quizState.result.runnerKey)}')" class="border border-line hover:border-brand text-ink hover:text-brand px-3 py-1.5 rounded-full text-xs font-bold transition shrink-0">
            Add ${inr(runnerPr.price)}
          </button>` : '<span class="text-[11px] font-bold text-mute shrink-0">Sold out</span>'}
        </div>
    ` : '';

    var duoHtml = (ORELLI_CONFIG.quizDuoEnabled && runner && bestPr.inStock && runnerPr.inStock) ? `
        <!-- BUNDLE ACCELERATOR: TASTE THE DUO -->
        <div class="p-4 rounded-2xl bg-gradient-to-r from-brand/15 to-accent/15 border border-brand/30 space-y-2">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-1.5 text-xs font-bold text-ink">
              <span>🎁</span>
              <span>${escHtml(ORELLI_CONFIG.quizDuoTitle)}</span>
            </div>
            ${duoCoupon ? `<span class="bg-accent text-ink text-[10px] font-bold px-2 py-0.5 rounded">Code ${escHtml(duoCoupon)}</span>` : ''}
          </div>
          ${duoSubtitle ? `<p class="text-[11px] text-mute">${escHtml(duoSubtitle)}</p>` : ''}
          <p class="text-[11px] text-mute">${escHtml(duoShipLine)}${duoCoupon ? ' Code ' + escHtml(duoCoupon) + ' is validated &amp; applied in your cart.' : ''}</p>
          <div class="flex items-center justify-between pt-1">
            <div class="flex items-baseline gap-2">
              <span class="font-bold text-base text-ink">${inr(duoSubtotal)}</span>
              ${duoCoupon ? '<span class="text-[10px] text-mute">before coupon</span>' : ''}
            </div>
            <button type="button" onclick="window.addQuizDuoToCart('${escHtml(quizState.result.bestKey)}', '${escHtml(quizState.result.runnerKey)}')" class="bg-brand text-brandink px-4 py-2 rounded-full text-xs font-bold hover:opacity-95 transition shadow flex items-center gap-1">
              <span>Add Both as Duo Pack</span> <span>⚡</span>
            </button>
          </div>
        </div>
    ` : '';

    var html = `
      <div class="space-y-4 animate-fade-in">
        <!-- Celebration Header -->
        <div class="text-center pb-2">
          <span class="inline-flex items-center gap-1.5 bg-brand/10 text-brand border border-brand/20 text-xs font-bold px-3 py-1 rounded-full mb-1">
            <span>🎉</span> 98% Match Calibrated
          </span>
          <h3 class="font-display font-bold text-2xl text-ink">Here is Your Coffee Soulmate!</h3>
        </div>

        ${quizSubControlHtml}

        <!-- RANK #1: THE SOULMATE (Hero Card) -->
        <div class="p-4 sm:p-5 rounded-3xl border-2 border-brand bg-brand/5 shadow-md relative overflow-hidden">
          <div class="flex items-center justify-between mb-3">
            <span class="bg-brand text-brandink text-[11px] font-extrabold uppercase tracking-wider px-3 py-1 rounded-full shadow-sm">
              ★ Rank #1 • Your Soulmate
            </span>
            <span class="text-xs font-bold text-brand bg-surface border border-line px-2.5 py-0.5 rounded-full">
              Intensity ${escHtml(best.intensity)}
            </span>
          </div>

          <div class="flex gap-4 items-start">
            <div class="w-14 h-14 rounded-2xl flex items-center justify-center font-bold text-white text-2xl shrink-0 shadow-sm" style="background:${escHtml(best.color)}">
              ☕
            </div>
            <div class="flex-1 min-w-0">
              <span class="text-[10px] font-bold text-mute uppercase tracking-wider">${escHtml(best.badge)} • ${escHtml(best.roast)}</span>
              <h4 class="font-display font-bold text-xl text-ink leading-tight">${escHtml(best.name)}</h4>
              <p class="text-xs text-brand font-semibold mt-0.5">${escHtml(best.notes)}</p>
              <p class="text-xs text-mute mt-1.5 leading-relaxed">${escHtml(best.desc)}</p>
            </div>
          </div>

          <div class="mt-4 pt-3 border-t border-line flex items-center justify-between gap-3">
            <div>
              <span class="text-xs text-mute block font-medium">${bestPr.pieces} Aluminium Capsules${bestPr.isSub ? ' • ' + escHtml(quizFreqVal) : ''}</span>
              <span class="font-bold text-lg text-ink">${bestPr.isSub ? '<span class="text-xs line-through text-mute mr-1 font-normal">' + inr(bestPr.base) + '</span>' : ''}${inr(bestPr.price)}</span>
            </div>
            ${bestPr.inStock ? `
            <button type="button" onclick="window.addQuizBlendToCart('${escHtml(quizState.result.bestKey)}')" class="bg-brand text-brandink px-5 py-2.5 rounded-full text-xs font-bold hover:opacity-95 transition shadow flex items-center gap-1.5">
              <span>Add ${bestPr.pieces}-Pack to Cart</span> <span>&rarr;</span>
            </button>` : '<span class="text-xs font-bold text-mute">Sold out</span>'}
          </div>
        </div>

        ${runnerHtml}

        ${duoHtml}

        <!-- Footer / Retake -->
        <div class="pt-2 text-center">
          <button type="button" onclick="window.showQuizStart()" class="text-xs font-semibold text-mute hover:text-ink underline">
            ↺ Retake Coffee Quiz
          </button>
        </div>
      </div>
    `;

    $('quizResultsScreen').innerHTML = html;
  };

  window.toggleQuizSub = function(checked) {
    quizState.isSub = !!checked;
    if (!quizState.subFreq) quizState.subFreq = ORELLI_CONFIG.defaultFreq;
    window.renderQuizResults();
  };

  window.updateQuizSubFreq = function(freq) {
    quizState.subFreq = freq || ORELLI_CONFIG.defaultFreq;
    window.renderQuizResults();
  };

  window.addQuizBlendToCart = function(blendKey) {
    var freq = quizState.subFreq || ORELLI_CONFIG.defaultFreq;
    var pr = quizBlendPricing(blendKey, quizState.isSub, freq);
    if (!pr || !pr.inStock) return;
    window.addItemToCart(quizCartItem(pr, freq));
    window.closeQuizModal();
    window.openCart();
  };

  window.addQuizDuoToCart = function(bestKey, runnerKey) {
    var freq = quizState.subFreq || ORELLI_CONFIG.defaultFreq;
    var p1 = quizBlendPricing(bestKey, quizState.isSub, freq);
    var p2 = quizBlendPricing(runnerKey, quizState.isSub, freq);
    if (!p1 || !p2 || !p1.inStock || !p2.inStock) return;

    window.addItemToCart(quizCartItem(p1, freq));
    window.addItemToCart(quizCartItem(p2, freq));

    window.closeQuizModal();
    window.openCart();

    // Apply the promo code through the normal server-validated coupon path (never a client-side fake rate).
    var duoCoupon = String(ORELLI_CONFIG.welcomeCoupon || '').trim();
    if (duoCoupon && !state.discountCode && !(p1.isSub && p2.isSub)) {
      if ($('couponInput')) $('couponInput').value = duoCoupon.toUpperCase();
      window.applyCoupon().then(function(result) {
        if (result && result.message) showToast(result.message);
      });
    }
  };

  // -------------------------------------------------------------
  // SPA ROUTING
  // -------------------------------------------------------------
  var lastRoutedLocation = null;

  // On a direct visit to /origins, /coffee-beans etc. the page is still unstyled (Tailwind CDN) when the
  // first scroll happens, so sections sit lower than they end up. Scroll again once the layout settles,
  // unless the shopper has started scrolling by then.
  var settleTimers = [];
  function settleSectionScroll(el) {
    settleTimers.forEach(clearTimeout);
    settleTimers = [];
    var userMoved = false;
    var stop = function() { userMoved = true; };
    ['wheel', 'touchstart', 'keydown', 'mousedown'].forEach(function(t) { window.addEventListener(t, stop, { once: true, passive: true }); });
    [150, 500, 1200, 2500].forEach(function(ms) {
      settleTimers.push(setTimeout(function() {
        if (userMoved || !document.body.contains(el)) return;
        var want = parseFloat(getComputedStyle(el).scrollMarginTop) || 0;
        if (Math.abs(el.getBoundingClientRect().top - want) > 8) el.scrollIntoView();
      }, ms));
    });
  }

  function route(evt) {
    // hashchange and popstate can both fire for one Back navigation: route each location only once.
    var locKey = location.pathname + location.search + location.hash;
    if (evt && (evt.type === 'hashchange' || evt.type === 'popstate') && locKey === lastRoutedLocation) return;
    lastRoutedLocation = locKey;

    var pathToHash = {
      '/blends': '#series',
      '/coffee-beans': '#coffee-beans',
      '/custom-pack': '#builder',
      '/origins': '#origins',
      '/our-story': '#story',
      '/sustainability': '#sustainability',
      '/faqs': '#faqs',
      '/contact': '#contact',
      '/quiz': '#quiz'
    };
    // Legacy #product / #product/<slug> links: upgrade to the clean /product/<slug> URL.
    var legacyProduct = location.hash.match(/^#product(?:\/(.+))?$/);
    if (legacyProduct && BLENDS.length) {
      var legacySlug = legacyProduct[1] ? decodeURIComponent(legacyProduct[1]) : (BLENDS[state.product.b] || BLENDS[0]).id;
      history.replaceState({}, '', '/product/' + encodeURIComponent(legacySlug) + location.search);
      locKey = location.pathname + location.search + location.hash;
      lastRoutedLocation = locKey;
    }
    var pathProduct = location.pathname.match(/^\/product\/([^\/]+)\/?$/);
    var h = location.hash || (pathProduct ? '#product/' + pathProduct[1] : '') || pathToHash[location.pathname] || '';
    // Product pages: /product/<slug>
    var productMatch = h.match(/^#product(?:\/(.+))?$/);
    if (productMatch && productMatch[1]) {
      var slug = decodeURIComponent(productMatch[1]);
      var pIdx = BLENDS.findIndex(function(b) { return b.id === slug; });
      if (pIdx !== -1 && pIdx !== state.product.b) {
        state.product.b = pIdx;
        state.product.k = 0;
        state.product.buy = 'once';
        state.product.q = 1;
        state.product.galleryIdx = 0;
      }
    }
    if (productMatch) h = '#product';
    if (h === '#product' && BLENDS.length === 0) h = '';
    var showProduct = (h === '#product');
    var showBuilder = (h === '#builder');
    var showContact = (h === '#contact');
    var showFaqs = (h === '#faqs');
    var showTerms = (h === '#terms');
    var showPrivacy = (h === '#privacy');
    var showAccount = (h === '#account');
    var showQuiz = (h === '#quiz');

    if (showQuiz) {
      window.openQuizModal();
      return;
    }

    // /blog pages are rendered by the server; the blog view is in the page only there.
    var showBlog = !!$('blogView') && !h && /^\/blog(\/|$)/.test(location.pathname);
    if ($('blogView')) $('blogView').hidden = !showBlog;

    var isPage = showBlog || showProduct || showBuilder || showContact || showFaqs || showTerms || showPrivacy || showAccount;
    $('homeView').hidden = isPage;
    $('productView').hidden = !showProduct;
    $('builderView').hidden = !showBuilder;
    $('contactView').hidden = !showContact;
    if ($('faqsView')) $('faqsView').hidden = !showFaqs;
    if ($('termsView')) $('termsView').hidden = !showTerms;
    if ($('privacyView')) $('privacyView').hidden = !showPrivacy;
    if ($('accountView')) $('accountView').hidden = !showAccount;

    if (showContact || showFaqs || showTerms || showPrivacy) {
      window.scrollTo(0, 0);
    } else if (showAccount) {
      renderAccountView();
      if (state.user) fetchCustomerAccountState();
      window.scrollTo(0, 0);
    } else if (showBuilder) {
      renderBuilderView();
      window.scrollTo(0, 0);
    } else if (showProduct) {
      renderProductView();
      window.scrollTo(0, 0);
    } else if (h.length > 1) {
      var el = document.getElementById(h.slice(1));
      if (el) {
        el.scrollIntoView();
        settleSectionScroll(el);
      }
    } else {
      window.scrollTo(0, 0);
    }
  }

  window.copyBlogLink = function(url) {
    if (!navigator.clipboard) { showToast(url); return; }
    navigator.clipboard.writeText(url).then(
      function() { showToast('Link copied'); },
      function() { showToast(url); }
    );
  };

  // Category filter for dedicated FAQ page
  window.filterFaqCategory = function(cat) {
    var cards = document.querySelectorAll('.faq-item');
    var groupTitles = document.querySelectorAll('.faq-cat-group');
    var buttons = document.querySelectorAll('.faq-filter-btn');

    buttons.forEach(function(btn) {
      if (btn.getAttribute('data-category') === cat) {
        btn.className = 'faq-filter-btn active px-4 py-2 rounded-full text-xs font-bold border transition bg-brand text-brandink border-brand';
      } else {
        btn.className = 'faq-filter-btn px-4 py-2 rounded-full text-xs font-bold border border-line bg-surface hover:border-brand text-ink transition';
      }
    });

    cards.forEach(function(card) {
      if (cat === 'all' || card.getAttribute('data-category') === cat) {
        card.style.display = '';
      } else {
        card.style.display = 'none';
      }
    });

    groupTitles.forEach(function(grp) {
      if (cat === 'all' || grp.getAttribute('data-category') === cat) {
        grp.style.display = '';
      } else {
        grp.style.display = 'none';
      }
    });
  };

  window.orelliRoute = route;
  window.addEventListener('hashchange', route);
  window.addEventListener('popstate', route);

  // -------------------------------------------------------------
  // COFFEE ORIGINS INTERACTIVE WORLD MAP LOGIC
  // -------------------------------------------------------------
  var ORIGINS_DATA = @json($originsForJs);

  window.selectOrigin = function(idx) {
    var o = ORIGINS_DATA[idx];
    if (!o) return;

    var container = $('originCard');
    if (container) {
      container.innerHTML = `
        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 pb-4 border-b border-line">
          <div class="flex items-center gap-3">
            <span class="text-3xl">${o.flag}</span>
            <div>
              <div class="flex items-center gap-2">
                <h4 class="font-display font-bold text-xl sm:text-2xl text-ink">${o.country}</h4>
                <span class="text-[10px] font-extrabold bg-brand text-brandink px-2.5 py-0.5 rounded-full">${o.badge}</span>
              </div>
              <p class="text-xs text-mute mt-0.5">${o.region} • ${o.elevation}</p>
            </div>
          </div>
          <div class="bg-surface border border-line px-3.5 py-1.5 rounded-full text-xs font-bold text-brand">
            ☕ ${o.blends}
          </div>
        </div>
        <div class="grid sm:grid-cols-2 gap-4 mt-4 text-xs">
          <div class="p-3.5 rounded-xl bg-surface border border-line">
            <span class="text-[10px] font-bold text-mute uppercase tracking-wider block mb-1">Terroir & Soil:</span>
            <p class="text-ink font-medium">${o.soil}</p>
          </div>
          <div class="p-3.5 rounded-xl bg-surface border border-line">
            <span class="text-[10px] font-bold text-mute uppercase tracking-wider block mb-1">Cup Profile & Tasting Notes:</span>
            <p class="text-ink font-medium">${o.character}</p>
          </div>
        </div>
      `;
    }

    // Update active tab buttons
    document.querySelectorAll('.origin-btn').forEach(function(btn) {
      var bIdx = +btn.getAttribute('data-oidx');
      if (bIdx === idx) {
        btn.className = 'origin-btn px-4 py-2 rounded-full text-xs font-bold border transition bg-brand text-brandink border-brand';
      } else {
        btn.className = 'origin-btn px-4 py-2 rounded-full text-xs font-bold border border-line bg-surface hover:border-brand text-ink transition';
      }
    });

    // Update active polygon highlight on SVG map
    document.querySelectorAll('.coffee-country-poly').forEach(function(path, i) {
      if (i === idx) {
        path.setAttribute('class', 'coffee-country-poly cursor-pointer transition-all duration-300 fill-brand stroke-accent stroke-[1.5] filter drop-shadow-md');
      } else {
        path.setAttribute('class', 'coffee-country-poly cursor-pointer transition-all duration-300 fill-accent/40 hover:fill-brand/60 stroke-accent/50 stroke-[0.75]');
      }
    });

    // Update active pin pulse
    document.querySelectorAll('.origin-pin').forEach(function(pin, i) {
      var circles = pin.querySelectorAll('circle');
      if (circles.length >= 2) {
        if (i === idx) {
          circles[0].setAttribute('r', '20');
          circles[0].setAttribute('opacity', '0.5');
          circles[1].setAttribute('fill', '#D8A500');
          circles[1].setAttribute('stroke', '#154734');
          circles[1].setAttribute('r', '8');
        } else {
          circles[0].setAttribute('r', '15');
          circles[0].setAttribute('opacity', '0.35');
          circles[1].setAttribute('fill', '#154734');
          circles[1].setAttribute('stroke', '#D8A500');
          circles[1].setAttribute('r', '6.5');
        }
      }
    });
  };

  // Initialize first origin
  window.selectOrigin(0);


  renderHomeProducts();
  loadCart();
  loadAuth();
  route();

})();
</script>
<script>
(function () {
  var pathToHash = {
    '/': '',
    '/blends': '#series',
    '/coffee-beans': '#coffee-beans',
    '/custom-pack': '#builder',
    '/origins': '#origins',
    '/our-story': '#story',
    '/sustainability': '#sustainability',
    '/faqs': '#faqs',
    '/contact': '#contact',
    '/quiz': '#quiz'
  };
  var hashToPath = {
    '#series': '/blends',
    '#coffee-beans': '/coffee-beans',
    '#builder': '/custom-pack',
    '#origins': '/origins',
    '#story': '/our-story',
    '#sustainability': '/sustainability',
    '#faqs': '/faqs',
    '#contact': '/contact',
    '#quiz': '/quiz'
  };

  document.addEventListener('click', function (e) {
    // Leave "open in new tab" clicks to the browser.
    if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    var link = e.target.closest('a[href]');
    if (!link || link.target === '_blank') return;
    var onBlog = /^\/blog(\/|$)/.test(window.location.pathname);
    if (onBlog && e.defaultPrevented) return;
    var href = link.getAttribute('href');
    var cleanPath = null;
    if (href === '/' || href === '#') {
      cleanPath = '/';
    } else if (href && pathToHash[href]) {
      cleanPath = href;
    } else if (href && hashToPath[href]) {
      cleanPath = hashToPath[href];
    } else if (href && href.charAt(0) === '#' && href.length > 1 && (onBlog || /^\/product\//.test(window.location.pathname))) {
      // Home-page section links clicked from a /product/<slug> or blog page.
      cleanPath = '/' + href;
    }
    if (cleanPath && onBlog) {
      // Leaving the blog is a normal page load, so the new page gets its own title.
      e.preventDefault();
      window.location.href = cleanPath;
      return;
    }
    if (cleanPath) {
      e.preventDefault();
      if (window.location.pathname + window.location.hash !== cleanPath) {
        history.pushState({}, '', cleanPath);
      }
      if (typeof window.orelliRoute === 'function') {
        window.orelliRoute();
      }
    }
  });
})();
</script>
@if(count($heroSlides) > 1)
<script>
(function () {
  var root = document.getElementById('heroSlider');
  if (!root) return;
  var track = root.querySelector('[data-hero-track]');
  var slides = root.querySelectorAll('[data-hero-slide]');
  var dots = root.querySelectorAll('[data-hero-dot]');
  var count = slides.length;
  var index = 0;
  var delay = Math.max(2, parseInt(root.getAttribute('data-interval'), 10) || 5) * 1000;
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var timer = null;
  var paused = false;

  function go(i) {
    index = (i + count) % count;
    track.style.transform = 'translateX(' + (index === 0 ? 0 : -index * 100) + '%)';
    slides.forEach(function (sl, n) {
      var hidden = n !== index;
      sl.setAttribute('aria-hidden', hidden ? 'true' : 'false');
      if (hidden) { sl.setAttribute('inert', ''); } else { sl.removeAttribute('inert'); }
    });
    dots.forEach(function (d, n) {
      if (n === index) { d.setAttribute('aria-current', 'true'); } else { d.removeAttribute('aria-current'); }
    });
  }
  function stop() { if (timer) { clearInterval(timer); timer = null; } }
  function start() {
    stop();
    if (reduceMotion || paused || document.hidden) return;
    timer = setInterval(function () { go(index + 1); }, delay);
  }

  var prev = root.querySelector('[data-hero-prev]');
  var next = root.querySelector('[data-hero-next]');
  if (prev) prev.addEventListener('click', function () { go(index - 1); start(); });
  if (next) next.addEventListener('click', function () { go(index + 1); start(); });
  dots.forEach(function (d) {
    d.addEventListener('click', function () { go(parseInt(d.getAttribute('data-hero-dot'), 10) || 0); start(); });
  });

  root.addEventListener('mouseenter', function () { paused = true; stop(); });
  root.addEventListener('mouseleave', function () { paused = false; start(); });
  root.addEventListener('focusin', function () { paused = true; stop(); });
  root.addEventListener('focusout', function () { paused = false; start(); });
  document.addEventListener('visibilitychange', start);

  var touchX = null, touchY = null;
  root.addEventListener('touchstart', function (e) {
    touchX = e.touches[0].clientX; touchY = e.touches[0].clientY; stop();
  }, { passive: true });
  root.addEventListener('touchend', function (e) {
    if (touchX === null) return;
    var dx = e.changedTouches[0].clientX - touchX;
    var dy = e.changedTouches[0].clientY - touchY;
    if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) { go(index + (dx < 0 ? 1 : -1)); }
    touchX = null; touchY = null;
    start();
  }, { passive: true });

  go(0);
  start();
})();
</script>
@endif
</body>
</html>