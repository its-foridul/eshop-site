<div class="stack" style="--gap:16px; max-width:900px">
    <form wire:submit="save" class="stack" style="--gap:16px">
        {{-- Shop info --}}
        <section class="card">
            <div class="card-head"><h2 class="card-title">{{ __('Website info') }}</h2></div>
            <div class="card-body form-grid cols-2">
                <label class="field"><span class="label">{{ __('Website name (English)') }} *</span>
                    <input type="text" wire:model="form.site_name" class="input @error('form.site_name') is-invalid @enderror">
                    @error('form.site_name')<p class="error">{{ $message }}</p>@enderror
                </label>
                <label class="field"><span class="label">{{ __('Website name (Bangla)') }}</span>
                    <input type="text" wire:model="form.site_name_bn" class="input"></label>
                <label class="field"><span class="label">{{ __('Short line (English)') }}</span>
                    <input type="text" wire:model="form.tagline" class="input"></label>
                <label class="field"><span class="label">{{ __('Short line (Bangla)') }}</span>
                    <input type="text" wire:model="form.tagline_bn" class="input"></label>
                <label class="field"><span class="label">{{ __('Phone') }}</span>
                    <input type="tel" wire:model="form.phone" class="input" placeholder="01XXXXXXXXX"></label>
                <label class="field"><span class="label">WhatsApp</span>
                    <input type="tel" wire:model="form.whatsapp" class="input" placeholder="01XXXXXXXXX">
                    <p class="hint">{{ __('Shows a WhatsApp button on the website.') }}</p></label>
                <label class="field"><span class="label">{{ __('Email') }}</span>
                    <input type="email" wire:model="form.email" class="input">
                    @error('form.email')<p class="error">{{ $message }}</p>@enderror</label>
                <label class="field"><span class="label">{{ __('Facebook page link') }}</span>
                    <input type="url" wire:model="form.facebook_url" class="input" placeholder="https://facebook.com/...">
                    @error('form.facebook_url')<p class="error">{{ $message }}</p>@enderror</label>
                <label class="field"><span class="label">{{ __('Shop address (English)') }}</span>
                    <input type="text" wire:model="form.address" class="input"></label>
                <label class="field"><span class="label">{{ __('Shop address (Bangla)') }}</span>
                    <input type="text" wire:model="form.address_bn" class="input"></label>
                <label class="field"><span class="label">{{ __('Website language for new visitors') }}</span>
                    <select wire:model="form.default_locale" class="select"><option value="bn">বাংলা</option><option value="en">English</option></select></label>
            </div>
        </section>

        {{-- Logo and banner --}}
        <section class="card">
            <div class="card-head"><h2 class="card-title">{{ __('Logo and banner') }}</h2></div>
            <div class="card-body form-grid cols-2">
                <div class="field">
                    <span class="label">{{ __('Logo') }}</span>
                    @if ($logo)
                        <img src="{{ $logo->temporaryUrl() }}" alt="" style="height:60px; margin-bottom:8px">
                    @elseif ($logoPath)
                        <div class="row mb-2"><img src="{{ asset('storage/'.$logoPath) }}" alt="" style="height:60px"><button type="button" class="btn btn-sm btn-ghost" style="color:var(--danger)" wire:click="removeImage('logo')">{{ __('Remove') }}</button></div>
                    @endif
                    <input type="file" wire:model="logo" accept="image/*" class="input">
                    @error('logo')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <span class="label">{{ __('Home page banner') }}</span>
                    @if ($banner)
                        <img src="{{ $banner->temporaryUrl() }}" alt="" style="height:80px; border-radius:8px; margin-bottom:8px">
                    @elseif ($bannerPath)
                        <div class="row mb-2"><img src="{{ asset('storage/'.$bannerPath) }}" alt="" style="height:80px; border-radius:8px"><button type="button" class="btn btn-sm btn-ghost" style="color:var(--danger)" wire:click="removeImage('banner')">{{ __('Remove') }}</button></div>
                    @endif
                    <input type="file" wire:model="banner" accept="image/*" class="input">
                    <p class="hint">{{ __('Wide photo, about 1600 × 500.') }}</p>
                    @error('banner')<p class="error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        {{-- Payment --}}
        <section class="card">
            <div class="card-head"><h2 class="card-title">{{ __('Payment') }}</h2></div>
            <div class="card-body stack">
                <label class="check"><input type="checkbox" wire:model="form.cod_enabled"> {{ __('Cash on delivery / pay at shop') }}</label>
                @error('form.cod_enabled')<p class="error">{{ $message }}</p>@enderror
                <div class="form-grid cols-2">
                    <label class="field"><span class="label">{{ __('bKash number') }}</span>
                        <input type="tel" wire:model="form.bkash_number" class="input" placeholder="01XXXXXXXXX">
                        <p class="hint">{{ __('Empty = bKash is off.') }}</p></label>
                    <label class="field"><span class="label">{{ __('Nagad number') }}</span>
                        <input type="tel" wire:model="form.nagad_number" class="input" placeholder="01XXXXXXXXX">
                        <p class="hint">{{ __('Empty = Nagad is off.') }}</p></label>
                    <label class="field"><span class="label">{{ __('Payment instructions (English)') }}</span>
                        <textarea wire:model="form.mobile_payment_note" class="textarea" rows="2"></textarea></label>
                    <label class="field"><span class="label">{{ __('Payment instructions (Bangla)') }}</span>
                        <textarea wire:model="form.mobile_payment_note_bn" class="textarea" rows="2"></textarea></label>
                </div>
            </div>
        </section>

        {{-- Delivery --}}
        <section class="card">
            <div class="card-head"><h2 class="card-title">{{ __('Delivery') }}</h2></div>
            <div class="card-body stack">
                <label class="check"><input type="checkbox" wire:model="form.delivery_enabled"> {{ __('Home delivery') }}</label>
                <label class="check"><input type="checkbox" wire:model="form.pickup_enabled"> {{ __('Pickup from shop') }}</label>
                @error('form.delivery_enabled')<p class="error">{{ $message }}</p>@enderror
                <div class="form-grid cols-2">
                    <label class="field"><span class="label">{{ __('Delivery charge inside Dhaka') }} (৳)</span>
                        <input type="number" min="0" wire:model="form.delivery_charge_inside" class="input"></label>
                    <label class="field"><span class="label">{{ __('Delivery charge outside Dhaka') }} (৳)</span>
                        <input type="number" min="0" wire:model="form.delivery_charge_outside" class="input"></label>
                    <label class="field"><span class="label">{{ __('Free delivery when order is over') }} (৳)</span>
                        <input type="number" min="0" wire:model="form.free_delivery_over" class="input">
                        <p class="hint">{{ __('Empty = never free.') }}</p></label>
                    <div></div>
                    <label class="field"><span class="label">{{ __('Pickup address (English)') }}</span>
                        <input type="text" wire:model="form.pickup_address" class="input"></label>
                    <label class="field"><span class="label">{{ __('Pickup address (Bangla)') }}</span>
                        <input type="text" wire:model="form.pickup_address_bn" class="input"></label>
                </div>
            </div>
        </section>

        {{-- Products --}}
        <section class="card">
            <div class="card-head"><h2 class="card-title">{{ __('Products') }}</h2></div>
            <div class="card-body stack">
                <label class="check"><input type="checkbox" wire:model="form.show_out_of_stock"> {{ __('Show out-of-stock products (marked “Out of stock”)') }}</label>
                <label class="field" style="max-width:260px"><span class="label">{{ __('Show “Only X left” when stock is at or below') }}</span>
                    <input type="number" min="0" wire:model="form.low_stock_hint" class="input"></label>
            </div>
        </section>

        {{-- Website logo and Facebook --}}
        <section class="card">
            <div class="card-head"><h2 class="card-title">{{ __('Header logo and Facebook') }}</h2></div>
            <div class="card-body form-grid cols-2">
                <label class="field"><span class="label">{{ __('Logo in the website header') }}</span>
                    <select wire:model="form.header_logo" class="select">
                        <option value="ostad">{{ __('Designed “Ostad” logo') }}</option>
                        <option value="upload">{{ __('My uploaded logo picture') }}</option>
                    </select></label>
                <label class="field"><span class="label">{{ __('Facebook Pixel ID') }}</span>
                    <input type="text" wire:model="form.fb_pixel_id" class="input @error('form.fb_pixel_id') is-invalid @enderror" inputmode="numeric" placeholder="123456789012345">
                    <p class="hint">{{ __('From Facebook Events Manager. Lets Facebook ads see visits, add-to-cart and orders. Empty = off.') }}</p>
                    @error('form.fb_pixel_id')<p class="error">{{ __('Pixel ID has only numbers.') }}</p>@enderror</label>
            </div>
        </section>

        <div><button type="submit" class="btn btn-lg" wire:loading.attr="disabled"><x-icon name="check" class="icon-sm" /> {{ __('Save settings') }}</button></div>
    </form>

    {{-- Password --}}
    <form wire:submit="changePassword" class="card">
        <div class="card-head"><h2 class="card-title">{{ __('Change my password') }}</h2></div>
        <div class="card-body form-grid cols-2">
            <label class="field span-2" style="max-width:420px"><span class="label">{{ __('Current password') }}</span>
                <input type="password" wire:model="current_password" class="input" autocomplete="current-password">
                @error('current_password')<p class="error">{{ $message }}</p>@enderror</label>
            <label class="field"><span class="label">{{ __('New password') }}</span>
                <input type="password" wire:model="new_password" class="input" autocomplete="new-password">
                @error('new_password')<p class="error">{{ $message }}</p>@enderror</label>
            <label class="field"><span class="label">{{ __('New password again') }}</span>
                <input type="password" wire:model="new_password_confirmation" class="input" autocomplete="new-password"></label>
            <div><button type="submit" class="btn btn-light">{{ __('Change password') }}</button></div>
        </div>
    </form>
</div>
