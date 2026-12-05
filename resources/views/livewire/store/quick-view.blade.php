<div>
    @if ($product)
        @php
            $saved = $product->savedAmount();
            $images = $product->images->map->url();
            if ($images->isEmpty() && $product->shop_image_url) {
                $images = collect([$product->shop_image_url]);
            }
        @endphp
        <div class="qv-back" x-data x-on:keydown.escape.window="$wire.close()" x-on:click.self="$wire.close()" wire:key="qv-{{ $product->id }}">
            <div class="qv" role="dialog" aria-modal="true" aria-label="{{ $product->displayName() }}" x-data="{ photo: 0 }">
                <button type="button" class="qv-close" wire:click="close" aria-label="{{ __('Close') }}"><x-icon name="x" /></button>
                <div class="qv-gallery">
                    <div class="qv-main">
                        @forelse ($images as $i => $url)
                            <img x-show="photo === {{ $i }}" @if ($i > 0) x-cloak @endif src="{{ $url }}" alt="{{ $product->displayName() }}">
                        @empty
                            <x-icon name="image" style="width:64px;height:64px;color:#cbd5e1" />
                        @endforelse
                        @if ($saved > 0)
                            <span class="p-save-badge">{{ __('Save: :amount', ['amount' => money($saved)]) }}</span>
                        @endif
                    </div>
                    @if ($images->count() > 1)
                        <div class="qv-thumbs">
                            @foreach ($images as $i => $url)
                                <button type="button" x-on:click="photo = {{ $i }}" :class="{ 'is-on': photo === {{ $i }} }"><img src="{{ $url }}" alt=""></button>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="qv-info">
                    @if ($product->categoryLabel())<p class="muted small">{{ $product->categoryLabel() }}</p>@endif
                    <h2 class="qv-title">{{ $product->displayName() }}</h2>
                    <div class="row wrap mt-2" style="align-items:baseline">
                        <span class="product-price" style="color:var(--price); font-size:24px">{{ money($product->price()) }}</span>
                        @if ($saved > 0)<span class="price-old">{{ money($product->oldPrice()) }}</span>@endif
                    </div>
                    <p class="mt-1">
                        @if ($product->inStock())
                            <span class="stock-ok">✓ {{ __('In stock') }}</span>
                        @else
                            <span class="stock-out">{{ __('Out of stock') }}</span>
                        @endif
                        @if ($product->warranty_days)<span class="muted small"> · {{ __('Warranty') }}: {{ __(':days days', ['days' => bn_digits($product->warranty_days)]) }}</span>@endif
                    </p>
                    @if ($product->fitsModels())
                        <div class="fits mt-3">
                            <span class="small bold">📱 {{ __('Fits models') }}:</span>
                            @foreach (array_slice($product->fitsModels(), 0, 6) as $fit)
                                <span class="fit-chip">{{ $fit }}</span>
                            @endforeach
                        </div>
                    @endif
                    @if ($product->displayDescription())
                        <p class="qv-desc mt-3">{{ \Illuminate\Support\Str::limit($product->displayDescription(), 220) }}</p>
                    @endif

                    @if ($product->inStock() && $product->hasVariants())
                        <a href="{{ route('product', $product) }}" class="btn btn-accent btn-block mt-4">{{ __('Choose colour / model and buy') }}</a>
                    @elseif ($product->inStock())
                        <div class="row wrap mt-4" style="gap:10px">
                            <div class="qty">
                                <button type="button" wire:click="changeQuantity(-1, {{ $product->maxQuantity() }})" @disabled($quantity <= 1) aria-label="{{ __('Less') }}">−</button>
                                <input type="number" value="{{ $quantity }}" readonly aria-label="{{ __('Quantity') }}">
                                <button type="button" wire:click="changeQuantity(1, {{ $product->maxQuantity() }})" @disabled($quantity >= $product->maxQuantity()) aria-label="{{ __('More') }}">+</button>
                            </div>
                            <button type="button" class="btn btn-accent grow" wire:click="buyThis" wire:loading.attr="disabled">{{ __('Buy now') }}</button>
                        </div>
                        <button type="button" class="btn btn-light btn-block mt-2" style="border-color:var(--accent); color:var(--accent)" wire:click="addThis" wire:loading.attr="disabled"><x-icon name="cart" class="icon-sm" /> {{ __('Add to cart') }}</button>
                    @endif
                    <a href="{{ route('product', $product) }}" class="btn btn-ghost btn-block mt-2">{{ __('See full details') }} →</a>
                </div>
            </div>
        </div>
    @endif
</div>
