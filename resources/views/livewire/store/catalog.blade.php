<div class="container">
    <div class="row-between wrap mt-6 mb-4">
        <div>
            <h1 class="section-title">{{ $heading }}</h1>
            <p class="muted small">{{ __(':count products', ['count' => bn_digits($products->total())]) }}</p>
        </div>
        <div class="row wrap">
            <label class="check small"><input type="checkbox" wire:model.live="inStock"> {{ __('In stock only') }}</label>
            <select wire:model.live="sort" class="select" style="width:auto; min-height:38px" aria-label="{{ __('Sort') }}">
                <option value="new">{{ __('Newest') }}</option>
                <option value="price_low">{{ __('Price: low to high') }}</option>
                <option value="price_high">{{ __('Price: high to low') }}</option>
            </select>
        </div>
    </div>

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
