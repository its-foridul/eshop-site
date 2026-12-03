@php
    $siteName = settings()->localized('site_name');
    $logo = settings()->get('logo');
    $phone = settings()->get('phone');
    $whatsapp = settings()->get('whatsapp');
    $headerColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) settings()->get('header_color')) ? settings()->get('header_color') : '#000000';
    $accentColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) settings()->get('accent_color')) ? settings()->get('accent_color') : '#f26b1d';
    $tree = \App\Models\Category::tree();
    $menu = \App\Models\Category::menu();
    $currentCategory = request()->route('category');
    $currentCategory = $currentCategory instanceof \App\Models\Category ? $currentCategory : null;
    $activeTopId = $currentCategory ? ($currentCategory->parent_id ?? $currentCategory->id) : null;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) && $title ? $title.' · ' : '' }}{{ $siteName }}</title>
    <meta name="description" content="{{ $description ?? settings()->localized('tagline') }}">
    <meta name="theme-color" content="{{ $headerColor }}">
    @if ($logo)<link rel="icon" href="{{ asset('storage/'.$logo) }}">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
    <script src="{{ asset('js/gallery.js') }}?v={{ filemtime(public_path('js/gallery.js')) }}"></script>
    <style>:root { --header-bg: {{ $headerColor }}; --accent: {{ $accentColor }}; --accent-dark: {{ $accentColor }}; }</style>
</head>
<body class="store" x-data="{ drawer: false, search: false }" x-on:keydown.escape.window="drawer = false">
    <div wire:loading.delay.long class="loading-bar"></div>

    <header class="s-header">
        <div class="container">
            <button type="button" class="s-icon-btn" x-on:click="drawer = true" aria-label="{{ __('All categories') }}"><x-icon name="menu" /></button>

            <a href="{{ route('home') }}" class="s-logo">
                @if ($logo)
                    <img src="{{ asset('storage/'.$logo) }}" alt="{{ $siteName }}">
                @else
                    <span class="brand-mark">{{ mb_strtoupper(mb_substr($siteName, 0, 1)) }}</span>
                    <span>{{ $siteName }}</span>
                @endif
            </a>

            <form action="{{ route('shop') }}" method="get" class="s-search" role="search">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search products, phone models…') }}" aria-label="{{ __('Search') }}">
                <button type="submit" aria-label="{{ __('Search') }}"><x-icon name="search" class="icon-sm" /></button>
            </form>

            <div class="s-actions">
                <button type="button" class="s-icon-btn" x-on:click="search = ! search; $nextTick(() => $refs.mobileSearch?.focus())" aria-label="{{ __('Search') }}"><x-icon name="search" /></button>
                @if ($phone)
                    <a href="tel:{{ $phone }}" class="s-act s-act-track">
                        <x-icon name="phone" />
                        <span class="s-act-label"><b>{{ bn_digits($phone) }}</b><span class="sub">{{ __('Call to order') }}</span></span>
                    </a>
                @endif
                <a href="{{ route('track') }}" class="s-act s-act-track">
                    <x-icon name="truck" />
                    <span class="s-act-label"><b>{{ __('Track order') }}</b><span class="sub">{{ __('Where is my order?') }}</span></span>
                </a>
                <livewire:store.cart-badge />
                <form method="post" action="{{ route('locale') }}" class="lang-switch s-act-label" style="border-color:rgba(255,255,255,.3)">
                    @csrf
                    <button name="locale" value="bn" class="{{ app()->getLocale() === 'bn' ? 'is-on' : '' }}" style="{{ app()->getLocale() === 'bn' ? 'background:var(--accent)' : 'background:transparent;color:#fff' }}">বাং</button>
                    <button name="locale" value="en" class="{{ app()->getLocale() === 'en' ? 'is-on' : '' }}" style="{{ app()->getLocale() === 'en' ? 'background:var(--accent)' : 'background:transparent;color:#fff' }}">EN</button>
                </form>
            </div>
        </div>
        <div class="s-mobile-search" :class="{ 'is-open': search }">
            <form action="{{ route('shop') }}" method="get" class="s-search" role="search">
                <input type="search" name="q" value="{{ request('q') }}" x-ref="mobileSearch" placeholder="{{ __('Search products, phone models…') }}" aria-label="{{ __('Search') }}">
                <button type="submit" aria-label="{{ __('Search') }}"><x-icon name="search" class="icon-sm" /></button>
            </form>
        </div>
    </header>

    @if ($menu->isNotEmpty())
        <nav class="s-nav" aria-label="{{ __('Categories') }}">
            <div class="container">
                @foreach ($menu as $main)
                    <div class="s-nav-item {{ $activeTopId === $main->id ? 'is-on' : '' }}">
                        <a href="{{ route('category', $main) }}">{{ $main->label() }}</a>
                        @if ($main->children->isNotEmpty())
                            <div class="s-drop">
                                @foreach ($main->children as $child)
                                    <a href="{{ route('category', $child) }}">{{ $child->label() }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </nav>
    @endif

    {{-- Category drawer (mobile menu) --}}
    <div class="drawer-back" x-show="drawer" x-cloak x-transition.opacity x-on:click="drawer = false"></div>
    <aside class="drawer" x-show="drawer" x-cloak x-trap.noscroll="drawer" aria-label="{{ __('All categories') }}">
        <div class="drawer-head">
            <span>{{ __('All categories') }}</span>
            <button type="button" class="icon-btn" style="background:transparent; border-color:rgba(255,255,255,.3); color:#fff" x-on:click="drawer = false" aria-label="{{ __('Close') }}"><x-icon name="x" /></button>
        </div>
        @include('partials.category-tree', ['tree' => $tree, 'activeId' => $currentCategory?->id])
        <div class="stack" style="padding:12px 14px; border-top:1px solid var(--line)">
            <a href="{{ route('shop') }}" class="btn btn-light btn-block">{{ __('All products') }}</a>
            <a href="{{ route('track') }}" class="btn btn-light btn-block"><x-icon name="truck" class="icon-sm" /> {{ __('Track order') }}</a>
            <form method="post" action="{{ route('locale') }}" class="lang-switch" style="align-self:flex-start">
                @csrf
                <button name="locale" value="bn" class="{{ app()->getLocale() === 'bn' ? 'is-on' : '' }}">বাংলা</button>
                <button name="locale" value="en" class="{{ app()->getLocale() === 'en' ? 'is-on' : '' }}">English</button>
            </form>
        </div>
    </aside>

    <main>
        {{ $slot }}
    </main>

    <footer class="site-footer">
        <div class="container" style="grid-template-columns:repeat(auto-fit, minmax(190px, 1fr))">
            <div>
                <h4>{{ $siteName }}</h4>
                <p>{{ settings()->localized('tagline') }}</p>
                @if (settings()->localized('address'))
                    <p class="mt-3 row" style="align-items:flex-start"><x-icon name="map-pin" class="icon-sm" style="margin-top:3px" /> {{ settings()->localized('address') }}</p>
                @endif
            </div>
            @if ($menu->isNotEmpty())
                <div>
                    <h4>{{ __('Categories') }}</h4>
                    <div class="stack" style="--gap:6px">
                        @foreach ($menu->take(6) as $main)
                            <p><a href="{{ route('category', $main) }}">{{ $main->label() }}</a></p>
                        @endforeach
                    </div>
                </div>
            @endif
            <div>
                <h4>{{ __('Help') }}</h4>
                <div class="stack">
                    <p><a href="{{ route('track') }}">{{ __('Track order') }}</a></p>
                    <p><a href="{{ route('cart') }}">{{ __('Cart') }}</a></p>
                    <p><a href="{{ route('shop') }}">{{ __('All products') }}</a></p>
                </div>
            </div>
            <div>
                <h4>{{ __('Contact') }}</h4>
                <div class="stack">
                    @if ($phone)<p class="row"><x-icon name="phone" class="icon-sm" /> <a href="tel:{{ $phone }}">{{ bn_digits($phone) }}</a></p>@endif
                    @if (settings()->get('email'))<p><a href="mailto:{{ settings()->get('email') }}">{{ settings()->get('email') }}</a></p>@endif
                    @if (settings()->get('facebook_url'))<p><a href="{{ settings()->get('facebook_url') }}" target="_blank" rel="noopener" class="row"><x-icon name="facebook" class="icon-sm" /> Facebook</a></p>@endif
                </div>
            </div>
        </div>
        <div class="footer-bottom">© {{ bn_digits(now()->year) }} {{ $siteName }}</div>
    </footer>

    {{-- Mobile bottom bar --}}
    <nav class="bottom-nav" aria-label="{{ __('Menu') }}">
        <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'is-on' : '' }}"><x-icon name="home" /> {{ __('Home') }}</a>
        <button type="button" x-on:click="drawer = true"><x-icon name="menu" /> {{ __('Categories') }}</button>
        <livewire:store.cart-badge variant="bottom" />
        @if ($phone)
            <a href="tel:{{ $phone }}"><x-icon name="phone" /> {{ __('Call') }}</a>
        @else
            <a href="{{ route('track') }}" class="{{ request()->routeIs('track') ? 'is-on' : '' }}"><x-icon name="truck" /> {{ __('Track order') }}</a>
        @endif
    </nav>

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
