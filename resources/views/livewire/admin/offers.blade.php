<div class="stack" style="--gap:14px">
    @if (session('ok'))
        <div class="alert alert-ok"><x-icon name="check" class="icon-sm" /> {{ session('ok') }}</div>
    @endif

    <div class="tabs">
        <button type="button" wire:click="$set('tab', 'coupons')" class="{{ $tab === 'coupons' ? 'is-on' : '' }}">🎟️ {{ __('Coupons') }}</button>
        <button type="button" wire:click="$set('tab', 'bundles')" class="{{ $tab === 'bundles' ? 'is-on' : '' }}">🎁 {{ __('Buy together') }}</button>
        <button type="button" wire:click="$set('tab', 'reviews')" class="{{ $tab === 'reviews' ? 'is-on' : '' }}">⭐ {{ __('Reviews') }} @if ($waitingReviews)<span class="badge badge-amber">{{ bn_digits($waitingReviews) }}</span>@endif</button>
        <button type="button" wire:click="$set('tab', 'testimonials')" class="{{ $tab === 'testimonials' ? 'is-on' : '' }}">💬 {{ __('What customers say') }}</button>
    </div>

    <p class="hint">⚡ {{ __('Flash sale prices are set on each product: Products → Edit → Flash sale.') }}</p>

    {{-- ================= Coupons ================= --}}
    @if ($tab === 'coupons')
        <div class="row-between wrap">
            <p class="muted">{{ __('Customers type the code at checkout, e.g. EID50.') }}</p>
            <button type="button" class="btn" wire:click="newCoupon"><x-icon name="plus" class="icon-sm" /> {{ __('New coupon') }}</button>
        </div>
        <div class="card">
            @if ($coupons->isEmpty())
                <div class="empty"><p class="muted">{{ __('No coupons yet.') }}</p></div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Discount') }}</th><th>{{ __('Rules') }}</th><th class="right">{{ __('Used') }}</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($coupons as $c)
                                <tr wire:key="coupon-{{ $c->id }}" style="{{ $c->is_active ? '' : 'opacity:.55' }}">
                                    <td><b style="letter-spacing:.5px">{{ $c->code }}</b></td>
                                    <td>{{ $c->label() }}</td>
                                    <td class="small muted">
                                        @if ((float) $c->min_order > 0){{ __('Min. order :amount', ['amount' => money($c->min_order)]) }}<br>@endif
                                        @if ($c->ends_at){{ __('Until :date', ['date' => bn_digits($c->ends_at->format('d M, h:i A'))]) }}@if ($c->ends_at->isPast()) <span class="badge badge-red">{{ __('Expired') }}</span>@endif<br>@endif
                                        @if ($c->per_phone_limit){{ __(':n time(s) per customer', ['n' => bn_digits($c->per_phone_limit)]) }}@endif
                                    </td>
                                    <td class="right">{{ bn_digits($c->used_count) }}@if ($c->usage_limit) / {{ bn_digits($c->usage_limit) }}@endif</td>
                                    <td class="right nowrap">
                                        <button type="button" class="btn btn-sm {{ $c->is_active ? 'btn-light' : '' }}" wire:click="toggleCoupon({{ $c->id }})">{{ $c->is_active ? __('On') : __('Off') }}</button>
                                        <button type="button" class="icon-btn" wire:click="editCoupon({{ $c->id }})" title="{{ __('Edit') }}"><x-icon name="edit" class="icon-sm" /></button>
                                        <button type="button" class="icon-btn" wire:click="deleteCoupon({{ $c->id }})" wire:confirm="{{ __('Delete this coupon?') }}" style="color:var(--danger)" title="{{ __('Delete') }}"><x-icon name="trash" class="icon-sm" /></button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        @if ($couponForm)
            <div class="modal-back" wire:keydown.escape.window="$set('couponForm', false)">
                <form wire:submit="saveCoupon" class="modal" style="max-width:600px">
                    <div class="card-head">
                        <h2 class="card-title">{{ $couponId ? __('Edit coupon') : __('New coupon') }}</h2>
                        <button type="button" class="icon-btn" wire:click="$set('couponForm', false)"><x-icon name="x" /></button>
                    </div>
                    <div class="card-body form-grid cols-2">
                        <label class="field"><span class="label">{{ __('Code') }} *</span>
                            <input type="text" wire:model="coupon.code" class="input @error('coupon.code') is-invalid @enderror" style="text-transform:uppercase" placeholder="EID50">
                            @error('coupon.code')<p class="error">{{ $message }}</p>@enderror</label>
                        <label class="field"><span class="label">{{ __('Type') }}</span>
                            <select wire:model.live="coupon.type" class="select">
                                <option value="fixed">{{ __('Fixed taka (e.g. ৳50 off)') }}</option>
                                <option value="percent">{{ __('Percent (e.g. 10% off)') }}</option>
                            </select></label>
                        <label class="field"><span class="label">{{ __('Discount') }} * ({{ ($coupon['type'] ?? 'fixed') === 'percent' ? '%' : '৳' }})</span>
                            <input type="number" step="0.01" wire:model="coupon.value" class="input @error('coupon.value') is-invalid @enderror">
                            @error('coupon.value')<p class="error">{{ $message }}</p>@enderror</label>
                        @if (($coupon['type'] ?? 'fixed') === 'percent')
                            <label class="field"><span class="label">{{ __('Most it can take off') }} (৳)</span>
                                <input type="number" step="0.01" wire:model="coupon.max_discount" class="input" placeholder="{{ __('No limit') }}"></label>
                        @endif
                        <label class="field"><span class="label">{{ __('Minimum order') }} (৳)</span>
                            <input type="number" step="0.01" wire:model="coupon.min_order" class="input"></label>
                        <label class="field"><span class="label">{{ __('Uses per customer') }}</span>
                            <input type="number" wire:model="coupon.per_phone_limit" class="input" placeholder="{{ __('No limit') }}"></label>
                        <label class="field"><span class="label">{{ __('Total uses') }}</span>
                            <input type="number" wire:model="coupon.usage_limit" class="input" placeholder="{{ __('No limit') }}"></label>
                        <div></div>
                        <label class="field"><span class="label">{{ __('Starts') }}</span>
                            <input type="datetime-local" wire:model="coupon.starts_at" class="input"></label>
                        <label class="field"><span class="label">{{ __('Ends') }}</span>
                            <input type="datetime-local" wire:model="coupon.ends_at" class="input @error('coupon.ends_at') is-invalid @enderror">
                            @error('coupon.ends_at')<p class="error">{{ $message }}</p>@enderror</label>
                    </div>
                    <div class="card-body row" style="border-top:1px solid var(--line)">
                        <button type="submit" class="btn"><x-icon name="check" class="icon-sm" /> {{ __('Save') }}</button>
                        <button type="button" class="btn btn-light" wire:click="$set('couponForm', false)">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        @endif
    @endif

    {{-- ================= Buy together ================= --}}
    @if ($tab === 'bundles')
        <div class="row-between wrap">
            <p class="muted">{{ __('E.g. phone cover + glass protector together ৳50 less. Shows on each product page of the set.') }}</p>
            <button type="button" class="btn" wire:click="newBundle"><x-icon name="plus" class="icon-sm" /> {{ __('New offer') }}</button>
        </div>
        <div class="card">
            @if ($bundles->isEmpty())
                <div class="empty"><p class="muted">{{ __('No buy-together offers yet.') }}</p></div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <tbody>
                            @foreach ($bundles as $b)
                                @php
                                    $setPrice = $b->setPrice();
                                @endphp
                                <tr wire:key="bundle-{{ $b->id }}" style="{{ $b->is_active ? '' : 'opacity:.55' }}">
                                    <td>
                                        <p class="bold">{{ $b->label() }}</p>
                                        <p class="small muted">{{ $b->products->map->displayName()->implode(' + ') }}</p>
                                        @unless ($b->isAvailable())<span class="badge badge-amber">{{ __('Not showing: a product is hidden or out of stock') }}</span>@endunless
                                    </td>
                                    <td class="nowrap"><span class="price-old">{{ money($setPrice['normal']) }}</span> <b>{{ money($setPrice['offer']) }}</b></td>
                                    <td class="right nowrap">
                                        <button type="button" class="btn btn-sm {{ $b->is_active ? 'btn-light' : '' }}" wire:click="toggleBundle({{ $b->id }})">{{ $b->is_active ? __('On') : __('Off') }}</button>
                                        <button type="button" class="icon-btn" wire:click="editBundle({{ $b->id }})"><x-icon name="edit" class="icon-sm" /></button>
                                        <button type="button" class="icon-btn" wire:click="deleteBundle({{ $b->id }})" wire:confirm="{{ __('Delete this offer?') }}" style="color:var(--danger)"><x-icon name="trash" class="icon-sm" /></button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        @if ($bundleForm)
            <div class="modal-back" wire:keydown.escape.window="$set('bundleForm', false)">
                <form wire:submit="saveBundle" class="modal" style="max-width:680px">
                    <div class="card-head">
                        <h2 class="card-title">{{ $bundleId ? __('Edit offer') : __('New buy-together offer') }}</h2>
                        <button type="button" class="icon-btn" wire:click="$set('bundleForm', false)"><x-icon name="x" /></button>
                    </div>
                    <div class="card-body stack">
                        <div class="form-grid cols-2">
                            <label class="field"><span class="label">{{ __('Name (English)') }} *</span>
                                <input type="text" wire:model="bundleName" class="input @error('bundleName') is-invalid @enderror" placeholder="Cover + Glass combo">
                                @error('bundleName')<p class="error">{{ $message }}</p>@enderror</label>
                            <label class="field"><span class="label">{{ __('Name (Bangla)') }}</span>
                                <input type="text" wire:model="bundleNameBn" class="input" placeholder="কভার + গ্লাস কম্বো"></label>
                            <label class="field"><span class="label">{{ __('Discount for the set') }} (৳) *</span>
                                <input type="number" step="0.01" wire:model="bundleDiscount" class="input @error('bundleDiscount') is-invalid @enderror">
                                @error('bundleDiscount')<p class="error">{{ $message }}</p>@enderror</label>
                        </div>
                        <div>
                            <p class="label">{{ __('Products in the set (tick 2 or more)') }} · {{ __(':count selected', ['count' => bn_digits(count($bundleProducts))]) }}</p>
                            @error('bundleProducts')<p class="error">{{ $message }}</p>@enderror
                            <input type="search" wire:model.live.debounce.400ms="bundleSearch" class="input mb-2" placeholder="{{ __('Search website products') }}">
                            <div class="pick-list">
                                @foreach ($bundlePickable as $item)
                                    <label class="pick-item {{ in_array($item->id, $bundleProducts, true) ? 'is-on' : '' }}" wire:key="pick-{{ $item->id }}">
                                        <input type="checkbox" @checked(in_array($item->id, $bundleProducts, true)) wire:click="toggleBundleProduct({{ $item->id }})">
                                        <span class="thumb-sm">@if ($item->imageUrl())<img src="{{ $item->imageUrl() }}" alt="">@endif</span>
                                        <span class="grow small">{{ $item->displayName() }}</span>
                                        <span class="small nowrap">{{ money($item->regularPrice()) }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="card-body row" style="border-top:1px solid var(--line)">
                        <button type="submit" class="btn"><x-icon name="check" class="icon-sm" /> {{ __('Save') }}</button>
                        <button type="button" class="btn btn-light" wire:click="$set('bundleForm', false)">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        @endif
    @endif

    {{-- ================= Reviews ================= --}}
    @if ($tab === 'reviews')
        <div class="row-between wrap">
            <div class="tabs" style="margin:0; border:0">
                @foreach (['waiting' => __('Waiting'), 'published' => __('On website'), 'all' => __('All')] as $value => $label)
                    <button type="button" wire:click="$set('reviewFilter', '{{ $value }}')" class="{{ $reviewFilter === $value ? 'is-on' : '' }}">{{ $label }}</button>
                @endforeach
            </div>
            <label class="check small"><input type="checkbox" wire:model.live="autoPublish"> {{ __('Publish new reviews without checking') }}</label>
        </div>
        <div class="card">
            @forelse ($reviews as $r)
                <div class="card-body" style="border-bottom:1px solid var(--line)" wire:key="review-{{ $r->id }}">
                    <div class="row-between wrap">
                        <span>
                            @include('partials.stars', ['value' => $r->rating])
                            <b class="small">{{ $r->name }}</b> <span class="muted small">{{ $r->phone }}</span>
                            <span class="muted small">· {{ $r->product?->displayName() }}</span>
                        </span>
                        <span class="muted small">{{ bn_digits($r->created_at->format('d M Y')) }}</span>
                    </div>
                    @if ($r->comment)<p class="mt-1">{{ $r->comment }}</p>@endif
                    @if ($r->photoUrl())<a href="{{ $r->photoUrl() }}" target="_blank"><img src="{{ $r->photoUrl() }}" alt="" class="review-photo"></a>@endif
                    <div class="row wrap mt-2">
                        @if ($r->is_approved)
                            <span class="badge badge-green">✓ {{ __('On website') }}</span>
                            <button type="button" class="btn btn-sm btn-light" wire:click="hideReview({{ $r->id }})">{{ __('Hide') }}</button>
                        @else
                            <button type="button" class="btn btn-sm" wire:click="approveReview({{ $r->id }})"><x-icon name="check" class="icon-sm" /> {{ __('Publish') }}</button>
                        @endif
                        @if ($r->rating >= 4)
                            <button type="button" class="btn btn-sm btn-ghost" wire:click="reviewToTestimonial({{ $r->id }})">💬 {{ __('Show on home page') }}</button>
                        @endif
                        <button type="button" class="btn btn-sm btn-ghost" style="color:var(--danger)" wire:click="deleteReview({{ $r->id }})" wire:confirm="{{ __('Delete this review?') }}">{{ __('Delete') }}</button>
                    </div>
                </div>
            @empty
                <div class="empty"><p class="muted">{{ __('No reviews here.') }}</p></div>
            @endforelse
        </div>
    @endif

    {{-- ================= Testimonials ================= --}}
    @if ($tab === 'testimonials')
        <div class="row-between wrap">
            <p class="muted">{{ __('Short quotes from happy customers for the home page.') }}</p>
            <button type="button" class="btn" wire:click="newTestimonial"><x-icon name="plus" class="icon-sm" /> {{ __('Add') }}</button>
        </div>
        <div class="testimonials">
            @forelse ($testimonials as $t)
                <figure class="testimonial" wire:key="t-{{ $t->id }}" style="{{ $t->is_active ? '' : 'opacity:.55' }}">
                    @include('partials.stars', ['value' => $t->rating])
                    <blockquote>“{{ $t->text }}”</blockquote>
                    <figcaption>
                        @if ($t->photoUrl())<img src="{{ $t->photoUrl() }}" alt="">@else<span class="t-avatar">{{ mb_strtoupper(mb_substr($t->name, 0, 1)) }}</span>@endif
                        <span class="grow"><b>{{ $t->name }}</b>@if ($t->place)<span class="muted small" style="display:block">{{ $t->place }}</span>@endif</span>
                    </figcaption>
                    <div class="row">
                        <button type="button" class="btn btn-sm {{ $t->is_active ? 'btn-light' : '' }}" wire:click="toggleTestimonial({{ $t->id }})">{{ $t->is_active ? __('Showing') : __('Hidden') }}</button>
                        <button type="button" class="icon-btn" wire:click="editTestimonial({{ $t->id }})"><x-icon name="edit" class="icon-sm" /></button>
                        <button type="button" class="icon-btn" wire:click="deleteTestimonial({{ $t->id }})" wire:confirm="{{ __('Delete?') }}" style="color:var(--danger)"><x-icon name="trash" class="icon-sm" /></button>
                    </div>
                </figure>
            @empty
                <div class="card empty"><p class="muted">{{ __('Nothing yet. Add a few, or publish a good review from the Reviews tab.') }}</p></div>
            @endforelse
        </div>

        @if ($testimonialForm)
            <div class="modal-back" wire:keydown.escape.window="$set('testimonialForm', false)">
                <form wire:submit="saveTestimonial" class="modal" style="max-width:520px">
                    <div class="card-head">
                        <h2 class="card-title">💬 {{ __('Customer quote') }}</h2>
                        <button type="button" class="icon-btn" wire:click="$set('testimonialForm', false)"><x-icon name="x" /></button>
                    </div>
                    <div class="card-body form-grid">
                        <div class="form-grid cols-2">
                            <label class="field"><span class="label">{{ __('Name') }} *</span>
                                <input type="text" wire:model="tName" class="input @error('tName') is-invalid @enderror">
                                @error('tName')<p class="error">{{ $message }}</p>@enderror</label>
                            <label class="field"><span class="label">{{ __('Place') }}</span>
                                <input type="text" wire:model="tPlace" class="input" placeholder="{{ __('e.g. Mirpur, Dhaka') }}"></label>
                        </div>
                        <label class="field"><span class="label">{{ __('What they said') }} *</span>
                            <textarea wire:model="tText" class="textarea @error('tText') is-invalid @enderror" rows="3"></textarea>
                            @error('tText')<p class="error">{{ $message }}</p>@enderror</label>
                        <div class="star-pick">
                            @for ($s = 1; $s <= 5; $s++)
                                <button type="button" wire:click="$set('tRating', {{ $s }})" class="{{ $tRating >= $s ? 'on' : '' }}">★</button>
                            @endfor
                        </div>
                        <label class="field"><span class="label">{{ __('Photo (optional)') }}</span>
                            <input type="file" wire:model="tPhoto" accept="image/*" class="input">
                            @error('tPhoto')<p class="error">{{ $message }}</p>@enderror</label>
                    </div>
                    <div class="card-body row" style="border-top:1px solid var(--line)">
                        <button type="submit" class="btn"><x-icon name="check" class="icon-sm" /> {{ __('Save') }}</button>
                        <button type="button" class="btn btn-light" wire:click="$set('testimonialForm', false)">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        @endif
    @endif
</div>
