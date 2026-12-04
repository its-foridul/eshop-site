<div class="stack" style="--gap:14px">
    <div class="tabs">
        <button type="button" wire:click="$set('tab', 'unfinished')" class="{{ $tab === 'unfinished' ? 'is-on' : '' }}">🛒 {{ __('Unfinished orders') }} @if ($openDrafts)<span class="badge badge-amber">{{ bn_digits($openDrafts) }}</span>@endif</button>
        <button type="button" wire:click="$set('tab', 'stock')" class="{{ $tab === 'stock' ? 'is-on' : '' }}">🔔 {{ __('Back in stock requests') }} @if ($readyAlerts)<span class="badge badge-green">{{ bn_digits($readyAlerts) }}</span>@endif</button>
    </div>

    <div class="row-between wrap">
        <p class="muted small">
            @if ($tab === 'unfinished')
                {{ __('People who typed their mobile number at checkout but did not order (after :min minutes). Call them to help finish the order.', ['min' => bn_digits(\App\Livewire\Admin\FollowUps::LEFT_AFTER_MINUTES)]) }}
            @else
                {{ __('People waiting for an out-of-stock product. When it comes back (green), call or message them.') }}
            @endif
        </p>
        <select wire:model.live="show" class="select" style="width:auto; min-height:36px">
            <option value="open">{{ __('To do') }}</option>
            <option value="contacted">{{ __('Done') }}</option>
            <option value="all">{{ __('All') }}</option>
        </select>
    </div>

    @if ($tab === 'unfinished')
        <div class="card">
            @forelse ($drafts as $d)
                <div class="card-body" style="border-bottom:1px solid var(--line)" wire:key="draft-{{ $d->id }}" x-data="{ note: '' }">
                    <div class="row-between wrap">
                        <span>
                            <b>{{ $d->customer_name ?: __('(no name)') }}</b>
                            <a href="tel:{{ $d->phone }}" class="bold" style="color:var(--brand)">{{ $d->phone }}</a>
                            <span class="muted small">· {{ bn_digits($d->updated_at->diffForHumans()) }}</span>
                        </span>
                        <b>{{ money($d->subtotal) }}</b>
                    </div>
                    <p class="small muted mt-1">{{ collect($d->items)->map(fn ($i) => $i['name'].' × '.bn_digits($i['quantity']))->implode(', ') }}</p>
                    @if ($d->address)<p class="small mt-1">📍 {{ $d->address }}</p>@endif
                    @if ($d->contacted_at)
                        <p class="small mt-1"><span class="badge badge-green">✓ {{ __('Contacted') }} · {{ bn_digits($d->contacted_at->format('d M, h:i A')) }}</span> {{ $d->note }}</p>
                    @else
                        <div class="row wrap mt-2">
                            <a href="tel:{{ $d->phone }}" class="btn btn-sm"><x-icon name="phone" class="icon-sm" /> {{ __('Call') }}</a>
                            <a href="https://wa.me/88{{ $d->phone }}?text={{ rawurlencode(__('Hello! You were ordering from :shop. Can we help you finish the order?', ['shop' => settings()->localized('site_name')])) }}" target="_blank" rel="noopener" class="btn btn-sm wa-order"><x-icon name="whatsapp" class="icon-sm" /> WhatsApp</a>
                            <input type="text" x-model="note" class="input" style="min-height:34px; max-width:260px" placeholder="{{ __('Note, e.g. will order tomorrow') }}">
                            <button type="button" class="btn btn-sm btn-light" x-on:click="$wire.markContacted({{ $d->id }}, note)">✓ {{ __('Mark contacted') }}</button>
                            <button type="button" class="btn btn-sm btn-ghost" style="color:var(--danger)" wire:click="deleteDraft({{ $d->id }})" wire:confirm="{{ __('Delete?') }}">{{ __('Delete') }}</button>
                        </div>
                    @endif
                </div>
            @empty
                <div class="empty"><x-icon name="check" /><p class="muted">{{ __('Nothing here.') }}</p></div>
            @endforelse
        </div>
    @else
        <div class="card">
            <div class="table-wrap">
                <table class="table">
                    <tbody>
                        @forelse ($alerts as $a)
                            <tr wire:key="alert-{{ $a->id }}">
                                <td>
                                    <b>{{ $a->product?->displayName() ?? __('(deleted product)') }}</b>
                                    <div class="small muted">{{ __('Asked :when', ['when' => bn_digits($a->created_at->diffForHumans())]) }}</div>
                                </td>
                                <td><a href="tel:{{ $a->phone }}" class="bold">{{ $a->phone }}</a></td>
                                <td>
                                    @if ($a->notified_at)
                                        <span class="badge badge-gray">✓ {{ __('Told') }}</span>
                                    @elseif ($a->back_in_stock_at)
                                        <span class="badge badge-green">{{ __('Back in stock!') }}</span>
                                    @else
                                        <span class="badge badge-amber">{{ __('Still out of stock') }}</span>
                                    @endif
                                </td>
                                <td class="right nowrap">
                                    @if (! $a->notified_at && $a->back_in_stock_at && $a->product)
                                        <a href="https://wa.me/88{{ $a->phone }}?text={{ rawurlencode(__(':name is back in stock! Order here: :url', ['name' => $a->product->displayName(), 'url' => route('product', $a->product)])) }}" target="_blank" rel="noopener" class="btn btn-sm wa-order"><x-icon name="whatsapp" class="icon-sm" /></a>
                                        <button type="button" class="btn btn-sm btn-light" wire:click="markAlertDone({{ $a->id }})">✓ {{ __('Told them') }}</button>
                                    @endif
                                    <button type="button" class="icon-btn" wire:click="deleteAlert({{ $a->id }})" style="color:var(--danger)" title="{{ __('Delete') }}"><x-icon name="trash" class="icon-sm" /></button>
                                </td>
                            </tr>
                        @empty
                            <tr><td><div class="empty"><p class="muted">{{ __('Nothing here.') }}</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
