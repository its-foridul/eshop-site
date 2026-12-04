<div class="stack" style="--gap:14px">
    <div class="row-between wrap">
        <p class="muted">{{ __('Arrange what customers see on the home page. Changes show on the website straight away.') }}</p>
        <a href="{{ route('home') }}" target="_blank" class="btn btn-light btn-sm"><x-icon name="external" class="icon-sm" /> {{ __('View website') }}</a>
    </div>

    @if (session('ok'))
        <div class="alert alert-ok"><x-icon name="check" class="icon-sm" /> {{ session('ok') }}</div>
    @endif

    <div class="tabs">
        <button type="button" wire:click="$set('tab', 'banners')" class="{{ $tab === 'banners' ? 'is-on' : '' }}">{{ __('Banners') }}</button>
        <button type="button" wire:click="$set('tab', 'sections')" class="{{ $tab === 'sections' ? 'is-on' : '' }}">{{ __('Home page sections') }}</button>
        <button type="button" wire:click="$set('tab', 'look')" class="{{ $tab === 'look' ? 'is-on' : '' }}">{{ __('Notice & colours') }}</button>
        <button type="button" wire:click="$set('tab', 'brands')" class="{{ $tab === 'brands' ? 'is-on' : '' }}">{{ __('Brands') }}</button>
        <a href="{{ route('admin.categories') }}" class="row" style="padding:10px 14px; font-weight:600; color:var(--muted)">{{ __('Menu & categories') }} →</a>
    </div>

    {{-- ================= Banners ================= --}}
    @if ($tab === 'banners')
        <form wire:submit="addBanner" class="card">
            <div class="card-head"><h2 class="card-title">{{ __('Add a banner') }}</h2></div>
            <div class="card-body form-grid cols-2">
                <label class="field">
                    <span class="label">{{ __('Where') }}</span>
                    <select wire:model.live="bannerPosition" class="select">
                        @foreach ($positions as $position)
                            <option value="{{ $position->value }}">{{ $position->label() }}</option>
                        @endforeach
                    </select>
                    <p class="hint">{{ \App\Enums\BannerPosition::from($bannerPosition)->hint() }}</p>
                </label>
                <div class="field">
                    <span class="label">{{ __('Picture') }} *</span>
                    @if ($bannerImage)
                        <img src="{{ $bannerImage->temporaryUrl() }}" alt="" style="max-height:90px; border-radius:8px; margin-bottom:8px">
                    @endif
                    <input type="file" wire:model="bannerImage" accept="image/*" class="input @error('bannerImage') is-invalid @enderror">
                    <p wire:loading wire:target="bannerImage" class="hint">{{ __('Uploading…') }}</p>
                    @error('bannerImage')<p class="error">{{ $message }}</p>@enderror
                </div>
                <label class="field">
                    <span class="label">{{ __('Title (optional, not shown on the picture)') }}</span>
                    <input type="text" wire:model="bannerTitle" class="input">
                </label>
                <label class="field">
                    <span class="label">{{ __('Link (optional)') }}</span>
                    <input type="text" wire:model="bannerLink" class="input" placeholder="/category/chargers">
                    <p class="hint">{{ __('Where the picture goes when clicked: a category or product page.') }}</p>
                </label>
                <div><button type="submit" class="btn" wire:loading.attr="disabled"><x-icon name="plus" class="icon-sm" /> {{ __('Add banner') }}</button></div>
            </div>
        </form>

        @foreach ($positions as $position)
            @php
                $list = $banners->get($position->value, collect());
            @endphp
            <section class="card">
                <div class="card-head">
                    <h2 class="card-title">{{ $position->label() }}</h2>
                    <span class="muted small">{{ __(':count picture(s)', ['count' => bn_digits($list->count())]) }}</span>
                </div>
                @if ($list->isEmpty())
                    <div class="card-body muted small">{{ __('No pictures yet.') }} {{ $position->hint() }}</div>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <tbody>
                                @foreach ($list as $banner)
                                    <tr wire:key="banner-{{ $banner->id }}" style="{{ $banner->is_active ? '' : 'opacity:.55' }}">
                                        <td style="width:150px"><img src="{{ $banner->imageUrl() }}" alt="" style="width:140px; height:64px; object-fit:cover; border-radius:8px; border:1px solid var(--line)"></td>
                                        <td>
                                            <div class="form-grid cols-2" style="gap:8px">
                                                <input type="text" wire:model="bannerEdits.{{ $banner->id }}.title" class="input" placeholder="{{ __('Title') }}" style="min-height:36px">
                                                <input type="text" wire:model="bannerEdits.{{ $banner->id }}.link" class="input" placeholder="{{ __('Link') }}" style="min-height:36px">
                                            </div>
                                        </td>
                                        <td class="right nowrap">
                                            <button type="button" class="btn btn-sm btn-light" wire:click="saveBanner({{ $banner->id }})">{{ __('Save') }}</button>
                                            <button type="button" class="icon-btn" wire:click="moveBanner({{ $banner->id }}, -1)" title="{{ __('Move up') }}" @disabled($loop->first)>↑</button>
                                            <button type="button" class="icon-btn" wire:click="moveBanner({{ $banner->id }}, 1)" title="{{ __('Move down') }}" @disabled($loop->last)>↓</button>
                                            <button type="button" class="icon-btn" wire:click="toggleBanner({{ $banner->id }})" title="{{ $banner->is_active ? __('Showing – click to hide') : __('Hidden – click to show') }}" style="{{ $banner->is_active ? 'color:var(--ok)' : '' }}"><x-icon :name="$banner->is_active ? 'eye' : 'eye-off'" class="icon-sm" /></button>
                                            <button type="button" class="icon-btn" wire:click="deleteBanner({{ $banner->id }})" wire:confirm="{{ __('Delete this banner?') }}" title="{{ __('Delete') }}" style="color:var(--danger)"><x-icon name="trash" class="icon-sm" /></button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endforeach
    @endif

    {{-- ================= Home sections ================= --}}
    @if ($tab === 'sections')
        <section class="card">
            <div class="card-head">
                <h2 class="card-title">{{ __('Home page, top to bottom') }}</h2>
                <span class="muted small">{{ __('Slider and side banners always come first.') }}</span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <tbody>
                        @foreach ($sections as $section)
                            <tr wire:key="section-{{ $section->id }}" style="{{ $section->is_active ? '' : 'opacity:.55' }}">
                                <td class="nowrap" style="width:1%">
                                    <button type="button" class="icon-btn" wire:click="moveSection({{ $section->id }}, -1)" title="{{ __('Move up') }}" @disabled($loop->first)>↑</button>
                                    <button type="button" class="icon-btn" wire:click="moveSection({{ $section->id }}, 1)" title="{{ __('Move down') }}" @disabled($loop->last)>↓</button>
                                </td>
                                <td>
                                    <p class="bold">{{ $section->heading() }}</p>
                                    <p class="muted tiny">{{ $section->type->label() }}@if ($section->category) · {{ $section->category->label() }}@endif</p>
                                    <details class="mt-1">
                                        <summary class="small" style="cursor:pointer; color:var(--brand)">{{ __('Change title / count') }}</summary>
                                        <div class="form-grid cols-2 mt-2" style="gap:8px; max-width:640px">
                                            <input type="text" wire:model="sectionEdits.{{ $section->id }}.title" class="input" placeholder="{{ __('Title (English)') }}" style="min-height:36px">
                                            <input type="text" wire:model="sectionEdits.{{ $section->id }}.title_bn" class="input" placeholder="{{ __('Title (Bangla)') }}" style="min-height:36px">
                                            @if ($section->type !== \App\Enums\HomeSectionType::PromoBanners)
                                                <label class="small row">{{ __('How many to show') }}
                                                    <input type="number" min="1" max="40" wire:model="sectionEdits.{{ $section->id }}.item_limit" class="input" style="min-height:36px; width:90px">
                                                </label>
                                            @endif
                                            <div><button type="button" class="btn btn-sm" wire:click="saveSection({{ $section->id }})">{{ __('Save') }}</button></div>
                                        </div>
                                        @error("sectionEdits.{$section->id}.item_limit")<p class="error">{{ $message }}</p>@enderror
                                    </details>
                                </td>
                                <td class="right nowrap">
                                    <button type="button" class="btn btn-sm {{ $section->is_active ? 'btn-light' : '' }}" wire:click="toggleSection({{ $section->id }})">
                                        <x-icon :name="$section->is_active ? 'eye' : 'eye-off'" class="icon-sm" /> {{ $section->is_active ? __('Showing') : __('Hidden') }}
                                    </button>
                                    <button type="button" class="icon-btn" wire:click="deleteSection({{ $section->id }})" wire:confirm="{{ __('Remove this section from the home page?') }}" title="{{ __('Delete') }}" style="color:var(--danger)"><x-icon name="trash" class="icon-sm" /></button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <form wire:submit="addSection" class="card">
            <div class="card-head"><h2 class="card-title">{{ __('Add a section') }}</h2></div>
            <div class="card-body form-grid cols-2">
                <label class="field">
                    <span class="label">{{ __('Section') }}</span>
                    <select wire:model.live="sectionType" class="select @error('sectionType') is-invalid @enderror">
                        <option value="">— {{ __('Choose') }} —</option>
                        @foreach ($addableTypes as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </select>
                    @error('sectionType')<p class="error">{{ $message }}</p>@enderror
                </label>
                @if ($sectionType === \App\Enums\HomeSectionType::CategoryProducts->value)
                    <label class="field">
                        <span class="label">{{ __('Category') }}</span>
                        <select wire:model="sectionCategoryId" class="select @error('sectionCategoryId') is-invalid @enderror">
                            <option value="">— {{ __('Choose a category') }} —</option>
                            @include('partials.category-options', ['categories' => $categories])
                        </select>
                        @error('sectionCategoryId')<p class="error">{{ $message }}</p>@enderror
                    </label>
                @endif
                <div class="span-2"><button type="submit" class="btn"><x-icon name="plus" class="icon-sm" /> {{ __('Add section') }}</button></div>
            </div>
        </form>
    @endif

    {{-- ================= Brands ================= --}}
    @if ($tab === 'brands')
        <section class="card">
            <div class="card-head">
                <h2 class="card-title">{{ __('Brand logos (home page brand row)') }}</h2>
                <span class="muted small">{{ __('Brands come from your products by themselves.') }}</span>
            </div>
            @if ($brands->isEmpty())
                <div class="card-body muted">{{ __('No brands yet. Add products that have a brand in the shop software.') }}</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <tbody>
                            @foreach ($brands as $brand)
                                <tr wire:key="brand-{{ $brand->id }}" style="{{ $brand->show_on_home ? '' : 'opacity:.55' }}">
                                    <td class="nowrap" style="width:1%">
                                        <button type="button" class="icon-btn" style="width:30px;height:30px" wire:click="moveBrand({{ $brand->id }}, -1)" @disabled($loop->first) title="{{ __('Move up') }}">↑</button>
                                        <button type="button" class="icon-btn" style="width:30px;height:30px" wire:click="moveBrand({{ $brand->id }}, 1)" @disabled($loop->last) title="{{ __('Move down') }}">↓</button>
                                    </td>
                                    <td style="width:130px">
                                        <span class="brand-tile" style="height:56px; padding:6px; box-shadow:none; border:1px solid var(--line)">
                                            @if ($brand->logoUrl())<img src="{{ $brand->logoUrl() }}" alt="" style="max-height:40px">@else<span style="font-size:14px">{{ $brand->name }}</span>@endif
                                        </span>
                                    </td>
                                    <td>
                                        <p class="bold">{{ $brand->name }}</p>
                                        <label class="btn btn-sm btn-light mt-1" style="cursor:pointer">
                                            <input type="file" wire:model="brandLogos.{{ $brand->id }}" accept="image/*" class="sr-only">
                                            <x-icon name="image" class="icon-sm" /> {{ $brand->logo_path ? __('Change logo') : __('Upload logo') }}
                                        </label>
                                        <span wire:loading wire:target="brandLogos.{{ $brand->id }}" class="muted small">{{ __('Uploading…') }}</span>
                                        @if ($brand->logo_path)
                                            <button type="button" class="btn btn-sm btn-ghost" style="color:var(--danger)" wire:click="removeBrandLogo({{ $brand->id }})">{{ __('Remove') }}</button>
                                        @endif
                                        @error("brandLogos.{$brand->id}")<p class="error">{{ $message }}</p>@enderror
                                    </td>
                                    <td class="right">
                                        <button type="button" class="btn btn-sm {{ $brand->show_on_home ? 'btn-light' : '' }}" wire:click="toggleBrand({{ $brand->id }})">
                                            <x-icon :name="$brand->show_on_home ? 'eye' : 'eye-off'" class="icon-sm" /> {{ $brand->show_on_home ? __('Showing') : __('Hidden') }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
        <p class="hint">{{ __('Tip: a logo on a white or clear background looks best, about 300 × 120.') }}</p>
    @endif

    {{-- ================= Notice & colours ================= --}}
    @if ($tab === 'look')
        <form wire:submit="saveLook" class="stack" style="--gap:14px">
            <section class="card">
                <div class="card-head"><h2 class="card-title">{{ __('Moving notice line') }}</h2></div>
                <div class="card-body stack">
                    <label class="check"><input type="checkbox" wire:model="noticeEnabled"> {{ __('Show the notice line on the home page') }}</label>
                    <div class="form-grid cols-2">
                        <label class="field"><span class="label">{{ __('Notice (Bangla)') }}</span>
                            <textarea wire:model="noticeTextBn" class="textarea" rows="2" placeholder="{{ __('e.g. Free delivery in Dhaka on orders over ৳2000!') }}"></textarea></label>
                        <label class="field"><span class="label">{{ __('Notice (English)') }}</span>
                            <textarea wire:model="noticeText" class="textarea" rows="2"></textarea></label>
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card-head"><h2 class="card-title">{{ __('Colours') }}</h2></div>
                <div class="card-body stack">
                    <div class="form-grid cols-2">
                        <label class="field">
                            <span class="label">{{ __('Header colour') }}</span>
                            <span class="row"><input type="color" wire:model.live="headerColor" style="width:56px; height:42px; border:1px solid var(--line); border-radius:8px; padding:2px"> <input type="text" wire:model.live="headerColor" class="input" style="max-width:130px"></span>
                            @error('headerColor')<p class="error">{{ $message }}</p>@enderror
                        </label>
                        <label class="field">
                            <span class="label">{{ __('Button colour') }}</span>
                            <span class="row"><input type="color" wire:model.live="accentColor" style="width:56px; height:42px; border:1px solid var(--line); border-radius:8px; padding:2px"> <input type="text" wire:model.live="accentColor" class="input" style="max-width:130px"></span>
                            @error('accentColor')<p class="error">{{ $message }}</p>@enderror
                        </label>
                    </div>
                    <div>
                        <p class="label">{{ __('Ready-made colours') }}</p>
                        <div class="row wrap">
                            @foreach ([['#000000', '#f26b1d'], ['#0b1d3a', '#f59e0b'], ['#111827', '#e11d48'], ['#064e3b', '#f59e0b'], ['#1e1b4b', '#06b6d4'], ['#7f1d1d', '#facc15']] as [$h, $a])
                                <button type="button" wire:click="usePreset('{{ $h }}', '{{ $a }}')" style="border:2px solid {{ $headerColor === $h && $accentColor === $a ? 'var(--brand)' : 'var(--line)' }}; border-radius:10px; padding:0; overflow:hidden; cursor:pointer; display:flex">
                                    <span style="width:34px; height:30px; background:{{ $h }}"></span><span style="width:20px; height:30px; background:{{ $a }}"></span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div class="mt-2" style="border-radius:10px; overflow:hidden; border:1px solid var(--line); max-width:520px">
                        <div style="background:{{ $headerColor }}; color:#fff; padding:12px 14px; display:flex; align-items:center; gap:10px">
                            <b>{{ settings()->localized('site_name') }}</b>
                            <span style="flex:1; background:#fff; border-radius:999px; height:26px"></span>
                            <span style="color:{{ $accentColor }}">●</span>
                        </div>
                        <div style="height:3px; background:{{ $accentColor }}"></div>
                        <div style="padding:14px; background:#fff"><span style="background:{{ $accentColor }}; color:#fff; padding:6px 14px; border-radius:8px; font-weight:600">{{ __('Buy now') }}</span></div>
                    </div>
                    <p class="hint">{{ __('Preview') }}</p>
                </div>
            </section>

            <div><button type="submit" class="btn btn-lg"><x-icon name="check" class="icon-sm" /> {{ __('Save') }}</button></div>
        </form>
    @endif
</div>
