<div class="container" x-data="{ filters: false }" x-on:keydown.escape.window="filters = false">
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
        {{-- Sidebar: categories + filters. On phones it opens as a panel from the "Filter" button. --}}
        <div class="filter-backdrop hide-desktop" x-show="filters" x-cloak x-on:click="filters = false"></div>
        <aside class="list-side" :class="{ 'is-open': filters }" aria-label="{{ __('Filter') }}">
            <div class="filter-sheet-head hide-desktop">
                <b>{{ __('Filter') }}</b>
                @if ($activeCount > 0)
                    <button type="button" class="btn btn-ghost btn-sm" wire:click="clearFilters">{{ __('Clear all') }}</button>
                @endif
                <button type="button" class="icon-btn" x-on:click="filters = false" aria-label="{{ __('Close') }}"><x-icon name="x" /></button>
            </div>

            <div class="filter-sheet-body stack" style="--gap:12px">
                {{-- Price --}}
                <div class="side-box" x-data="{ open: true }">
                    <button type="button" class="side-box-head" :class="{ 'is-closed': ! open }" x-on:click="open = ! open" :aria-expanded="open">
                        <span>{{ __('Price range') }}</span>
                        <x-icon name="chevron-right" class="icon-sm" style="transform:rotate(90deg)" />
                    </button>
                    <div x-show="open" x-collapse class="filter-body">
                        @if ($priceBounds['max'] > $priceBounds['min'])
                            <div class="price-slider" wire:key="price-{{ $priceBounds['min'] }}-{{ $priceBounds['max'] }}"
                                 x-data="{
                                     low: {{ $priceBounds['min'] }}, high: {{ $priceBounds['max'] }},
                                     lo: {{ $priceBounds['min'] }}, hi: {{ $priceBounds['max'] }},
                                     sync() {
                                         this.lo = $wire.minPrice !== '' && ! isNaN($wire.minPrice) ? Math.max(this.low, +$wire.minPrice) : this.low;
                                         this.hi = $wire.maxPrice !== '' && ! isNaN($wire.maxPrice) ? Math.min(this.high, +$wire.maxPrice) : this.high;
                                     },
                                     apply() {
                                         if (this.lo > this.hi) { [this.lo, this.hi] = [this.hi, this.lo]; }
                                         $wire.set('minPrice', this.lo > this.low ? String(this.lo) : '', false);
                                         $wire.set('maxPrice', this.hi < this.high ? String(this.hi) : '');
                                     },
                                 }"
                                 x-init="sync()" x-effect="sync()">
                                <div class="ps-track">
                                    <span class="ps-fill" :style="`left:${(lo - low) / (high - low) * 100}%; right:${100 - (hi - low) / (high - low) * 100}%`"></span>
                                </div>
                                <input type="range" :min="low" :max="high" step="1" x-model.number="lo" x-on:change="apply()" aria-label="{{ __('Min') }}">
                                <input type="range" :min="low" :max="high" step="1" x-model.number="hi" x-on:change="apply()" aria-label="{{ __('Max') }}">
                            </div>
                        @endif
                        <div class="price-inputs mt-2">
                            <input type="number" min="0" wire:model.live.debounce.700ms="minPrice" class="input" placeholder="{{ bn_digits($priceBounds['min']) }}" aria-label="{{ __('Min') }}">
                            <input type="number" min="0" wire:model.live.debounce.700ms="maxPrice" class="input" placeholder="{{ bn_digits($priceBounds['max']) }}" aria-label="{{ __('Max') }}">
                        </div>
                    </div>
                </div>

                {{-- Availability --}}
                <div class="side-box" x-data="{ open: true }">
                    <button type="button" class="side-box-head" :class="{ 'is-closed': ! open }" x-on:click="open = ! open" :aria-expanded="open">
                        <span>{{ __('Availability') }}</span>
                        <x-icon name="chevron-right" class="icon-sm" style="transform:rotate(90deg)" />
                    </button>
                    <div x-show="open" x-collapse class="filter-body filter-checks">
                        <label class="check"><input type="checkbox" wire:model.live="inStock"> {{ __('In stock') }}</label>
                        <label class="check"><input type="checkbox" wire:model.live="sale"> ⚡ {{ __('Flash sale') }}</label>
                    </div>
                </div>

                {{-- Phone model --}}
                <div class="side-box" x-data="{ open: {{ $model !== '' ? 'true' : 'false' }} }">
                    <button type="button" class="side-box-head" :class="{ 'is-closed': ! open }" x-on:click="open = ! open" :aria-expanded="open">
                        <span>📱 {{ __('Your phone model') }}</span>
                        <x-icon name="chevron-right" class="icon-sm" style="transform:rotate(90deg)" />
                    </button>
                    <div x-show="open" x-collapse class="filter-body">
                        <input type="search" wire:model.live.debounce.500ms="model" list="known-models" class="input" style="min-height:38px" placeholder="{{ __('e.g. Redmi Note 13') }}">
                    </div>
                </div>

                {{-- Brand --}}
                @if ($brandOptions->isNotEmpty())
                    <div class="side-box" x-data="{ open: true, all: false }">
                        <button type="button" class="side-box-head" :class="{ 'is-closed': ! open }" x-on:click="open = ! open" :aria-expanded="open">
                            <span>{{ __('Brand') }}</span>
                            <x-icon name="chevron-right" class="icon-sm" style="transform:rotate(90deg)" />
                        </button>
                        <div x-show="open" x-collapse class="filter-body filter-checks">
                            @foreach ($brandOptions as $i => $name)
                                <label class="check" wire:key="brand-{{ md5($name) }}" @if ($i >= 8 && ! in_array($name, $brands, true)) x-show="all" @endif>
                                    <input type="checkbox" wire:model.live="brands" value="{{ $name }}"> {{ $name }}
                                </label>
                            @endforeach
                            @if ($brandOptions->count() > 8)
                                <button type="button" class="filter-more" x-on:click="all = ! all" x-text="all ? @js(__('Show less')) : @js(__('Show all (:count)', ['count' => bn_digits($brandOptions->count())]))"></button>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Product details: RAM, display, colour, … --}}
                @foreach ($specOptions as $name => $values)
                    <div class="side-box" x-data="{ open: true, all: false }" wire:key="spec-group-{{ md5($name) }}">
                        <button type="button" class="side-box-head" :class="{ 'is-closed': ! open }" x-on:click="open = ! open" :aria-expanded="open">
                            <span>{{ $name }}</span>
                            <x-icon name="chevron-right" class="icon-sm" style="transform:rotate(90deg)" />
                        </button>
                        <div x-show="open" x-collapse class="filter-body filter-checks">
                            @foreach ($values as $i => $value)
                                @php $choice = $name.\App\Livewire\Store\Catalog::SPEC_SEPARATOR.$value; @endphp
                                <label class="check" wire:key="spec-{{ md5($choice) }}" @if ($i >= 8 && ! in_array($choice, $spec, true)) x-show="all" @endif>
                                    <input type="checkbox" wire:model.live="spec" value="{{ $choice }}"> {{ $value }}
                                </label>
                            @endforeach
                            @if ($values->count() > 8)
                                <button type="button" class="filter-more" x-on:click="all = ! all" x-text="all ? @js(__('Show less')) : @js(__('Show all (:count)', ['count' => bn_digits($values->count())]))"></button>
                            @endif
                        </div>
                    </div>
                @endforeach

                {{-- Categories --}}
                @if ($tree->isNotEmpty())
                    <div class="side-box" x-data="{ open: {{ $category ? 'false' : 'true' }} }">
                        <button type="button" class="side-box-head" :class="{ 'is-closed': ! open }" x-on:click="open = ! open" :aria-expanded="open">
                            <span>{{ __('Categories') }}</span>
                            <x-icon name="chevron-right" class="icon-sm" style="transform:rotate(90deg)" />
                        </button>
                        <div x-show="open" x-collapse>
                            @include('partials.category-tree', ['tree' => $tree, 'activeId' => $category?->id])
                        </div>
                    </div>
                @endif
            </div>

            <div class="filter-sheet-foot hide-desktop">
                <button type="button" class="btn btn-block" x-on:click="filters = false">
                    {{ __('Show :count products', ['count' => bn_digits($products->total())]) }}
                </button>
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
                    <button type="button" class="btn btn-light btn-sm hide-desktop filter-open" x-on:click="filters = true"><x-icon name="list" class="icon-sm" /> {{ __('Filter') }}@if ($activeCount > 0)<span class="filter-count">{{ bn_digits($activeCount) }}</span>@endif</button>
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

            {{-- What is filtered now, each with a ✕ to take it off --}}
            @if ($activeCount > 0)
                <div class="filter-chips">
                    @if ($minPrice !== '' || $maxPrice !== '')
                        <button type="button" class="filter-chip" wire:click="clearPrice">৳ {{ bn_digits($minPrice !== '' ? $minPrice : $priceBounds['min']) }} – {{ bn_digits($maxPrice !== '' ? $maxPrice : $priceBounds['max']) }} <span aria-hidden="true">✕</span></button>
                    @endif
                    @if ($inStock)
                        <button type="button" class="filter-chip" wire:click="$set('inStock', false)">{{ __('In stock') }} <span aria-hidden="true">✕</span></button>
                    @endif
                    @if ($sale)
                        <button type="button" class="filter-chip" wire:click="$set('sale', false)">⚡ {{ __('Flash sale') }} <span aria-hidden="true">✕</span></button>
                    @endif
                    @foreach ($brands as $name)
                        <button type="button" class="filter-chip" wire:click="removeBrand(@js($name))">{{ $name }} <span aria-hidden="true">✕</span></button>
                    @endforeach
                    @foreach ($selectedSpecs as $name => $values)
                        @foreach ($values as $value)
                            <button type="button" class="filter-chip" wire:click="removeSpec(@js($name.\App\Livewire\Store\Catalog::SPEC_SEPARATOR.$value))">{{ $name }}: {{ $value }} <span aria-hidden="true">✕</span></button>
                        @endforeach
                    @endforeach
                    <button type="button" class="btn btn-ghost btn-sm" wire:click="clearFilters">{{ __('Clear all') }}</button>
                </div>
            @endif

            @php
                $filterTargets = 'search, sort, inStock, minPrice, maxPrice, perPage, model, brands, spec, sale, clearFilters, clearPrice, removeBrand, removeSpec, gotoPage, nextPage, previousPage';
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
