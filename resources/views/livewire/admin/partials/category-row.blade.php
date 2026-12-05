{{-- One row of the categories table: main category (shaded) or sub-category (indented). --}}
@php
    $isMain = $category->parent_id === null;
@endphp
<tr wire:key="cat-{{ $category->id }}" style="{{ $isMain ? 'background:var(--soft-2)' : '' }}">
    <td class="nowrap">
        <button type="button" class="icon-btn" style="width:30px;height:30px" wire:click="move({{ $category->id }}, -1)" title="{{ __('Move up') }}" @disabled($isFirst)>↑</button>
        <button type="button" class="icon-btn" style="width:30px;height:30px" wire:click="move({{ $category->id }}, 1)" title="{{ __('Move down') }}" @disabled($isLast)>↓</button>
    </td>
    <td>
        <div class="row" @unless ($isMain) style="padding-left:24px" @endunless>
            @if ($isMain)
                <span class="thumb-sm">@if ($category->imageUrl())<img src="{{ $category->imageUrl() }}" alt="">@else<x-icon name="box" class="icon-sm" style="color:#9ca3af" />@endif</span>
            @else
                <span class="muted">└</span>
            @endif
            <span>
                <span class="{{ $isMain ? 'bold' : '' }}">{{ $category->name }}</span>
                @if ($category->name_bn)<span class="muted small"> · {{ $category->name_bn }}</span>@endif
            </span>
        </div>
    </td>
    <td class="right">{{ bn_digits($count) }}</td>
    @foreach (['is_visible', 'show_in_menu', 'show_on_home'] as $field)
        <td class="center">
            @if ($field === 'show_in_menu' && ! $isMain)
                <span class="muted tiny">{{ __('under main') }}</span>
            @else
                <button type="button" class="icon-btn" style="width:32px;height:32px; {{ $category->{$field} ? 'color:var(--ok); border-color:var(--ok-soft); background:var(--ok-soft)' : 'color:var(--muted)' }}" wire:click="toggle({{ $category->id }}, '{{ $field }}')" title="{{ $category->{$field} ? __('On – click to turn off') : __('Off – click to turn on') }}">
                    <x-icon :name="$category->{$field} ? 'check' : 'x'" class="icon-sm" />
                </button>
            @endif
        </td>
    @endforeach
    <td class="right nowrap">
        @if ($isMain)
            <button type="button" class="btn btn-sm btn-ghost" wire:click="create({{ $category->id }})"><x-icon name="plus" class="icon-sm" /> {{ __('Sub-category') }}</button>
        @endif
        <button type="button" class="icon-btn" wire:click="edit({{ $category->id }})" title="{{ __('Edit') }}"><x-icon name="edit" class="icon-sm" /></button>
        <button type="button" class="icon-btn" wire:click="confirmDelete({{ $category->id }})" title="{{ __('Delete') }}" style="color:var(--danger)"><x-icon name="trash" class="icon-sm" /></button>
    </td>
</tr>
