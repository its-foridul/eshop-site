<div class="stack" style="--gap:14px">
    <div class="row-between wrap">
        <div class="search" style="max-width:360px">
            <x-icon name="search" />
            <input type="search" wire:model.live.debounce.400ms="search" class="input" placeholder="{{ __('Search website products') }}">
        </div>
        <div class="row wrap">
            <button type="button" class="btn btn-light" wire:click="syncAll" wire:loading.attr="disabled" wire:target="syncAll">
                <x-icon name="refresh" class="icon-sm" /> {{ __('Update price & stock') }}
            </button>
            <button type="button" class="btn" wire:click="openPicker"><x-icon name="plus" class="icon-sm" /> {{ __('Add from shop') }}</button>
        </div>
    </div>

    @if ($syncMessage)
        <div class="alert alert-info">{{ $syncMessage }}</div>
    @endif

    @if ($categories->isEmpty())
        <div class="alert alert-warn"><x-icon name="alert" class="icon-sm" /> <span>{{ __('Make the website categories first, so you can put products in them.') }} <a href="{{ route('admin.categories') }}" class="bold">{{ __('Categories') }} →</a></span></div>
    @endif

    <div class="row-between wrap" style="align-items:flex-end">
        <div class="tabs" style="margin-bottom:0">
            @foreach (['' => __('All'), 'featured' => __('Featured'), 'no_category' => __('No category'), 'no_photo' => __('No photo'), 'out' => __('Out of stock'), 'hidden' => __('Hidden')] as $value => $label)
                <button type="button" wire:click="$set('filter', '{{ $value }}')" class="{{ $filter === $value ? 'is-on' : '' }}">{{ $label }}</button>
            @endforeach
        </div>
        <select wire:model.live="categoryFilter" class="select" style="width:auto; min-height:38px" aria-label="{{ __('Category') }}">
            <option value="">{{ __('All categories') }}</option>
            @include('partials.category-options', ['categories' => $categories])
        </select>
    </div>

    <div class="card">
        @if ($products->isEmpty())
            <div class="empty">
                <x-icon name="box" />
                <p class="bold">{{ __('No products on the website yet.') }}</p>
                <p class="muted mt-1">{{ __('Press “Add from shop” and tick the products you want to sell online.') }}</p>
                <button type="button" class="btn mt-4" wire:click="openPicker"><x-icon name="plus" class="icon-sm" /> {{ __('Add from shop') }}</button>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Product') }}</th>
                            <th class="right">{{ __('Price') }}</th>
                            <th class="right">{{ __('Stock') }}</th>
                            <th class="center">{{ __('On website') }}</th>
                            <th class="center hide-mobile">{{ __('Featured') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $p)
                            <tr wire:key="pr-{{ $p->id }}">
                                <td>
                                    <a href="{{ route('admin.products.edit', $p->id) }}" class="row">
                                        <span class="thumb-sm">@if ($p->imageUrl())<img src="{{ $p->imageUrl() }}" alt="">@else<x-icon name="image" class="icon-sm" style="color:#9ca3af" />@endif</span>
                                        <span>
                                            <span class="bold">{{ $p->displayName() }}</span>
                                            <span class="muted tiny" style="display:block">{{ $p->sku }}@if ($p->categoryLabel()) · {{ $p->categoryLabel() }}@endif</span>
                                            @unless ($p->site_category_id)<span class="badge badge-red">{{ __('No category') }}</span>@endunless
                                            @unless ($p->mainImage)<span class="badge badge-amber">{{ __('No photo') }}</span>@endunless
                                            @unless ($p->in_shop)<span class="badge badge-red">{{ __('Removed in shop') }}</span>@endunless
                                        </span>
                                    </a>
                                </td>
                                <td class="right nowrap">
                                    {{ money($p->price()) }}
                                    @if ($p->online_price !== null)<div class="muted tiny">{{ __('Shop') }}: {{ money($p->shop_price) }}</div>@endif
                                </td>
                                <td class="right">
                                    <span class="{{ $p->inStock() ? '' : 'stock-out' }}">{{ bn_digits(rtrim(rtrim(number_format((float) $p->stock, 3, '.', ''), '0'), '.')) }}</span>
                                </td>
                                <td class="center">
                                    <button type="button" class="icon-btn" wire:click="toggleVisible({{ $p->id }})" title="{{ $p->is_visible ? __('Showing – click to hide') : __('Hidden – click to show') }}" style="{{ $p->is_visible ? 'color:var(--ok)' : 'color:var(--muted)' }}">
                                        <x-icon :name="$p->is_visible ? 'eye' : 'eye-off'" class="icon-sm" />
                                    </button>
                                </td>
                                <td class="center hide-mobile">
                                    <button type="button" class="icon-btn" wire:click="toggleFeatured({{ $p->id }})" style="{{ $p->is_featured ? 'color:var(--accent); background:var(--warn-soft)' : 'color:var(--muted)' }}">
                                        <x-icon name="star" class="icon-sm" />
                                    </button>
                                </td>
                                <td class="right"><a href="{{ route('admin.products.edit', $p->id) }}" class="btn btn-sm btn-light"><x-icon name="edit" class="icon-sm" /> {{ __('Edit') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    @include('partials.pager', ['paginator' => $products])

    {{-- Picker: products from the shop software --}}
    @if ($picking)
        <div class="modal-back" wire:keydown.escape.window="$set('picking', false)">
            <div class="modal">
                <div class="card-head">
                    <div>
                        <h2 class="card-title">{{ __('Add products from the shop') }}</h2>
                        <p class="muted small">{{ __('Tick the products you want to sell on the website.') }}</p>
                    </div>
                    <button type="button" class="icon-btn" wire:click="$set('picking', false)" aria-label="{{ __('Close') }}"><x-icon name="x" /></button>
                </div>
                <div class="card-body stack">
                    <div class="search" style="max-width:none">
                        <x-icon name="search" />
                        <input type="search" wire:model.live.debounce.400ms="shopSearch" class="input" placeholder="{{ __('Name, code, barcode or phone model') }}" autofocus>
                    </div>

                    @if ($shopError)
                        <div class="alert alert-err"><x-icon name="alert" class="icon-sm" /> {{ $shopError }}</div>
                    @elseif (empty($shopRows))
                        <div class="empty" style="padding:24px"><p class="muted">{{ __('No products found in the shop.') }}</p></div>
                    @else
                        <div class="table-wrap" style="max-height:52vh; overflow-y:auto; border:1px solid var(--line); border-radius:10px">
                            <table class="table">
                                <thead><tr><th style="width:40px"></th><th>{{ __('Product') }}</th><th class="right">{{ __('Price') }}</th><th class="right">{{ __('Stock') }}</th></tr></thead>
                                <tbody>
                                    @foreach ($shopRows as $row)
                                        @php($already = in_array((int) $row['id'], $onSite, true))
                                        <tr wire:key="shop-{{ $row['id'] }}" style="{{ $already ? 'opacity:.55' : '' }}">
                                            <td>
                                                @if ($already)
                                                    <span class="badge badge-green" title="{{ __('Already on website') }}">✓</span>
                                                @else
                                                    <input type="checkbox" wire:model.live="selected" value="{{ $row['id'] }}" style="width:18px;height:18px;accent-color:var(--brand)">
                                                @endif
                                            </td>
                                            <td>
                                                <label class="row" style="cursor:pointer">
                                                    <span class="thumb-sm">@if ($row['image_url'])<img src="{{ $row['image_url'] }}" alt="">@else<x-icon name="image" class="icon-sm" style="color:#9ca3af" />@endif</span>
                                                    <span>
                                                        <span class="bold">{{ $row['name'] }}</span>
                                                        <span class="muted tiny" style="display:block">{{ $row['sku'] }} · {{ $row['category']['name'] ?? '' }}@if ($row['brand']) · {{ $row['brand'] }}@endif</span>
                                                        @if ($already)<span class="tiny stock-ok">{{ __('Already on website') }}</span>@endif
                                                    </span>
                                                </label>
                                            </td>
                                            <td class="right nowrap">{{ money($row['price']) }}</td>
                                            <td class="right {{ $row['stock'] < 1 ? 'stock-out' : '' }}">{{ bn_digits($row['stock'] + 0) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if (($shopMeta['last_page'] ?? 1) > 1)
                            <div class="row-between">
                                <button type="button" class="btn btn-sm btn-light" wire:click="shopGoto({{ $shopPage - 1 }})" @disabled($shopPage <= 1)><x-icon name="chevron-left" class="icon-sm" /> {{ __('Previous') }}</button>
                                <span class="muted small">{{ __('Page :page of :last', ['page' => bn_digits($shopPage), 'last' => bn_digits($shopMeta['last_page'])]) }}</span>
                                <button type="button" class="btn btn-sm btn-light" wire:click="shopGoto({{ $shopPage + 1 }})" @disabled($shopPage >= ($shopMeta['last_page'] ?? 1))>{{ __('Next') }} <x-icon name="chevron-right" class="icon-sm" /></button>
                            </div>
                        @endif
                    @endif
                </div>
                <div class="card-body stack" style="border-top:1px solid var(--line)">
                    <label class="field">
                        <span class="label">{{ __('Put the ticked products in this website category') }} *</span>
                        <select wire:model="addCategoryId" class="select @error('addCategoryId') is-invalid @enderror">
                            <option value="">— {{ __('Choose a category') }} —</option>
                            @include('partials.category-options', ['categories' => $categories])
                        </select>
                        @error('addCategoryId')<p class="error">{{ $message }}</p>@enderror
                        @if ($categories->isEmpty())
                            <p class="hint"><a href="{{ route('admin.categories') }}" class="bold">{{ __('Make categories first') }} →</a></p>
                        @endif
                    </label>
                    <div class="row-between">
                        <span class="muted">{{ __(':count selected', ['count' => bn_digits(count($selected))]) }}</span>
                        <button type="button" class="btn" wire:click="addSelected" @disabled(count($selected) === 0) wire:loading.attr="disabled">
                            <x-icon name="plus" class="icon-sm" /> {{ __('Add to website') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
