<section class="card" id="specs">
    <div class="card-head">
        <h2 class="card-title">🔎 {{ __('Details for filters (RAM, display, chipset…)') }}</h2>
    </div>
    <form wire:submit="save" class="card-body stack">
        <p class="hint">{{ __('Each detail shows on the product page, and customers can filter the shop by it. Write the same name the same way on every product (pick from the suggestions), e.g. RAM → 8GB.') }}</p>

        @if (session('specs_ok'))
            <div class="alert alert-ok"><x-icon name="check" class="icon-sm" /> {{ session('specs_ok') }}</div>
        @endif

        <datalist id="spec-names">
            @foreach ($nameSuggestions as $suggestion)
                <option value="{{ $suggestion }}">
            @endforeach
        </datalist>
        @foreach ($valueSuggestions as $key => $values)
            <datalist id="spec-values-{{ md5($key) }}">
                @foreach ($values as $suggestion)
                    <option value="{{ $suggestion }}">
                @endforeach
            </datalist>
        @endforeach

        <div class="spec-rows">
            <div class="spec-row spec-row-head small muted">
                <span>{{ __('Detail name') }}</span><span>{{ __('Value') }}</span><span></span>
            </div>
            @foreach ($rows as $r => $row)
                <div class="spec-row" wire:key="spec-{{ $r }}">
                    <div>
                        <input type="text" wire:model.blur="rows.{{ $r }}.name" list="spec-names" maxlength="60" class="input @error('rows.'.$r.'.name') is-invalid @enderror" placeholder="{{ __('e.g. RAM') }}" aria-label="{{ __('Detail name') }}">
                        @error('rows.'.$r.'.name')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <input type="text" wire:model="rows.{{ $r }}.value" list="spec-values-{{ md5(mb_strtolower(trim($row['name']))) }}" maxlength="120" class="input @error('rows.'.$r.'.value') is-invalid @enderror" placeholder="{{ __('e.g. 8GB') }}" aria-label="{{ __('Value') }}">
                        @error('rows.'.$r.'.value')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div class="row" style="gap:4px">
                        <button type="button" class="icon-btn" wire:click="move({{ $r }}, -1)" @disabled($r === 0) title="{{ __('Move up') }}">↑</button>
                        <button type="button" class="icon-btn" wire:click="move({{ $r }}, 1)" @disabled($r === count($rows) - 1) title="{{ __('Move down') }}">↓</button>
                        <button type="button" class="icon-btn" style="color:var(--danger)" wire:click="removeRow({{ $r }})" title="{{ __('Delete') }}"><x-icon name="trash" class="icon-sm" /></button>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row wrap">
            <button type="button" class="btn btn-light btn-sm" wire:click="addRow"><x-icon name="plus" class="icon-sm" /> {{ __('Add a detail') }}</button>
            @if ($categoryNames->isNotEmpty())
                <button type="button" class="btn btn-light btn-sm" wire:click="useCategoryNames" title="{{ $categoryNames->implode(', ') }}">📋 {{ __('Same names as other products in this category') }}</button>
            @endif
        </div>

        @if ($choiceSpecs->isNotEmpty())
            <p class="hint">{{ __('From the choices above (filtered automatically):') }}
                @foreach ($choiceSpecs as $name => $specs)
                    <b>{{ $name }}</b>: {{ $specs->pluck('value')->implode(', ') }}@if (! $loop->last) · @endif
                @endforeach
            </p>
        @endif

        <div>
            <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="save"><x-icon name="check" class="icon-sm" /> {{ __('Save details') }}</button>
        </div>
    </form>
</section>
