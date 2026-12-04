<div>
    <div class="tabs">
        @foreach ($tabs as $value => $label)
            <button type="button" wire:click="$set('status', '{{ $value }}')" class="{{ $status === $value ? 'is-on' : '' }}">{{ $label }}</button>
        @endforeach
    </div>

    <div class="row-between wrap mb-3">
        <div class="search" style="max-width:420px; flex:1 1 260px">
            <x-icon name="search" />
            <input type="search" wire:model.live.debounce.400ms="search" class="input" placeholder="{{ __('Order no, mobile, name or TrxID') }}">
        </div>
        @if ($packedForCourier > 0)
            <div class="row wrap">
                <a href="{{ route('admin.orders.labels') }}" target="_blank" class="btn btn-light btn-sm"><x-icon name="print" class="icon-sm" /> {{ __('Labels for packed orders (:count)', ['count' => bn_digits($packedForCourier)]) }}</a>
                @if ($courierReady)
                    <button type="button" class="btn btn-accent btn-sm" wire:click="sendPackedToCourier" wire:loading.attr="disabled" wire:confirm="{{ __('Send all :count packed orders to Steadfast?', ['count' => bn_digits($packedForCourier)]) }}"><x-icon name="truck" class="icon-sm" /> {{ __('Send packed to Steadfast (:count)', ['count' => bn_digits($packedForCourier)]) }}</button>
                @endif
            </div>
        @endif
    </div>

    <div class="card">
        @include('livewire.admin.partials.orders-table', ['orders' => $orders])
    </div>
    @include('partials.pager', ['paginator' => $orders])
</div>
