<div>
    <div class="tabs">
        @foreach ($tabs as $value => $label)
            <button type="button" wire:click="$set('status', '{{ $value }}')" class="{{ $status === $value ? 'is-on' : '' }}">{{ $label }}</button>
        @endforeach
    </div>

    <div class="search mb-3" style="max-width:420px">
        <x-icon name="search" />
        <input type="search" wire:model.live.debounce.400ms="search" class="input" placeholder="{{ __('Order no, mobile, name or TrxID') }}">
    </div>

    <div class="card">
        @include('livewire.admin.partials.orders-table', ['orders' => $orders])
    </div>
    @include('partials.pager', ['paginator' => $orders])
</div>
