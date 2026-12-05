@php
    $siteName = settings()->localized('site_name');
    $menuLogo = settings()->get('admin_menu_logo');
    $uploadedLogo = settings()->get('logo');
    $me = auth()->user();
    $newOrders = $me->canUse('orders') ? \App\Models\Order::query()->where('status', \App\Enums\OrderStatus::Pending)->count() : null;
    // [route, icon, label, badge, area the user needs (null = everyone)]
    $nav = array_filter([
        ['admin.dashboard', 'home', __('Dashboard'), null, null],
        ['admin.orders', 'list', __('Orders'), $newOrders, 'orders'],
        ['admin.follow-ups', 'phone', __('Follow-ups'), $me->canUse('orders') ? (\App\Livewire\Admin\FollowUps::openDraftCount() + \App\Models\StockAlert::query()->whereNull('notified_at')->whereNotNull('back_in_stock_at')->count()) : null, 'orders'],
        ['admin.products', 'box', __('Products'), null, 'products'],
        ['admin.categories', 'list', __('Categories'), null, 'categories'],
        ['admin.design', 'image', __('Arrange website'), null, 'design'],
        ['admin.offers', 'star', __('Offers & reviews'), $me->canUse('marketing') ? \App\Models\Review::query()->where('is_approved', false)->count() : null, 'marketing'],
        ['admin.reports', 'cash', __('Sales report'), null, 'sales'],
        ['admin.settings', 'settings', __('Settings'), null, 'settings'],
        ['admin.staff', 'shield', __('Staff & access'), null, 'staff'],
    ], fn ($item) => $item[4] === null || $me->canUse($item[4]));
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ isset($title) && $title ? $title.' · ' : '' }}{{ __('Admin') }} · {{ $siteName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Poppins:wght@800&display=swap" rel="stylesheet">
    @include('partials.theme')
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
</head>
<body>
    <div wire:loading.delay.long class="loading-bar"></div>
    <div class="admin" x-data="{ menu: false }">
        <div class="overlay" x-show="menu" x-cloak x-on:click="menu = false"></div>
        <aside class="sidebar" :class="{ 'is-open': menu }">
            <a href="{{ route('admin.dashboard') }}" class="brand">
                @if ($menuLogo === 'ostad')
                    <x-ostad-logo size="sm" class="ostad-on-dark" />
                @elseif ($menuLogo === 'upload' && $uploadedLogo)
                    <img src="{{ asset('storage/'.$uploadedLogo) }}" alt="{{ $siteName }}" class="brand-logo">
                @else
                    <span class="brand-mark" style="width:34px;height:34px;font-size:14px">{{ mb_strtoupper(mb_substr($siteName, 0, 1)) }}</span>
                    <span>{{ $siteName }}</span>
                @endif
            </a>
            <nav class="side-nav">
                @foreach ($nav as [$route, $icon, $label, $count, $area])
                    <a href="{{ route($route) }}" class="{{ request()->routeIs($route) || request()->routeIs($route.'.*') ? 'is-on' : '' }}">
                        <x-icon :name="$icon" class="icon-sm" /> {{ $label }}
                        @if ($count)<span class="count">{{ bn_digits($count) }}</span>@endif
                    </a>
                @endforeach
                <a href="{{ route('home') }}" target="_blank"><x-icon name="external" class="icon-sm" /> {{ __('View website') }}</a>
            </nav>
            <div class="sidebar-foot">
                <a href="{{ route('admin.account') }}" class="bold" style="color:#fff; display:block" title="{{ __('My account') }}">{{ $me->name }} <x-icon name="edit" class="icon-sm" style="width:13px;height:13px; opacity:.7" /></a>
                <p class="tiny" style="opacity:.7">{{ $me->isOwner() ? __('Owner') : __('Staff') }}</p>
                <div class="row-between mt-2">
                    <form method="post" action="{{ route('locale') }}" class="lang-switch" style="border-color:rgba(255,255,255,.2)">
                        @csrf
                        <button name="locale" value="bn" class="{{ app()->getLocale() === 'bn' ? 'is-on' : '' }}">বাং</button>
                        <button name="locale" value="en" class="{{ app()->getLocale() === 'en' ? 'is-on' : '' }}">EN</button>
                    </form>
                    <form method="post" action="{{ route('admin.logout') }}">
                        @csrf
                        <button class="btn btn-sm btn-ghost" style="color:#cbd5e1"><x-icon name="logout" class="icon-sm" /> {{ __('Log out') }}</button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="admin-main">
            <header class="admin-top">
                <button type="button" class="icon-btn menu-btn" x-on:click="menu = true" aria-label="{{ __('Menu') }}"><x-icon name="menu" /></button>
                <h1>{{ $title ?? '' }}</h1>
                @include('partials.theme-button', ['class' => 'icon-btn'])
                @if ($me->canUse('orders'))<span style="margin-left:auto"><livewire:admin.new-order-alert /></span>@endif
            </header>
            <div class="admin-content">
                @if (session('ok'))
                    <div class="alert alert-ok mb-4"><x-icon name="check" class="icon-sm" /> {{ session('ok') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-err mb-4"><x-icon name="alert" class="icon-sm" /> {{ session('error') }}</div>
                @endif
                {{ $slot }}
            </div>
        </div>
    </div>
</body>
</html>
