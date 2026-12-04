{{-- Five stars, filled up to $value (e.g. 4.5). --}}
<span class="stars" aria-label="{{ __(':avg out of 5', ['avg' => bn_digits(round($value, 1))]) }}">@for ($i = 1; $i <= 5; $i++)<span class="{{ $value >= $i ? 'on' : ($value >= $i - 0.5 ? 'half' : '') }}">★</span>@endfor</span>
