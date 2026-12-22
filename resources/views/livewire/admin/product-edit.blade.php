@php($p = $product)
<div class="stack" style="--gap:16px">
    <div class="row-between wrap">
        <a href="{{ route('admin.products') }}" class="btn btn-ghost btn-sm"><x-icon name="arrow-left" class="icon-sm" /> {{ __('All products') }}</a>
        @if ($p->is_visible && $p->in_shop)
            <a href="{{ route('product', $p) }}" target="_blank" class="btn btn-light btn-sm"><x-icon name="external" class="icon-sm" /> {{ __('View on website') }}</a>
        @endif
    </div>

    <div class="cart-layout" style="margin-top:0">
        <div class="stack" style="--gap:16px">
            {{-- Photos --}}
            <section class="card">
                <div class="card-head">
                    <h2 class="card-title">{{ __('Website photos') }}</h2>
                    <span class="muted small">{{ __('First photo is the main one') }}</span>
                </div>
                <div class="card-body stack">
                    <div class="photo-grid">
                        @foreach ($p->images as $i => $image)
                            <div class="photo" wire:key="img-{{ $image->id }}">
                                <img src="{{ $image->url() }}" alt="">
                                @if ($i === 0)<span class="badge badge-brand main-tag">{{ __('Main') }}</span>@endif
                                <div class="photo-tools">
                                    <span class="row" style="gap:4px">
                                        @if ($i > 0)
                                            <button type="button" wire:click="move({{ $image->id }}, -1)" title="{{ __('Move left') }}"><x-icon name="chevron-left" class="icon-sm" /></button>
                                        @endif
                                        @if ($i < $p->images->count() - 1)
                                            <button type="button" wire:click="move({{ $image->id }}, 1)" title="{{ __('Move right') }}"><x-icon name="chevron-right" class="icon-sm" /></button>
                                        @endif
                                        @if ($i > 0)
                                            <button type="button" wire:click="makeMain({{ $image->id }})" title="{{ __('Make main photo') }}"><x-icon name="star" class="icon-sm" /></button>
                                        @endif
                                    </span>
                                    <button type="button" wire:click="deleteImage({{ $image->id }})" wire:confirm="{{ __('Delete this photo?') }}" title="{{ __('Delete') }}" style="color:var(--danger)"><x-icon name="trash" class="icon-sm" /></button>
                                </div>
                            </div>
                        @endforeach
                        <label class="dropzone photo" style="display:grid; place-items:center; aspect-ratio:1/1">
                            <input type="file" wire:model="photos" multiple accept="image/*" class="sr-only">
                            <span wire:loading.remove wire:target="photos"><x-icon name="plus" style="margin:0 auto" /><br><span class="small">{{ __('Add photos') }}</span></span>
                            <span wire:loading wire:target="photos" class="small">{{ __('Uploading…') }}</span>
                        </label>
                    </div>
                    @error('photos.*')<p class="error">{{ $message }}</p>@enderror
                    @if ($p->images->isEmpty() && $p->shop_image_url)
                        <p class="hint">{{ __('No website photo yet, so the photo from the shop software is shown.') }}</p>
                    @endif
                </div>
            </section>

            {{-- Text --}}
            <form wire:submit="save" class="card" id="product-form">
                <div class="card-head"><h2 class="card-title">{{ __('Name and details for the website') }}</h2></div>
                <div class="card-body form-grid cols-2">
                    <label class="field span-2">
                        <span class="label">{{ __('Website category') }} *</span>
                        <select wire:model="site_category_id" class="select @error('site_category_id') is-invalid @enderror">
                            <option value="">— {{ __('Choose a category') }} —</option>
                            @include('partials.category-options', ['categories' => $categories])
                        </select>
                        @error('site_category_id')<p class="error">{{ $message }}</p>@enderror
                        @if ($categories->isEmpty())
                            <p class="hint"><a href="{{ route('admin.categories') }}" class="bold">{{ __('Make categories first') }} →</a></p>
                        @endif
                    </label>
                    <label class="field">
                        <span class="label">{{ __('Name (English)') }}</span>
                        <input type="text" wire:model="name" class="input" placeholder="{{ $p->shop_name }}">
                        <p class="hint">{{ __('Leave empty to use the shop name.') }}</p>
                    </label>
                    <label class="field">
                        <span class="label">{{ __('Name (Bangla)') }}</span>
                        <input type="text" wire:model="name_bn" class="input">
                    </label>
                    <label class="field">
                        <span class="label">{{ __('Details (English)') }}</span>
                        <textarea wire:model="description" class="textarea" rows="6" placeholder="{{ __('Features, size, colour, what is in the box…') }}"></textarea>
                    </label>
                    <label class="field">
                        <span class="label">{{ __('Details (Bangla)') }}</span>
                        <textarea wire:model="description_bn" class="textarea" rows="6"></textarea>
                    </label>
                    <label class="field span-2">
                        <span class="label">📱 {{ __('Phone models it fits (for the website)') }}</span>
                        <input type="text" wire:model="extra_models" class="input" placeholder="Redmi Note 13, Redmi Note 13 Pro, POCO X6">
                        <p class="hint">
                            {{ __('Separate with commas. Customers find this product by typing their phone model.') }}
                            @if ($p->compatible_models)<br>{{ __('From the shop software:') }} <b>{{ $p->compatible_models }}</b>@endif
                        </p>
                    </label>
                </div>
                <div class="card-head" style="border-top:1px solid var(--line)"><h2 class="card-title">{{ __('Price') }}</h2></div>
                <div class="card-body form-grid cols-2">
                    <label class="field">
                        <span class="label">{{ __('Online price') }} (৳)</span>
                        <input type="number" step="0.01" min="0" wire:model="online_price" class="input @error('online_price') is-invalid @enderror" placeholder="{{ (float) $p->shop_price }}">
                        <p class="hint">{{ __('Empty = same as shop price (:price).', ['price' => money($p->shop_price)]) }}</p>
                        @error('online_price')<p class="error">{{ $message }}</p>@enderror
                    </label>
                    <label class="field">
                        <span class="label">{{ __('Old price (crossed out)') }} (৳)</span>
                        <input type="number" step="0.01" min="0" wire:model="compare_price" class="input @error('compare_price') is-invalid @enderror">
                        <p class="hint">{{ __('Optional. Shows a discount badge when higher than the price.') }}</p>
                        @error('compare_price')<p class="error">{{ $message }}</p>@enderror
                    </label>
                </div>
                <div class="card-head" style="border-top:1px solid var(--line)">
                    <h2 class="card-title">⚡ {{ __('Flash sale') }}</h2>
                    @if ($p->isOnSale())<span class="badge badge-green">{{ __('Running now') }}</span>@endif
                </div>
                <div class="card-body form-grid cols-2">
                    <label class="field span-2">
                        <span class="label">{{ __('Flash sale price') }} (৳)</span>
                        <input type="number" step="0.01" min="0" wire:model="sale_price" class="input @error('sale_price') is-invalid @enderror" style="max-width:220px">
                        <p class="hint">{{ __('Empty = no flash sale. While it runs, this price is used and a countdown shows.') }}</p>
                        @error('sale_price')<p class="error">{{ $message }}</p>@enderror
                    </label>
                    <label class="field">
                        <span class="label">{{ __('Sale starts') }}</span>
                        <input type="datetime-local" wire:model="sale_starts_at" class="input">
                        <p class="hint">{{ __('Empty = starts now.') }}</p>
                    </label>
                    <label class="field">
                        <span class="label">{{ __('Sale ends') }}</span>
                        <input type="datetime-local" wire:model="sale_ends_at" class="input @error('sale_ends_at') is-invalid @enderror">
                        <p class="hint">{{ __('Set an end time to show the countdown timer.') }}</p>
                        @error('sale_ends_at')<p class="error">{{ $message }}</p>@enderror
                    </label>
                </div>
                <div class="card-head" style="border-top:1px solid var(--line)"><h2 class="card-title">{{ __('Show on website') }}</h2></div>
                <div class="card-body stack">
                    <label class="check"><input type="checkbox" wire:model="is_visible"> {{ __('Show this product on the website') }}</label>
                    <label class="check"><input type="checkbox" wire:model="is_featured"> {{ __('Featured (show on the home page)') }}</label>
                    <label class="field" style="max-width:200px">
                        <span class="label">{{ __('Sort order') }}</span>
                        <input type="number" wire:model="sort_order" class="input">
                        <p class="hint">{{ __('Smaller number shows first.') }}</p>
                    </label>
                </div>
                <div class="card-body" style="border-top:1px solid var(--line)">
                    <button type="submit" class="btn btn-lg" wire:loading.attr="disabled" wire:target="save"><x-icon name="check" class="icon-sm" /> {{ __('Save') }}</button>
                </div>
            </form>

            <livewire:admin.product-specs :product="$p" />

            <livewire:admin.product-variants :product="$p" />
        </div>

        {{-- Shop data (read-only) --}}
        <aside class="stack sticky-side" style="--gap:16px">
            <section class="card">
                <div class="card-head">
                    <h2 class="card-title">{{ __('From the shop software') }}</h2>
                    <button type="button" class="icon-btn" wire:click="refreshFromShop" title="{{ __('Update now') }}"><x-icon name="refresh" class="icon-sm" /></button>
                </div>
                <div class="card-body">
                    @if ($syncNote)<div class="alert alert-info mb-3">{{ $syncNote }}</div>@endif
                    @unless ($p->in_shop)
                        <div class="alert alert-err mb-3">{{ __('This product is deleted or switched off in the shop software, so it is hidden on the website.') }}</div>
                    @endunless
                    <dl class="spec" style="margin:0; grid-template-columns:110px 1fr">
                        <dt>{{ __('Shop name') }}</dt><dd>{{ $p->shop_name }}</dd>
                        <dt>{{ __('Code') }}</dt><dd>{{ $p->sku ?: '—' }}</dd>
                        <dt>{{ __('Shop category') }}</dt><dd>{{ $p->shopCategoryLabel() ?: '—' }}</dd>
                        <dt>{{ __('Brand') }}</dt><dd>{{ $p->brand ?: '—' }}</dd>
                        <dt>{{ __('Shop price') }}</dt><dd class="bold">{{ money($p->shop_price) }}</dd>
                        <dt>{{ __('Stock') }}</dt><dd class="bold {{ (float) $p->shop_stock >= 1 ? '' : 'stock-out' }}">{{ bn_digits((float) $p->shop_stock + 0) }} {{ $p->unit }}</dd>
                        @if ($p->hasVariants())
                            <dt>{{ __('All choices') }}</dt><dd class="bold">{{ bn_digits((float) $p->stock + 0) }}</dd>
                        @endif
                        <dt>{{ __('Warranty') }}</dt><dd>{{ $p->warranty_days ? __(':days days', ['days' => bn_digits($p->warranty_days)]) : '—' }}</dd>
                        <dt>{{ __('Updated') }}</dt><dd class="small">{{ $p->synced_at ? bn_digits($p->synced_at->diffForHumans()) : '—' }}</dd>
                    </dl>
                    <p class="hint mt-3">{{ __('Change these in the shop software. They update here automatically.') }}</p>
                </div>
            </section>

            <section class="card">
                <div class="card-body">
                    @if ($confirmRemove)
                        <p class="small mb-3">{{ __('Remove from the website? Photos and text added here will be deleted. The shop software is not changed.') }}</p>
                        <div class="row">
                            <button type="button" class="btn btn-danger btn-sm" wire:click="removeFromSite">{{ __('Yes, remove') }}</button>
                            <button type="button" class="btn btn-light btn-sm" wire:click="$set('confirmRemove', false)">{{ __('No') }}</button>
                        </div>
                    @else
                        <button type="button" class="btn btn-ghost btn-sm" style="color:var(--danger)" wire:click="removeFromSite"><x-icon name="trash" class="icon-sm" /> {{ __('Remove from website') }}</button>
                    @endif
                </div>
            </section>
        </aside>
    </div>
</div>
