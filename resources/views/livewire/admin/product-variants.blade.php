<section class="card" id="variants">
    <div class="card-head">
        <h2 class="card-title">🎨 {{ __('Choices: colour, RAM/storage, model…') }}</h2>
        @if ($rows)<span class="badge badge-brand">{{ __(':count choice(s)', ['count' => bn_digits(count($rows))]) }}</span>@endif
    </div>
    <div class="card-body stack">
        <p class="hint">{{ __('For a product sold in several colours or sizes. The customer picks one on the product page. Leave empty for a product without choices.') }}</p>

        {{-- 1. Option names --}}
        <div>
            <p class="label">{{ __('1. Option names') }}</p>
            <div class="form-grid cols-3">
                @foreach ([__('e.g. Colour'), __('e.g. RAM/Storage'), __('e.g. Model (optional)')] as $i => $placeholder)
                    <label class="field">
                        <input type="text" wire:model.live.debounce.500ms="optionNames.{{ $i }}" class="input @error('optionNames.'.$i) is-invalid @enderror" placeholder="{{ $placeholder }}" maxlength="40">
                        @error('optionNames.'.$i)<p class="error">{{ $message }}</p>@enderror
                    </label>
                @endforeach
            </div>
        </div>

        {{-- 2. Quick fill --}}
        <details class="vr-quick" @if (! $rows) open @endif>
            <summary class="label" style="cursor:pointer">{{ __('2. Make all combinations at once (optional)') }}</summary>
            <div class="form-grid cols-3 mt-2">
                @foreach (range(0, 2) as $i)
                    <label class="field">
                        <span class="small muted">{{ trim($optionNames[$i]) ?: __('Option :n', ['n' => bn_digits($i + 1)]) }}</span>
                        <input type="text" wire:model="generate.{{ $i }}" class="input" placeholder="{{ $i === 0 ? 'Black, Silver, Orange' : ($i === 1 ? '8GB/256GB, 12GB/512GB' : '') }}">
                    </label>
                @endforeach
            </div>
            @error('generate')<p class="error">{{ $message }}</p>@enderror
            <button type="button" class="btn btn-light btn-sm mt-2" wire:click="generateRows"><x-icon name="plus" class="icon-sm" /> {{ __('Make the choices') }}</button>
        </details>

        {{-- 3. The choices --}}
        <div>
            <p class="label">{{ __('3. Choices') }}</p>
            @forelse ($rows as $r => $row)
                <div class="vr-row {{ $row['active'] ? '' : 'is-off' }}" wire:key="vr-{{ $r }}-{{ $row['id'] ?? 'new' }}">
                    <div class="vr-top">
                        <span class="vr-no">{{ bn_digits($r + 1) }}</span>
                        @foreach (range(0, 2) as $i)
                            @if (trim($optionNames[$i]) !== '')
                                <label class="field vr-value">
                                    <span class="tiny muted">{{ $optionNames[$i] }}</span>
                                    <input type="text" wire:model="rows.{{ $r }}.values.{{ $i }}" class="input @error('rows.'.$r.'.values.'.$i) is-invalid @enderror" maxlength="60">
                                </label>
                            @endif
                        @endforeach
                        <div class="vr-tools">
                            <label class="check small"><input type="checkbox" wire:model="rows.{{ $r }}.active"> {{ __('On') }}</label>
                            <button type="button" class="icon-btn" wire:click="moveRow({{ $r }}, -1)" @disabled($r === 0) title="{{ __('Move up') }}">↑</button>
                            <button type="button" class="icon-btn" wire:click="moveRow({{ $r }}, 1)" @disabled($r === count($rows) - 1) title="{{ __('Move down') }}">↓</button>
                            <button type="button" class="icon-btn" style="color:var(--danger)" wire:click="removeRow({{ $r }})" title="{{ __('Delete') }}"><x-icon name="trash" class="icon-sm" /></button>
                        </div>
                    </div>
                    @foreach (range(0, 2) as $i)
                        @error('rows.'.$r.'.values.'.$i)<p class="error">{{ $message }}</p>@enderror
                    @endforeach

                    <div class="vr-grid">
                        {{-- Colour dot --}}
                        <div class="field">
                            <span class="tiny muted">{{ __('Colour dot') }}</span>
                            <div class="row" style="gap:6px">
                                @if ($row['swatch'])
                                    <input type="color" wire:model.live="rows.{{ $r }}.swatch" class="vr-color">
                                    <button type="button" class="btn btn-ghost btn-sm" wire:click="$set('rows.{{ $r }}.swatch', '')">{{ __('None') }}</button>
                                @else
                                    <button type="button" class="btn btn-light btn-sm" wire:click="$set('rows.{{ $r }}.swatch', '#000000')">+ {{ __('Add') }}</button>
                                @endif
                            </div>
                        </div>

                        {{-- Photo --}}
                        <label class="field">
                            <span class="tiny muted">{{ __('Photo for this choice') }}</span>
                            <select wire:model="rows.{{ $r }}.image" class="select">
                                <option value="">— {{ __('Main photo') }} —</option>
                                @foreach ($images as $n => $image)
                                    <option value="{{ $image->id }}">{{ __('Photo :n', ['n' => bn_digits($n + 1)]) }}</option>
                                @endforeach
                            </select>
                        </label>

                        {{-- Price --}}
                        @if ($row['shop_id'])
                            <label class="field">
                                <span class="tiny muted">{{ __('Own price (empty = shop price :price)', ['price' => money($row['shop_price'])]) }}</span>
                                <input type="number" step="0.01" min="0" wire:model="rows.{{ $r }}.online_price" class="input @error('rows.'.$r.'.online_price') is-invalid @enderror">
                            </label>
                        @else
                            <label class="field">
                                <span class="tiny muted">{{ __('Extra on main price (:price)', ['price' => money($mainPrice)]) }}</span>
                                <input type="number" step="0.01" wire:model="rows.{{ $r }}.extra_price" class="input @error('rows.'.$r.'.extra_price') is-invalid @enderror" placeholder="0">
                            </label>
                            <label class="field">
                                <span class="tiny muted">{{ __('Or own price') }}</span>
                                <input type="number" step="0.01" min="0" wire:model="rows.{{ $r }}.online_price" class="input @error('rows.'.$r.'.online_price') is-invalid @enderror">
                            </label>
                        @endif
                    </div>

                    {{-- Stock: own shop product, or the main product's --}}
                    <div class="vr-link">
                        @if ($row['shop_id'])
                            <span class="small">🔗 <b>{{ $row['shop_label'] }}</b> · {{ __('Stock') }}: <b class="{{ ($row['shop_stock'] ?? 0) < 1 ? 'stock-out' : '' }}">{{ bn_digits((float) $row['shop_stock'] + 0) }}</b> · {{ money($row['shop_price']) }}</span>
                            <button type="button" class="btn btn-ghost btn-sm" wire:click="unlink({{ $r }})">{{ __('Unlink') }}</button>
                        @else
                            <span class="small muted">{{ __('Uses the main product’s stock (:qty).', ['qty' => bn_digits((float) $product->shop_stock + 0)]) }}</span>
                            <button type="button" class="btn btn-light btn-sm" wire:click="openLink({{ $r }})">🔗 {{ __('Link to a shop product') }}</button>
                        @endif
                    </div>

                    @if ($linkRow === $r)
                        <div class="vr-search">
                            <input type="search" wire:model.live.debounce.400ms="linkSearch" class="input" placeholder="{{ __('Search the shop software: name or code') }}" autofocus>
                            @if ($linkError)<p class="error">{{ $linkError }}</p>@endif
                            @foreach ($linkResults as $result)
                                <button type="button" class="vr-result" wire:click="pickShopProduct({{ (int) $result['id'] }})" wire:key="res-{{ $result['id'] }}">
                                    <span><b>{{ $result['name'] }}</b> <span class="muted tiny">{{ $result['sku'] ?? '' }}</span></span>
                                    <span class="small nowrap">{{ money($result['price'] ?? 0) }} · {{ __('Stock') }} {{ bn_digits(((float) ($result['stock'] ?? 0)) + 0) }}</span>
                                </button>
                            @endforeach
                            @if (mb_strlen(trim($linkSearch)) >= 2 && ! $linkResults && ! $linkError)
                                <p class="muted small" wire:loading.remove wire:target="linkSearch">{{ __('Nothing found.') }}</p>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <p class="muted small">{{ __('No choices yet.') }}</p>
            @endforelse
            <button type="button" class="btn btn-light btn-sm mt-2" wire:click="addRow"><x-icon name="plus" class="icon-sm" /> {{ __('Add a choice') }}</button>
        </div>

        <div class="row wrap" style="border-top:1px solid var(--line); padding-top:14px">
            <button type="button" class="btn" wire:click="save" wire:loading.attr="disabled" wire:target="save"><x-icon name="check" class="icon-sm" /> {{ __('Save choices') }}</button>
            @if ($product->hasVariants())
                <button type="button" class="btn btn-ghost btn-sm" style="color:var(--danger)" wire:click="removeAll" wire:confirm="{{ __('Remove all choices? The product will be sold as one item.') }}">{{ __('Remove all choices') }}</button>
            @endif
        </div>
        <p class="hint">{{ __('Tip: if each colour or storage is a separate product in the shop software, link each choice to it. Then its own stock and price are used, and the sale reduces the right stock. Not linked = shares the main product’s stock.') }}</p>
    </div>
</section>
