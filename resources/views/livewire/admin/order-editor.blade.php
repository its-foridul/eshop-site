<section class="card order-editor">
    <div class="card-head">
        <h2 class="card-title"><x-icon name="edit" class="icon-sm" /> {{ __('Change order :no', ['no' => $order->order_no]) }}</h2>
    </div>
    <form wire:submit="save" class="card-body stack" style="--gap:18px">
        <p class="hint">{{ __('Change products, quantity, price or customer details after talking to the customer. Every change is written in the history.') }}</p>

        @error('edit')<div class="alert alert-err"><x-icon name="alert" class="icon-sm" /> {{ $message }}</div>@enderror
        @error('lines')<div class="alert alert-err"><x-icon name="alert" class="icon-sm" /> {{ $message }}</div>@enderror

        {{-- Products --}}
        <div class="stack" style="--gap:10px">
            <h3 class="bold">{{ __('Products') }}</h3>
            @foreach ($lines as $i => $line)
                <div class="oe-line" wire:key="line-{{ $i }}-{{ $line['product_id'] }}-{{ $line['variant_id'] }}">
                    <div class="oe-name">
                        <span class="bold">{{ $line['name'] }}</span>
                        <span class="muted tiny">{{ __('Shop ID') }} #{{ $line['shop_product_id'] }}</span>
                        @if (isset($choices[$line['product_id']]))
                            <select class="select select-sm mt-1" wire:change="changeVariant({{ $i }}, $event.target.value)" aria-label="{{ __('Choice') }}">
                                @foreach ($choices[$line['product_id']] as $variant)
                                    <option value="{{ $variant->id }}" @selected($variant->id === $line['variant_id'])>{{ $variant->label() }} · {{ __('stock') }} {{ bn_digits($variant->maxQuantity()) }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                    <label class="oe-num">
                        <span class="tiny muted">{{ __('Price') }}</span>
                        <input type="number" step="0.01" min="0" wire:model.blur="lines.{{ $i }}.unit_price" class="input @error('lines.'.$i.'.unit_price') is-invalid @enderror">
                    </label>
                    <label class="oe-num oe-qty">
                        <span class="tiny muted">{{ __('Qty') }}</span>
                        <input type="number" step="1" min="1" wire:model.blur="lines.{{ $i }}.quantity" class="input @error('lines.'.$i.'.quantity') is-invalid @enderror">
                    </label>
                    <div class="oe-total">
                        <span class="tiny muted">{{ __('Total') }}</span>
                        <span class="bold nowrap">{{ money((float) $line['unit_price'] * (int) $line['quantity']) }}</span>
                    </div>
                    <button type="button" class="icon-btn" wire:click="removeLine({{ $i }})" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}" style="color:var(--danger)"><x-icon name="trash" class="icon-sm" /></button>
                    @error('lines.'.$i.'.unit_price')<p class="error oe-err">{{ $message }}</p>@enderror
                    @error('lines.'.$i.'.quantity')<p class="error oe-err">{{ $message }}</p>@enderror
                </div>
            @endforeach

            {{-- Add a product --}}
            <div class="oe-add">
                <input type="search" wire:model.live.debounce.300ms="search" class="input" placeholder="{{ __('Add a product: type its name or code…') }}" aria-label="{{ __('Add a product') }}">
                @if (mb_strlen(trim($search)) >= 2)
                    <ul class="oe-results">
                        @forelse ($results as $product)
                            @if ($product->variants->count() > 1)
                                @foreach ($product->variants as $variant)
                                    <li><button type="button" wire:click="addProduct({{ $product->id }}, {{ $variant->id }})">
                                        <span>{{ $variant->fullName() }}</span>
                                        <span class="muted small nowrap">{{ money($variant->price()) }} · {{ __('stock') }} {{ bn_digits($variant->maxQuantity()) }}</span>
                                    </button></li>
                                @endforeach
                            @else
                                <li><button type="button" wire:click="addProduct({{ $product->id }})">
                                    <span>{{ $product->displayName() }}@if ($product->sku) <span class="muted tiny">· {{ $product->sku }}</span>@endif</span>
                                    <span class="muted small nowrap">{{ money($product->price()) }} · {{ __('stock') }} {{ bn_digits($product->maxQuantity()) }}</span>
                                </button></li>
                            @endif
                        @empty
                            <li class="muted small" style="padding:10px">{{ __('No product found.') }}</li>
                        @endforelse
                    </ul>
                @endif
            </div>
        </div>

        {{-- Customer --}}
        <div class="stack" style="--gap:10px">
            <h3 class="bold">{{ __('Customer') }}</h3>
            <div class="form-grid cols-2">
                <label class="field">
                    <span class="label">{{ __('Name') }}</span>
                    <input type="text" wire:model="customerName" maxlength="100" class="input @error('customerName') is-invalid @enderror">
                    @error('customerName')<p class="error">{{ $message }}</p>@enderror
                </label>
                <label class="field">
                    <span class="label">{{ __('Mobile number') }}</span>
                    <input type="tel" wire:model="phone" maxlength="20" class="input @error('phone') is-invalid @enderror">
                    @error('phone')<p class="error">{{ $message }}</p>@enderror
                </label>
                <label class="field">
                    <span class="label">{{ __('Delivery') }}</span>
                    <select wire:model.live="deliveryMethod" class="select">
                        @foreach (\App\Enums\DeliveryMethod::cases() as $method)
                            <option value="{{ $method->value }}">{{ $method->label() }}</option>
                        @endforeach
                    </select>
                </label>
                @if ($deliveryMethod === 'delivery')
                    <label class="field">
                        <span class="label">{{ __('Area') }}</span>
                        <select wire:model.live="deliveryArea" class="select">
                            <option value="inside">{{ __('Inside Dhaka') }}</option>
                            <option value="outside">{{ __('Outside Dhaka') }}</option>
                        </select>
                    </label>
                    <label class="field span-2">
                        <span class="label">{{ __('Address') }}</span>
                        <textarea wire:model="address" rows="2" maxlength="500" class="textarea @error('address') is-invalid @enderror"></textarea>
                        @error('address')<p class="error">{{ $message }}</p>@enderror
                    </label>
                @endif
            </div>
        </div>

        {{-- Money --}}
        <div class="stack" style="--gap:10px">
            <h3 class="bold">{{ __('Charges') }}</h3>
            <div class="form-grid cols-2">
                <label class="field">
                    <span class="label">{{ __('Delivery charge') }}</span>
                    <input type="number" step="1" min="0" wire:model.blur="deliveryCharge" class="input @error('deliveryCharge') is-invalid @enderror" @disabled($deliveryMethod === 'pickup')>
                    @error('deliveryCharge')<p class="error">{{ $message }}</p>@enderror
                </label>
                <label class="field">
                    <span class="label">{{ __('Discount') }}</span>
                    <input type="number" step="1" min="0" wire:model.blur="discount" class="input @error('discount') is-invalid @enderror">
                    @error('discount')<p class="error">{{ $message }}</p>@enderror
                </label>
            </div>
            @php
                $charge = $deliveryMethod === 'pickup' ? 0 : (float) $deliveryCharge;
                $newTotal = $subtotal + $charge - (float) $discount;
            @endphp
            <div class="oe-sum">
                <div class="sum-row"><span>{{ __('Subtotal') }}</span><span>{{ money($subtotal) }}</span></div>
                <div class="sum-row"><span>{{ __('Delivery charge') }}</span><span>{{ money($charge) }}</span></div>
                @if ((float) $discount > 0)<div class="sum-row discount-row"><span>{{ __('Discount') }}</span><span>−{{ money($discount) }}</span></div>@endif
                <div class="sum-row sum-total"><span>{{ __('New total') }}</span><span>{{ money($newTotal) }}</span></div>
                @if (round($newTotal, 2) !== round((float) $order->total, 2))
                    <p class="small muted">{{ __('Was :amount', ['amount' => money($order->total)]) }}</p>
                    @if ($order->payment_method->isMobile())
                        <div class="alert alert-warn small">{{ __('The customer paid by :method. If the total changes, collect or return the difference.', ['method' => $order->payment_method->label()]) }}</div>
                    @endif
                @endif
            </div>
        </div>

        <div class="row wrap">
            <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save"><x-icon name="check" class="icon-sm" /> {{ __('Save changes') }}</button>
            <button type="button" class="btn btn-light" wire:click="$parent.stopEditing">{{ __('Cancel') }}</button>
        </div>
    </form>
</section>
