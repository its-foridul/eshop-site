{{--
    Collapsible category tree: main categories, each opening to its sub-categories.
    $tree: Category::tree();  $activeId: id of the current category (optional).
--}}
@php
    $activeId = $activeId ?? null;
@endphp
<ul class="cat-tree">
    @foreach ($tree as $main)
        @php
            $hasChildren = $main->children->isNotEmpty();
            $isOpen = $activeId && ($main->id === $activeId || $main->children->contains('id', $activeId));
        @endphp
        <li x-data="{ open: @js($isOpen) }" wire:key="tree-{{ $main->id }}">
            <div class="cat-row {{ $main->id === $activeId ? 'is-on' : '' }}">
                <a href="{{ route('category', $main) }}">
                    @if ($main->imageUrl())
                        <img src="{{ $main->imageUrl() }}" alt="" loading="lazy">
                    @endif
                    <span>{{ $main->label() }}</span>
                </a>
                @if ($hasChildren)
                    <button type="button" class="cat-toggle" :class="{ 'is-open': open }" x-on:click="open = ! open" :aria-expanded="open" aria-label="{{ __('Show sub-categories of :name', ['name' => $main->label()]) }}">
                        <x-icon name="chevron-right" class="icon-sm" />
                    </button>
                @endif
            </div>
            @if ($hasChildren)
                <ul class="cat-sub" x-show="open" @unless ($isOpen) x-cloak @endunless x-collapse>
                    @foreach ($main->children as $child)
                        <li><a href="{{ route('category', $child) }}" class="{{ $child->id === $activeId ? 'is-on' : '' }}">{{ $child->label() }}</a></li>
                    @endforeach
                </ul>
            @endif
        </li>
    @endforeach
</ul>
