@php
    $siteName = settings()->localized('site_name');
    $phone = settings()->get('phone');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('No internet') }} · {{ $siteName }}</title>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body class="offline-page">
    <main class="offline-box">
        <img src="{{ settings()->get('app_icon_small') ? asset('storage/'.settings()->get('app_icon_small')) : asset('icons/icon-192.png') }}" alt="" width="88" height="88">
        <h1>{{ __('No internet') }}</h1>
        <p class="muted">{{ __('Your phone is not connected. Check the internet and try again.') }}</p>
        <button type="button" class="btn btn-accent" onclick="location.reload()">{{ __('Try again') }}</button>
        @if ($phone)<p class="small">{{ __('To order by phone, call :phone', ['phone' => $phone]) }}</p>@endif
    </main>
</body>
</html>
