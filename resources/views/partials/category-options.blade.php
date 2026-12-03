{{-- <option>s for choosing a website category: main categories with their sub-categories indented. --}}
@foreach ($categories as $main)
    <option value="{{ $main->id }}">{{ $main->label() }}</option>
    @foreach ($main->children as $child)
        <option value="{{ $child->id }}">&nbsp;&nbsp;&nbsp;└ {{ $child->label() }}</option>
    @endforeach
@endforeach
