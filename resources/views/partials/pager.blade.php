@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $pages = collect(range(max(1, $current - 2), min($last, $current + 2)));
    @endphp
    <nav class="pager" aria-label="{{ __('Pages') }}">
        <button type="button" wire:click="previousPage" @disabled($paginator->onFirstPage()) aria-label="{{ __('Previous') }}"><x-icon name="chevron-left" class="icon-sm" /></button>
        @if ($pages->first() > 1)
            <button type="button" wire:click="gotoPage(1)">{{ bn_digits(1) }}</button>
            @if ($pages->first() > 2)<span>…</span>@endif
        @endif
        @foreach ($pages as $page)
            <button type="button" wire:click="gotoPage({{ $page }})" class="{{ $page === $current ? 'is-on' : '' }}">{{ bn_digits($page) }}</button>
        @endforeach
        @if ($pages->last() < $last)
            @if ($pages->last() < $last - 1)<span>…</span>@endif
            <button type="button" wire:click="gotoPage({{ $last }})">{{ bn_digits($last) }}</button>
        @endif
        <button type="button" wire:click="nextPage" @disabled(! $paginator->hasMorePages()) aria-label="{{ __('Next') }}"><x-icon name="chevron-right" class="icon-sm" /></button>
    </nav>
@endif
