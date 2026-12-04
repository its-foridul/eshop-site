<div class="stack" style="--gap:16px" @if ($canProducts || $canSales) wire:init="checkShop" @endif>
    @if ($canProducts || $canSales)
        @if ($shopStatus !== null)
            <div class="alert {{ $shopOk ? 'alert-ok' : 'alert-err' }}">
                <x-icon :name="$shopOk ? 'link' : 'alert'" class="icon-sm" />
                <span class="grow">{{ $shopStatus }}</span>
                <button type="button" class="btn btn-sm btn-light" wire:click="checkShop"><x-icon name="refresh" class="icon-sm" /></button>
            </div>
        @else
            <div class="alert alert-info"><x-icon name="refresh" class="icon-sm" /> {{ __('Checking the link to the shop software…') }}</div>
        @endif
    @endif

    @if ($canOrders && $syncErrors > 0)
        <a href="{{ route('admin.orders', ['status' => 'not_synced']) }}" class="alert alert-err"><x-icon name="alert" class="icon-sm" /> {{ __(':count delivered order(s) are not yet saved in the shop software. Open and press “Send to shop”.', ['count' => bn_digits($syncErrors)]) }}</a>
    @endif

    <div class="stats">
        @if ($canOrders)
            <a href="{{ route('admin.orders', ['status' => 'pending']) }}" class="stat">
                <p class="label">{{ __('New orders') }}</p>
                <p class="value" style="color:var(--warn)">{{ bn_digits($pending) }}</p>
            </a>
            <a href="{{ route('admin.orders', ['status' => 'open']) }}" class="stat">
                <p class="label">{{ __('In progress') }}</p>
                <p class="value">{{ bn_digits($open) }}</p>
            </a>
            <a href="{{ route('admin.orders', ['status' => 'payment']) }}" class="stat">
                <p class="label">{{ __('bKash/Nagad to check') }}</p>
                <p class="value">{{ bn_digits($paymentChecks) }}</p>
            </a>
        @endif
        @if ($canSales)
            <div class="stat">
                <p class="label">{{ __('Delivered today') }}</p>
                <p class="value">{{ money($todaySales) }}</p>
            </div>
            <div class="stat">
                <p class="label">{{ __('Delivered this month') }}</p>
                <p class="value">{{ money($monthSales) }}</p>
            </div>
        @endif
        @if ($canProducts)
            <a href="{{ route('admin.products') }}" class="stat">
                <p class="label">{{ __('Products on website') }}</p>
                <p class="value">{{ bn_digits($productsOnline) }}</p>
            </a>
            <a href="{{ route('admin.products', ['filter' => 'out']) }}" class="stat">
                <p class="label">{{ __('Out of stock') }}</p>
                <p class="value" style="color:var(--danger)">{{ bn_digits($outOfStock) }}</p>
            </a>
        @endif
    </div>

    @if ($canOrders)
        <section class="card">
            <div class="card-head">
                <h2 class="card-title">{{ __('Latest orders') }}</h2>
                <a href="{{ route('admin.orders') }}" class="btn btn-ghost btn-sm">{{ __('See all') }}</a>
            </div>
            @include('livewire.admin.partials.orders-table', ['orders' => $recent])
        </section>
    @elseif (! $canProducts && ! $canSales)
        <div class="card empty">
            <x-icon name="shield" />
            <p class="bold">{{ __('Welcome, :name', ['name' => auth()->user()->name]) }}</p>
            <p class="muted mt-1">{{ __('Use the menu on the left for your work.') }}</p>
        </div>
    @endif
</div>
