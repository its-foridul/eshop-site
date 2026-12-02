@php
    $siteName = settings()->localized('site_name');
    $logo = settings()->get('logo');
    $phone = settings()->get('phone');
    $whatsapp = settings()->get('whatsapp');
    $categories = \App\Models\Product::query()->onSite()
        ->whereNotNull('category_id')
        ->select('category_id', 'category_name', 'category_name_bn')
        ->distinct()
        ->orderBy('category_name')
        ->get();
    $activeCategory = request()->routeIs('shop') ? (int) request('category') : null;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) && $title ? $title.' · ' : '' }}{{ $siteName }}</title>
    <meta name="description" content="{{ $description ?? settings()->localized('tagline') }}">
    <meta name="theme-color" content="#115e59">
    @if ($logo)<link rel="icon" href="{{ asset('storage/'.$logo) }}">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
</head>
<body>
    <div wire:loading.delay.long class="loading-bar"></div>

    <div class="topbar">
        <div class="container">
            <span class="hide-mobile">{{ settings()->localized('tagline') }}</span>
            <div class="row" style="margin-left:auto; gap:14px">
                @if ($phone)
                    <a href="tel:{{ $phone }}" class="row" style="gap:4px"><x-icon name="phone" class="icon-sm" /> {{ bn_digits($phone) }}</a>
                @endif
                <a href="{{ route('track') }}" class="row" style="gap:4px"><x-icon name="truck" class="icon-sm" /> {{ __('Track order') }}</a>
            </div>
        </div>
    </div>

    <header class="site-header">
        <div class="container">
            <a href="{{ route('home') }}" class="brand">
                @if ($logo)
                    <img src="{{ asset('storage/'.$logo) }}" alt="{{ $siteName }}">
                @else
                    <span class="brand-mark">{{ mb_strtoupper(mb_substr($siteName, 0, 1)) }}</span>
                    <span class="brand-name">{{ $siteName }}</span>
                @endif
            </a>

            <form action="{{ route('shop') }}" method="get" class="search">
                <x-icon name="search" />
                <input type="search" name="q" value="{{ request('q') }}" class="input" placeholder="{{ __('Search products, phone models…') }}" aria-label="{{ __('Search') }}">
            </form>

            <div class="header-actions">
                <form method="post" action="{{ route('locale') }}" class="lang-switch">
                    @csrf
                    <button name="locale" value="bn" class="{{ app()->getLocale() === 'bn' ? 'is-on' : '' }}">বাং</button>
                    <button name="locale" value="en" class="{{ app()->getLocale() === 'en' ? 'is-on' : '' }}">EN</button>
                </form>
                <livewire:store.cart-badge />
            </div>
        </div>
        <form action="{{ route('shop') }}" method="get" class="search mobile-search" style="max-width:none">
            <x-icon name="search" style="left:29px; top:calc(50% - 6px)" />
            <input type="search" name="q" value="{{ request('q') }}" class="input" placeholder="{{ __('Search products, phone models…') }}" aria-label="{{ __('Search') }}">
        </form>
        @if ($categories->isNotEmpty())
            <nav class="cat-nav">
                <div class="container">
                    <a href="{{ route('shop') }}" class="chip {{ request()->routeIs('shop') && ! $activeCategory ? 'is-on' : '' }}">{{ __('All products') }}</a>
                    @foreach ($categories as $category)
                        <a href="{{ route('shop', ['category' => $category->category_id]) }}" class="chip {{ $activeCategory === (int) $category->category_id ? 'is-on' : '' }}">
                            {{ app()->getLocale() === 'bn' ? ($category->category_name_bn ?: $category->category_name) : $category->category_name }}
                        </a>
                    @endforeach
                </div>
            </nav>
        @endif
    </header>

    <main>
        {{ $slot }}
    </main>

    <footer class="site-footer">
        <div class="container">
            <div>
                <h4>{{ $siteName }}</h4>
                <p>{{ settings()->localized('tagline') }}</p>
                @if (settings()->localized('address'))
                    <p class="mt-3 row" style="align-items:flex-start"><x-icon name="map-pin" class="icon-sm" style="margin-top:3px" /> {{ settings()->localized('address') }}</p>
                @endif
            </div>
            <div>
                <h4>{{ __('Shop') }}</h4>
                <div class="stack" style="--gap:6px">
                    <p><a href="{{ route('shop') }}">{{ __('All products') }}</a></p>
                    <p><a href="{{ route('cart') }}">{{ __('Cart') }}</a></p>
                    <p><a href="{{ route('track') }}">{{ __('Track order') }}</a></p>
                </div>
            </div>
            <div>
                <h4>{{ __('Contact') }}</h4>
                <div class="stack">
                    @if ($phone)<p><a href="tel:{{ $phone }}">{{ bn_digits($phone) }}</a></p>@endif
                    @if (settings()->get('email'))<p><a href="mailto:{{ settings()->get('email') }}">{{ settings()->get('email') }}</a></p>@endif
                    @if (settings()->get('facebook_url'))<p><a href="{{ settings()->get('facebook_url') }}" target="_blank" rel="noopener" class="row"><x-icon name="facebook" class="icon-sm" /> Facebook</a></p>@endif
                </div>
            </div>
        </div>
        <div class="footer-bottom">© {{ bn_digits(now()->year) }} {{ $siteName }}</div>
    </footer>

    @if ($whatsapp)
        <a class="wa-float" href="https://wa.me/{{ preg_replace('/\D+/', '', str_starts_with($whatsapp, '0') ? '88'.$whatsapp : $whatsapp) }}" target="_blank" rel="noopener" aria-label="WhatsApp">
            <x-icon name="whatsapp" style="width:28px;height:28px" />
        </a>
    @endif

    <div x-data="{ show: false, text: '', timer: null }"
         x-on:added-to-cart.window="text = $event.detail.message; show = true; clearTimeout(timer); timer = setTimeout(() => show = false, 3000)"
         x-show="show" x-transition x-cloak class="toast" role="status">
        <x-icon name="check" class="icon-sm" />
        <span x-text="text"></span>
        <a href="{{ route('cart') }}">{{ __('View cart') }}</a>
    </div>
</body>
</html>
