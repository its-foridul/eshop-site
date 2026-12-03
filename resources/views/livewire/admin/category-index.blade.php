<div class="stack" style="--gap:14px">
    <div class="row-between wrap">
        <p class="muted">{{ __('Categories and sub-categories for the website. They are separate from the shop software.') }}</p>
        <button type="button" class="btn" wire:click="create"><x-icon name="plus" class="icon-sm" /> {{ __('New main category') }}</button>
    </div>

    @if (session('ok'))
        <div class="alert alert-ok"><x-icon name="check" class="icon-sm" /> {{ session('ok') }}</div>
    @endif
    @error('delete')<div class="alert alert-err"><x-icon name="alert" class="icon-sm" /> {{ $message }}</div>@enderror

    <div class="card">
        @if ($mains->isEmpty())
            <div class="empty">
                <x-icon name="list" />
                <p class="bold">{{ __('No categories yet.') }}</p>
                <p class="muted mt-1">{{ __('Make main categories (e.g. Chargers), then sub-categories under them (e.g. Fast Chargers).') }}</p>
                <button type="button" class="btn mt-4" wire:click="create"><x-icon name="plus" class="icon-sm" /> {{ __('New main category') }}</button>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th style="width:1%">{{ __('Position') }}</th>
                            <th>{{ __('Category') }}</th>
                            <th class="right">{{ __('Products') }}</th>
                            <th class="center">{{ __('On website') }}</th>
                            <th class="center">{{ __('In top menu') }}</th>
                            <th class="center">{{ __('On home board') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($mains as $main)
                            @include('livewire.admin.partials.category-row', [
                                'category' => $main,
                                'isFirst' => $loop->first,
                                'isLast' => $loop->last,
                                'count' => $main->products_count + $main->children->sum('products_count'),
                            ])
                            @foreach ($main->children as $child)
                                @include('livewire.admin.partials.category-row', [
                                    'category' => $child,
                                    'isFirst' => $loop->first,
                                    'isLast' => $loop->last,
                                    'count' => $child->products_count,
                                ])
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Add / edit form --}}
    @if ($editing)
        <div class="modal-back" wire:keydown.escape.window="cancel">
            <form wire:submit="save" class="modal" style="max-width:520px">
                <div class="card-head">
                    <h2 class="card-title">{{ $categoryId ? __('Edit category') : ($parent_id ? __('New sub-category') : __('New main category')) }}</h2>
                    <button type="button" class="icon-btn" wire:click="cancel" aria-label="{{ __('Close') }}"><x-icon name="x" /></button>
                </div>
                <div class="card-body form-grid">
                    <label class="field">
                        <span class="label">{{ __('Name (English)') }} *</span>
                        <input type="text" wire:model="name" class="input @error('name') is-invalid @enderror" autofocus>
                        @error('name')<p class="error">{{ $message }}</p>@enderror
                    </label>
                    <label class="field">
                        <span class="label">{{ __('Name (Bangla)') }}</span>
                        <input type="text" wire:model="name_bn" class="input">
                    </label>
                    <label class="field">
                        <span class="label">{{ __('Main category') }}</span>
                        <select wire:model="parent_id" class="select @error('parent_id') is-invalid @enderror">
                            <option value="">— {{ __('None (this is a main category)') }} —</option>
                            @foreach ($parentOptions as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}</option>
                            @endforeach
                        </select>
                        @error('parent_id')<p class="error">{{ $message }}</p>@enderror
                    </label>
                    <div class="field">
                        <span class="label">{{ __('Picture (optional)') }}</span>
                        @if ($image)
                            <img src="{{ $image->temporaryUrl() }}" alt="" style="height:64px; margin-bottom:8px; border-radius:8px">
                        @elseif ($currentImage)
                            <div class="row mb-2"><img src="{{ asset('storage/'.$currentImage) }}" alt="" style="height:64px; border-radius:8px"><button type="button" class="btn btn-sm btn-ghost" style="color:var(--danger)" wire:click="removeImage">{{ __('Remove') }}</button></div>
                        @endif
                        <input type="file" wire:model="image" accept="image/*" class="input">
                        <p class="hint">{{ __('Shown on the home page category tiles.') }}</p>
                        @error('image')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-grid cols-2">
                        <label class="field">
                            <span class="label">{{ __('Sort order') }}</span>
                            <input type="number" wire:model="sort_order" class="input">
                        </label>
                        <label class="check" style="align-self:end; min-height:44px"><input type="checkbox" wire:model="is_visible"> {{ __('Show on website') }}</label>
                    </div>
                </div>
                <div class="card-body row" style="border-top:1px solid var(--line)">
                    <button type="submit" class="btn" wire:loading.attr="disabled"><x-icon name="check" class="icon-sm" /> {{ __('Save') }}</button>
                    <button type="button" class="btn btn-light" wire:click="cancel">{{ __('Cancel') }}</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Delete confirmation --}}
    @if ($deleting)
        <div class="modal-back">
            <div class="modal" style="max-width:440px">
                <div class="card-body stack">
                    <h2 class="card-title">{{ __('Delete “:name”?', ['name' => $deleting->name]) }}</h2>
                    @if ($deleting->children_count > 0)
                        <div class="alert alert-warn">{{ __('Delete or move its sub-categories first.') }}</div>
                    @elseif ($deleting->products_count > 0)
                        <p class="muted">{{ __(':count product(s) in it will stay on the website without a category.', ['count' => bn_digits($deleting->products_count)]) }}</p>
                    @endif
                    <div class="row">
                        @if ($deleting->children_count === 0)
                            <button type="button" class="btn btn-danger" wire:click="delete">{{ __('Yes, delete') }}</button>
                        @endif
                        <button type="button" class="btn btn-light" wire:click="$set('deletingId', null)">{{ __('Cancel') }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
