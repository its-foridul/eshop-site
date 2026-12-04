{{--
    "Ostad" logo: orange badge with a shopping bag + phone, and the word mark.
    <x-ostad-logo />            full size (login page)
    <x-ostad-logo size="sm" />  smaller
--}}
@props(['size' => 'lg'])
@php
    $badge = $size === 'sm' ? 40 : 64;
@endphp
<div {{ $attributes->merge(['class' => 'ostad-logo ostad-logo-'.$size]) }} aria-label="Ostad">
    <svg class="ostad-badge" width="{{ $badge }}" height="{{ $badge }}" viewBox="0 0 64 64" aria-hidden="true">
        <defs>
            <linearGradient id="ostad-bg" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#fbbf24"/>
                <stop offset=".55" stop-color="#f26b1d"/>
                <stop offset="1" stop-color="#e4400b"/>
            </linearGradient>
        </defs>
        <rect width="64" height="64" rx="18" fill="url(#ostad-bg)"/>
        <rect x="1.5" y="1.5" width="61" height="61" rx="16.5" fill="none" stroke="#fff" stroke-opacity=".25"/>
        {{-- shopping bag --}}
        <path d="M17 24h30l-2.5 26a3 3 0 0 1-3 2.7H22.5a3 3 0 0 1-3-2.7z" fill="#fff"/>
        <path d="M25 26v-5a7 7 0 0 1 14 0v5" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round"/>
        {{-- phone inside the bag --}}
        <rect x="27" y="30" width="10" height="17" rx="2.2" fill="#f26b1d"/>
        <rect x="28.6" y="32" width="6.8" height="11.5" rx="1" fill="#fff" fill-opacity=".9"/>
        <circle cx="32" cy="45.2" r=".9" fill="#fff"/>
    </svg>
    <span class="ostad-word">
        <span class="ostad-name">Ostad</span>
        <span class="ostad-sub">Enterprise</span>
    </span>
</div>
