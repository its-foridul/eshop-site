<div class="container">
    <nav class="breadcrumb" aria-label="{{ __('Breadcrumb') }}">
        <a href="{{ route('home') }}">{{ __('Home') }}</a> <span>/</span>
        @if ($category)
            @if ($category->parent)
                <a href="{{ route('category', $category->parent) }}">{{ $category->parent->label() }}</a> <span>/</span>
            @endif
            <span>{{ $category->label() }}</span>
        @else
            <span>{{ $heading }}</span>
        @endif
    </nav>

    <div class="list-layout">
        {{-- Sidebar: categories + filters --}}
        <aside class="list-side">
            @if ($tree->isNotEmpty())
                <div class="side-box" x-data="{ open: true }">
                    <button type="button" class="side-box-head" :class="{ 'is-closed': ! open }" x-on:click="open = ! open" :aria-expanded="open">
                        <span>{{ __('Categories') }}</span>
                        <x-icon name="chevron-right" class="icon-sm" style="transform:rotate(90deg)" />
                    </button>
                    <div x-show="open" x-collapse>
                        @include('partials.category-tree', ['tree' => $tree, 'activeId' => $category?->id])
                    </div>
                </div>
            @endif

            <div class="side-box" x-data="{ open: true }">
                <button type="button" class="side-box-head" :class="{ 'is-closed': ! open }" x-on:click="open = ! open" :aria-expanded="open">
                    <span>{{ __('Filter') }}</span>
                    <x-icon name="chevron-right" class="icon-sm" style="transform:rotate(90deg)" />
                </button>
                <div x-show="open" x-collapse class="filter-body stack">
                    <label class="field">
                        <span class="label">{{ __('Your phone model') }}</span>
                        <input type="search" wire:model.live.debounce.500ms="model" list="known-models" class="input" style="min-height:38px" placeholder="{{ __('e.g. Redmi Note 13') }}">
                    </label>
                    @if ($brands->isNotEmpty())
                        <label class="field">
                            <span class="label">{{ __('Brand') }}</span>
                            <select wire:model.live="brand" class="select" style="min-height:38px">
                                <option value="">{{ __('All brands') }}</option>
                                @foreach ($brands as $item)
                                    <option value="{{ $item->slug }}">{{ $item->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                    <div>
                        <p class="label">{{ __('Price range') }} (৳)</p>
                        <div class="price-inputs">
                            <input type="number" min="0" wire:model.live.debounce.600ms="minPrice" class="input" placeholder="{{ __('Min') }}" aria-label="{{ __('Min') }}">
                            <input type="number" min="0" wire:model.live.debounce.600ms="maxPrice" class="input" placeholder="{{ __('Max') }}" aria-label="{{ __('Max') }}">
                        </div>
                    </div>
                    <label class="check"><input type="checkbox" wire:model.live="inStock"> {{ __('In stock only') }}</label>
                    @if ($inStock || $minPrice !== '' || $maxPrice !== '' || $model !== '' || $brand !== '')
                        <button type="button" class="btn btn-light btn-sm" wire:click="clearFilters">{{ __('Clear filters') }}</button>
                    @endif
                </div>
            </div>
        </aside>

        <div>
            <datalist id="known-models">
                @foreach ($knownModels as $known)
                    <option value="{{ $known }}">
                @endforeach
            </datalist>

            <div class="page-head">
                <h1>{{ $heading }}</h1>
                @if ($model !== '')
                    <p class="muted small mt-1">{{ __('Products that fit :model. Not sure? Ask us on WhatsApp.', ['model' => $model]) }}
                        <button type="button" class="btn btn-ghost btn-sm" wire:click="$set('model', '')">✕ {{ __('Clear') }}</button></p>
                @endif
                {{-- Phone model search on small screens (the sidebar is hidden there) --}}
                <div class="hide-desktop mt-2">
                    <input type="search" wire:model.live.debounce.500ms="model" list="known-models" class="input" style="min-height:40px" placeholder="📱 {{ __('Your phone model, e.g. Redmi Note 13') }}">
                </div>
                @if ($subCategories->isNotEmpty())
                    <div class="sub-chips">
                        @foreach ($subCategories as $sub)
                            <a href="{{ route('category', $sub) }}" class="chip">{{ $sub->label() }}</a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="toolbar">
                <span class="muted small">
                    @if ($products->total() > 0)
                        {{ __('Showing :from–:to of :total', ['from' => bn_digits($products->firstItem()), 'to' => bn_digits($products->lastItem()), 'total' => bn_digits($products->total())]) }}
                    @else
                        {{ __(':count products', ['count' => bn_digits(0)]) }}
                    @endif
                </span>
                <div class="row wrap">
                    <button type="button" class="btn btn-light btn-sm hide-desktop" x-on:click="drawer = true"><x-icon name="menu" class="icon-sm" /> {{ __('Categories') }}</button>
                    <label class="hide-desktop" style="color:inherit"><input type="checkbox" wire:model.live="inStock" style="accent-color:var(--brand)"> {{ __('In stock') }}</label>
                    <label>{{ __('Sort') }}
                        <select wire:model.live="sort" class="select">
                            <option value="new">{{ __('Default') }}</option>
                            <option value="price_low">{{ __('Price: low to high') }}</option>
                            <option value="price_high">{{ __('Price: high to low') }}</option>
                            <option value="name">{{ __('Name (A-Z)') }}</option>
                        </select>
                    </label>
                    <label class="hide-mobile">{{ __('Show') }}
                        <select wire:model.live="perPage" class="select">
                            <option value="24">{{ bn_digits(24) }}</option>
                            <option value="48">{{ bn_digits(48) }}</option>
                            <option value="96">{{ bn_digits(96) }}</option>
                        </select>
                    </label>
                </div>
            </div>

            @php
                $filterTargets = 'search, sort, inStock, minPrice, maxPrice, perPage, model, brand, clearFilters, gotoPage, nextPage, previousPage';
            @endphp

            {{-- Grey placeholders while the list reloads after a filter change --}}
            <div class="grid-products" wire:loading.grid wire:target="{{ $filterTargets }}" style="display:none">
                @for ($i = 0; $i < 8; $i++)
                    <div class="skeleton-card" aria-hidden="true"><div class="sk-img"></div><div class="sk-line"></div><div class="sk-line short"></div></div>
                @endfor
            </div>

            <div wire:loading.remove wire:target="{{ $filterTargets }}">
                @if ($products->isEmpty())
                    <div class="card empty">
                        <x-icon name="search" />
                        <p class="bold">{{ __('No products found.') }}</p>
                        <p class="muted mt-1">{{ __('Try another word or phone model.') }}</p>
                        <a href="{{ route('shop') }}" class="btn btn-light mt-4">{{ __('See all products') }}</a>
                    </div>
                @else
                    <div class="grid-products">
                        @foreach ($products as $product)
                            @include('partials.product-card', ['product' => $product])
                        @endforeach
                    </div>
                    @include('partials.pager', ['paginator' => $products])
                @endif
            </div>
        </div>
    </div>
</div>
