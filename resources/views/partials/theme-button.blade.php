<button type="button" class="{{ $class ?? 's-icon-btn' }} theme-btn" onclick="toggleTheme()" aria-label="{{ __('Light or dark look') }}" title="{{ __('Light or dark look') }}">
    <x-icon name="moon" class="icon icon-moon" />
    <x-icon name="sun" class="icon icon-sun" />
</button>
