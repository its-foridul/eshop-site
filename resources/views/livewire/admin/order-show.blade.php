@php
    use App\Enums\OrderStatus;
    $o = $order;
    $next = $o->status->nextSteps($o->isPickup());
@endphp
<div class="stack" style="--gap:16px">
    <div class="row-between wrap">
        <a href="{{ route('admin.orders') }}" class="btn btn-ghost btn-sm"><x-icon name="arrow-left" class="icon-sm" /> {{ __('All orders') }}</a>
        <div class="row wrap">
            @if ($o->canBeEdited() && ! $editing)
                <button type="button" class="btn btn-light btn-sm" wire:click="startEditing"><x-icon name="edit" class="icon-sm" /> {{ __('Edit order') }}</button>
            @endif
            <a href="{{ route('admin.orders.invoice', $o) }}" target="_blank" class="btn btn-light btn-sm"><x-icon name="print" class="icon-sm" /> {{ __('Invoice') }}</a>
            @unless ($o->isPickup())
                <a href="{{ route('admin.orders.labels', ['ids' => $o->id]) }}" target="_blank" class="btn btn-light btn-sm"><x-icon name="print" class="icon-sm" /> {{ __('Parcel label') }}</a>
            @endunless
        </div>
    </div>

    @error('status')<div class="alert alert-err"><x-icon name="alert" class="icon-sm" /> {{ $message }}</div>@enderror

    {{-- Status and next step --}}
    <section class="card">
        <div class="card-body row-between wrap">
            <div>
                <p class="muted small">{{ __('Status') }}</p>
                <span class="badge badge-{{ $o->status->tone() }}" style="font-size:15px; padding:4px 14px">{{ $o->status->label() }}</span>
                @if ($o->status === OrderStatus::Cancelled && $o->cancel_reason)<p class="small mt-1">{{ $o->cancel_reason }}</p>@endif
            </div>
            @if ($next)
                <div class="row wrap">
                    @foreach ($next as $step)
                        @if ($step !== OrderStatus::Cancelled)
                            <button type="button" class="btn" wire:click="moveTo('{{ $step->value }}')" wire:loading.attr="disabled"
                                @if ($step === OrderStatus::Delivered) wire:confirm="{{ __('Mark as delivered? It will be saved as a sale in the shop software and stock will go down.') }}" @endif>
                                <x-icon name="check" class="icon-sm" /> {{ __('Mark as :status', ['status' => $step === OrderStatus::Delivered && $o->isPickup() ? __('Picked up') : $step->label()]) }}
                            </button>
                        @endif
                    @endforeach
                    @if (in_array(OrderStatus::Cancelled, $next, true))
                        <button type="button" class="btn btn-light" wire:click="moveTo('cancelled')">{{ __('Cancel order') }}</button>
                    @endif
                </div>
            @endif
        </div>
        @if ($confirmCancel)
            <div class="card-body" style="border-top:1px solid var(--line)">
                <label class="field">
                    <span class="label">{{ __('Why is it cancelled? (customer can see this)') }}</span>
                    <input type="text" wire:model="cancelReason" class="input" placeholder="{{ __('e.g. Customer did not answer the phone') }}">
                </label>
                <div class="row mt-3">
                    <button type="button" class="btn btn-danger" wire:click="moveTo('cancelled')">{{ __('Yes, cancel order') }}</button>
                    <button type="button" class="btn btn-light" wire:click="$set('confirmCancel', false)">{{ __('No') }}</button>
                </div>
            </div>
        @endif
    </section>

    {{-- Link with the shop software --}}
    @if ($o->status === OrderStatus::Delivered)
        @if ($o->shop_synced_at)
            <div class="alert alert-ok"><x-icon name="link" class="icon-sm" /> {{ __('Saved in the shop software as invoice :invoice (:date).', ['invoice' => $o->shop_invoice_no, 'date' => bn_digits($o->shop_synced_at->format('d M, h:i A'))]) }}</div>
        @else
            <div class="alert alert-err" style="align-items:center">
                <x-icon name="alert" class="icon-sm" />
                <span class="grow">{{ __('Not yet saved in the shop software.') }} @if ($o->shop_sync_error)<br><span class="small">{{ $o->shop_sync_error }}</span>@endif</span>
                <button type="button" class="btn btn-sm" wire:click="sendToShop" wire:loading.attr="disabled"><x-icon name="refresh" class="icon-sm" /> {{ __('Send to shop') }}</button>
            </div>
        @endif
    @endif

    <div class="cart-layout" style="margin-top:0">
        <div class="stack" style="--gap:16px">
            @if ($editing)
                <livewire:admin.order-editor :order="$o" :key="'editor-'.$o->id" />
            @endif

            {{-- Items --}}
            <section class="card" @if ($editing) style="display:none" @endif>
                <div class="card-head">
                    <h2 class="card-title">{{ $o->order_no }}</h2>
                    <span class="muted small">{{ bn_digits($o->created_at->format('d M Y, h:i A')) }}</span>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>{{ __('Item') }}</th><th class="right">{{ __('Price') }}</th><th class="right">{{ __('Qty') }}</th><th class="right">{{ __('Total') }}</th></tr></thead>
                        <tbody>
                            @foreach ($o->items as $item)
                                <tr>
                                    <td>
                                        <div class="row">
                                            <span class="thumb-sm">@if ($item->product?->imageUrl())<img src="{{ $item->product->imageUrl() }}" alt="">@else<x-icon name="image" class="icon-sm" style="color:#9ca3af" />@endif</span>
                                            <span>{{ $item->name }}<br><span class="muted tiny">{{ __('Shop ID') }} #{{ $item->shop_product_id }}@if ($item->product?->sku) · {{ $item->product->sku }}@endif</span></span>
                                        </div>
                                    </td>
                                    <td class="right nowrap">{{ money($item->unit_price) }}</td>
                                    <td class="right">{{ bn_digits($item->quantity) }}</td>
                                    <td class="right nowrap">{{ money($item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-body" style="border-top:1px solid var(--line)">
                    <div class="sum-row"><span>{{ __('Subtotal') }}</span><span>{{ money($o->subtotal) }}</span></div>
                    <div class="sum-row"><span>{{ __('Delivery charge') }}</span><span>{{ money($o->delivery_charge) }}</span></div>
                    @if ((float) $o->discount > 0)<div class="sum-row discount-row"><span>{{ __('Discount') }}@if ($o->discount_note)<br><span class="tiny muted">{{ $o->discount_note }}</span>@endif</span><span>−{{ money($o->discount) }}</span></div>@endif
                    <div class="sum-row sum-total"><span>{{ __('Total') }}</span><span>{{ money($o->total) }}</span></div>
                </div>
            </section>

            <section class="card">
                <div class="card-head"><h2 class="card-title">{{ __('Staff note (only you see this)') }}</h2></div>
                <div class="card-body" x-data="{ saved: false }" x-on:note-saved.window="saved = true; setTimeout(() => saved = false, 2000)">
                    <textarea wire:model="adminNote" class="textarea" rows="3" placeholder="{{ __('Courier tracking no, call notes…') }}"></textarea>
                    <div class="row mt-2">
                        <button type="button" class="btn btn-sm btn-light" wire:click="saveNote">{{ __('Save note') }}</button>
                        <span x-show="saved" x-cloak class="stock-ok">✓ {{ __('Saved') }}</span>
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card-head"><h2 class="card-title">{{ __('History') }}</h2></div>
                <div class="card-body">
                    <ul class="stack" style="list-style:none; margin:0; padding:0; --gap:10px">
                        @foreach ($o->logs as $log)
                            <li class="row" style="align-items:flex-start">
                                <x-icon name="check" class="icon-sm" style="color:var(--ok); margin-top:3px" />
                                <span class="grow">
                                    <b>{{ $log->label() }}</b>
                                    @if ($log->note)<span class="muted"> · {{ $log->note }}</span>@endif
                                    <span class="muted small" style="display:block">{{ $log->user?->name ?? __('System') }} · {{ bn_digits($log->created_at->format('d M Y, h:i A')) }}</span>
                                </span>
                            </li>
                        @endforeach
                        <li class="row" style="align-items:flex-start">
                            <x-icon name="cart" class="icon-sm" style="color:var(--muted); margin-top:3px" />
                            <span class="grow">
                                <b>{{ __('Order placed by customer') }}</b>
                                <span class="muted small" style="display:block">{{ bn_digits($o->created_at->format('d M Y, h:i A')) }}</span>
                            </span>
                        </li>
                    </ul>
                </div>
            </section>
        </div>

        <aside class="stack" style="--gap:16px">
            <section class="card">
                <div class="card-head"><h2 class="card-title">{{ __('Customer') }}</h2></div>
                <div class="card-body stack">
                    <p class="bold">{{ $o->customer_name }}</p>
                    {{-- How reliable this number has been with past orders --}}
                    <div class="risk risk-{{ $risk['level'] }}">
                        <p class="bold small">
                            @switch ($risk['level'])
                                @case ('blocked') ⛔ {{ __('This number is blocked') }} @break
                                @case ('warn') ⚠️ {{ __('Careful: many past orders were not received') }} @break
                                @case ('good') ✅ {{ __('Good customer') }} @break
                                @default 🆕 {{ __('New customer') }}
                            @endswitch
                        </p>
                        @if ($risk['total'] > 0)
                            <p class="small">{{ __('Past orders: :total · delivered :delivered · cancelled :cancelled', ['total' => bn_digits($risk['total']), 'delivered' => bn_digits($risk['delivered']), 'cancelled' => bn_digits($risk['cancelled'])]) }}@if ($risk['success_rate'] !== null) · <b>{{ bn_digits($risk['success_rate']) }}%</b>@endif</p>
                        @endif
                        <button type="button" class="btn btn-sm {{ $risk['blocked'] ? 'btn-light' : 'btn-ghost' }}" style="{{ $risk['blocked'] ? '' : 'color:var(--danger)' }}" wire:click="toggleBlock" wire:confirm="{{ $risk['blocked'] ? __('Allow this number to order again?') : __('Block this number? It will not be able to place new orders.') }}">
                            {{ $risk['blocked'] ? __('Unblock') : '⛔ '.__('Block this number') }}
                        </button>
                    </div>
                    <div class="row wrap">
                        <a href="tel:{{ $o->phone }}" class="btn btn-sm"><x-icon name="phone" class="icon-sm" /> {{ $o->phone }}</a>
                        <a href="https://wa.me/88{{ ltrim($o->phone, '+') }}" target="_blank" rel="noopener" class="btn btn-sm btn-light"><x-icon name="whatsapp" class="icon-sm" /> WhatsApp</a>
                    </div>
                    <p><span class="muted small">{{ __('Delivery') }}:</span> {{ $o->delivery_method->label() }}
                        @if ($o->delivery_area)
                            <span>· {{ $o->delivery_area === 'outside' ? __('Outside Dhaka') : __('Inside Dhaka') }}</span>
                        @endif
                    </p>
                    @if ($o->address)<p><span class="muted small">{{ __('Address') }}:</span> {{ $o->address }}</p>@endif
                    @if ($o->customer_note)<div class="alert alert-info">{{ $o->customer_note }}</div>@endif
                </div>
            </section>

            @unless ($o->isPickup())
                {{-- Courier --}}
                <section class="card">
                    <div class="card-head"><h2 class="card-title">{{ __('Courier') }}</h2></div>
                    <div class="card-body stack">
                        @error('courier')<div class="alert alert-err"><x-icon name="alert" class="icon-sm" /> {{ $message }}</div>@enderror
                        @if ($o->isWithCourier())
                            <dl class="spec" style="margin:0">
                                <dt>{{ __('Courier') }}</dt><dd class="bold">Steadfast</dd>
                                <dt>{{ __('Tracking code') }}</dt><dd class="bold" style="letter-spacing:.5px">{{ $o->courier_tracking_code ?: '—' }}</dd>
                                <dt>{{ __('Consignment ID') }}</dt><dd>{{ $o->courier_consignment_id }}</dd>
                                <dt>{{ __('Courier collects') }}</dt><dd>{{ money($o->courier_cod_amount) }}</dd>
                                <dt>{{ __('Courier status') }}</dt><dd><span class="badge badge-{{ in_array($o->courier_status, ['delivered'], true) ? 'green' : (in_array($o->courier_status, ['cancelled', 'cancelled_approval_pending', 'hold', 'unknown', 'unknown_approval_pending'], true) ? 'red' : 'violet') }}">{{ __('enums.courier.'.($o->courier_status ?: 'unknown')) }}</span></dd>
                            </dl>
                            @if (in_array($o->courier_status, ['cancelled', 'cancelled_approval_pending', 'partial_delivered', 'partial_delivered_approval_pending'], true) && $o->status->isOpen())
                                <div class="alert alert-warn">{{ __('The courier could not deliver all of it. Call the customer, then cancel the order or mark it delivered yourself.') }}</div>
                            @endif
                            <p class="muted tiny">{{ __('Checked: :time', ['time' => bn_digits(($o->courier_checked_at ?? $o->courier_sent_at)?->format('d M, h:i A') ?? '—')]) }} · {{ __('Checked by itself every 30 minutes.') }}</p>
                            <div class="row wrap">
                                @if ($o->status->isOpen())
                                    <button type="button" class="btn btn-sm btn-light" wire:click="checkCourier" wire:loading.attr="disabled"><x-icon name="refresh" class="icon-sm" /> {{ __('Check status now') }}</button>
                                @endif
                                <a href="{{ \App\Services\SteadfastCourier::TRACKING_PAGE }}" target="_blank" rel="noopener" class="btn btn-sm btn-ghost">{{ __('Steadfast tracking page') }} ↗</a>
                            </div>
                        @elseif (! $courier->isConfigured())
                            <p class="muted small">{{ __('Connect your Steadfast account to send parcels from here in one click.') }}</p>
                            @can('settings')<a href="{{ route('admin.settings') }}#courier" class="btn btn-sm btn-light">{{ __('Set up Steadfast') }}</a>@endcan
                        @elseif ($courier->canBook($o))
                            <p class="small">{{ __('Courier will collect: :amount', ['amount' => money($o->amountToCollect())]) }}</p>
                            <button type="button" class="btn btn-accent btn-block" wire:click="sendToCourier" wire:loading.attr="disabled" wire:confirm="{{ __('Send this parcel to Steadfast? Courier will collect :amount.', ['amount' => money($o->amountToCollect())]) }}"><x-icon name="truck" class="icon-sm" /> {{ __('Send to Steadfast') }}</button>
                            @if ($o->courier_error)<p class="small" style="color:var(--danger)">{{ $o->courier_error }}</p>@endif
                        @else
                            <p class="muted small">{{ __('Confirm the order first, then send it to the courier.') }}</p>
                        @endif
                    </div>
                </section>
            @endunless

            <section class="card">
                <div class="card-head"><h2 class="card-title">{{ __('Payment') }}</h2></div>
                <div class="card-body stack">
                    <p class="bold">{{ $o->payment_method->label() }}</p>
                    @if ($o->payment_method->isMobile())
                        <dl class="spec" style="margin:0">
                            <dt>{{ __('TrxID') }}</dt><dd class="bold" style="letter-spacing:.5px">{{ $o->transaction_ref }}</dd>
                            <dt>{{ __('Sent from') }}</dt><dd>{{ $o->payer_number }}</dd>
                            <dt>{{ __('Amount') }}</dt><dd>{{ money($o->total) }}</dd>
                        </dl>
                        @if ($o->payment_verified_at)
                            <span class="badge badge-green">✓ {{ __('Received') }} · {{ bn_digits($o->payment_verified_at->format('d M, h:i A')) }}</span>
                        @elseif ($o->status !== OrderStatus::Cancelled)
                            <div class="alert alert-warn">{{ __('Check your :method app for this TrxID and amount, then press the button.', ['method' => $o->payment_method->label()]) }}</div>
                            <button type="button" class="btn btn-block" wire:click="verifyPayment" wire:confirm="{{ __('Did you find this TrxID with the right amount?') }}">{{ __('Payment received') }}</button>
                        @endif
                    @else
                        <p class="muted small">{{ $o->isPickup() ? __('Customer pays at the shop.') : __('Courier collects the money on delivery.') }}</p>
                    @endif
                </div>
            </section>
        </aside>
    </div>
</div>
