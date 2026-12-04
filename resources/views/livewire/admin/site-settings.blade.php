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

        {{-- Which logo shows where --}}
        <section class="card" id="logos">
            <div class="card-head"><h2 class="card-title">{{ __('Logos everywhere') }}</h2></div>
            <div class="card-body stack">
                <p class="hint">{{ __('Choose the logo for each place. “My uploaded logo picture” uses the logo uploaded above; without one, the Ostad logo shows.') }}</p>
                <div class="form-grid cols-2">
                    <label class="field"><span class="label">{{ __('Website header, customer login and invoice') }}</span>
                        <select wire:model="form.header_logo" class="select">
                            <option value="ostad">{{ __('Designed “Ostad” logo') }}</option>
                            <option value="upload">{{ __('My uploaded logo picture') }}</option>
                        </select></label>
                    <label class="field"><span class="label">{{ __('Admin login page') }}</span>
                        <select wire:model="form.login_logo" class="select">
                            <option value="ostad">{{ __('Designed “Ostad” logo') }}</option>
                            <option value="upload">{{ __('My uploaded logo picture') }}</option>
                        </select></label>
                    <label class="field"><span class="label">{{ __('Admin panel menu (left side)') }}</span>
                        <select wire:model="form.admin_menu_logo" class="select">
                            <option value="name">{{ __('First letter + shop name') }}</option>
                            <option value="ostad">{{ __('Designed “Ostad” logo') }}</option>
                            <option value="upload">{{ __('My uploaded logo picture') }}</option>
                        </select></label>
                    <div class="field">
                        <span class="label">{{ __('Phone app icon') }}</span>
                        <div class="row mb-2">
                            @if ($appIcon)
                                <img src="{{ $appIcon->temporaryUrl() }}" alt="" class="app-icon-preview">
                            @else
                                <img src="{{ $appIconPath ? asset('storage/'.$appIconPath) : asset('icons/icon-192.png') }}" alt="" class="app-icon-preview">
                            @endif
                            @if ($appIconPath && ! $appIcon)
                                <button type="button" class="btn btn-sm btn-ghost" wire:click="removeImage('app_icon')">{{ __('Back to Ostad icon') }}</button>
                            @endif
                        </div>
                        <input type="file" wire:model="appIcon" accept="image/png,image/jpeg,image/webp" class="input">
                        <p class="hint">{{ __('Best a square picture of 512 × 512 px or bigger (at least 192 px). The middle is cut square if it is not. Phones that installed the app may take a few days to show a new icon.') }}</p>
                        @error('appIcon')<p class="error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>
        </section>

        {{-- Facebook --}}
        <section class="card">
            <div class="card-head"><h2 class="card-title">{{ __('Facebook') }}</h2></div>
            <div class="card-body form-grid cols-2">
                <label class="field"><span class="label">{{ __('Facebook Pixel ID') }}</span>
                    <input type="text" wire:model="form.fb_pixel_id" class="input @error('form.fb_pixel_id') is-invalid @enderror" inputmode="numeric" placeholder="123456789012345">
                    <p class="hint">{{ __('From Facebook Events Manager. Lets Facebook ads see visits, add-to-cart and orders. Empty = off.') }}</p>
                    @error('form.fb_pixel_id')<p class="error">{{ __('Pixel ID has only numbers.') }}</p>@enderror</label>
            </div>
        </section>

        <div><button type="submit" class="btn btn-lg" wire:loading.attr="disabled"><x-icon name="check" class="icon-sm" /> {{ __('Save settings') }}</button></div>
    </form>

    {{-- Courier --}}
    <form wire:submit="saveCourier" class="card" id="courier">
        <div class="card-head"><h2 class="card-title">🚚 {{ __('Courier (Steadfast)') }}</h2></div>
        <div class="card-body stack">
            <p class="hint">{{ __('Open Steadfast merchant panel → API, copy the API key and secret key here. Then you can send parcels from an order with one click, and delivered parcels are marked delivered by themselves.') }}</p>
            <div class="form-grid cols-2">
                <label class="field"><span class="label">{{ __('API key') }}</span>
                    <input type="password" wire:model="courier.api_key" class="input" autocomplete="off"></label>
                <label class="field"><span class="label">{{ __('Secret key') }}</span>
                    <input type="password" wire:model="courier.secret_key" class="input" autocomplete="off"></label>
            </div>
            <label class="field"><span class="label">{{ __('Note for every parcel (optional)') }}</span>
                <input type="text" wire:model="courier.note" class="input" placeholder="{{ __('e.g. Fragile, call before delivery') }}"></label>
            <label class="check"><input type="checkbox" wire:model="courier.auto_deliver"> {{ __('When Steadfast says delivered, mark the order delivered (and save the sale in the shop software)') }}</label>
            <details>
                <summary class="small" style="cursor:pointer">{{ __('Advanced') }}</summary>
                <label class="field mt-2"><span class="label">{{ __('API address') }}</span>
                    <input type="text" wire:model="courier.base_url" class="input @error('courier.base_url') is-invalid @enderror">
                    @error('courier.base_url')<p class="error">{{ $message }}</p>@enderror</label>
            </details>
            <div class="row wrap">
                <button type="submit" class="btn"><x-icon name="check" class="icon-sm" /> {{ __('Save courier settings') }}</button>
                <button type="button" class="btn btn-light" wire:click="testCourier" wire:loading.attr="disabled" wire:target="testCourier">{{ __('Test connection') }}</button>
            </div>
            @if ($courierResult)<div class="alert alert-info small">{{ $courierResult }}</div>@endif
        </div>
    </form>

    {{-- SMS --}}
    <form wire:submit="saveSms" class="card" id="sms">
        <div class="card-head">
            <h2 class="card-title">📱 {{ __('SMS') }}</h2>
            <label class="check"><input type="checkbox" wire:model.live="sms.enabled"> {{ __('Send SMS') }}</label>
        </div>
        <div class="card-body stack">
            <p class="hint">{{ __('Works with any Bangladeshi SMS company that gives an API link (BulkSMSBD, SSL Wireless, Alpha SMS, …). Put {phone}, {message}, {api_key} and {sender} where the link needs them.') }}</p>
            <label class="field"><span class="label">{{ __('SMS API URL') }}</span>
                <input type="text" wire:model="sms.api_url" class="input @error('sms.api_url') is-invalid @enderror" placeholder="https://bulksmsbd.net/api/smsapi?api_key={api_key}&type=text&number={phone}&senderid={sender}&message={message}">
                @error('sms.api_url')<p class="error">{{ $message }}</p>@enderror</label>
            <div class="form-grid cols-2">
                <label class="field"><span class="label">{{ __('API key') }}</span>
                    <input type="password" wire:model="sms.api_key" class="input" autocomplete="off"></label>
                <label class="field"><span class="label">{{ __('Sender ID') }}</span>
                    <input type="text" wire:model="sms.sender_id" class="input"></label>
            </div>

            <div>
                <p class="label">{{ __('Send an SMS when…') }}</p>
                <div class="form-grid cols-2">
                    @foreach ($smsEvents as $event => $to)
                        <label class="check"><input type="checkbox" wire:model="sms.events" value="{{ $event }}"> {{ __('enums.sms.'.$event) }} <span class="muted tiny">({{ $to === 'admin' ? __('to you') : __('to customer') }})</span></label>
                    @endforeach
                </div>
            </div>

            <label class="field"><span class="label">{{ __('Your mobile number(s) for new order SMS') }}</span>
                <input type="text" wire:model="sms.admin_numbers" class="input" placeholder="01711000000, 01811000000">
                <p class="hint">{{ __('Separate with commas.') }}</p></label>

            <details>
                <summary class="bold" style="cursor:pointer">✏️ {{ __('Change the SMS texts') }}</summary>
                <p class="hint mt-2">{{ __('You can use: {name} {order} {total} {track} {shop} {product} {link} {code} {phone}') }}</p>
                <div class="stack mt-2">
                    @foreach ($sms['templates'] as $event => $text)
                        <label class="field"><span class="label small">{{ __('enums.sms.'.$event) }}</span>
                            <textarea wire:model="sms.templates.{{ $event }}" class="textarea" rows="2" style="min-height:60px"></textarea>
                            @error('sms.templates.'.$event)<p class="error">{{ $message }}</p>@enderror</label>
                    @endforeach
                </div>
            </details>

            <div class="form-grid cols-2" style="border-top:1px solid var(--line); padding-top:14px">
                <p class="span-2 bold">🛡️ {{ __('Fake order warning') }}</p>
                <label class="field"><span class="label">{{ __('Warn after this many finished orders') }}</span>
                    <input type="number" min="1" wire:model="sms.fraud_min_orders" class="input"></label>
                <label class="field"><span class="label">{{ __('Warn when delivered share is below (%)') }}</span>
                    <input type="number" min="1" max="100" wire:model="sms.fraud_warn_success_below" class="input"></label>
            </div>

            <div><button type="submit" class="btn"><x-icon name="check" class="icon-sm" /> {{ __('Save SMS settings') }}</button></div>
        </div>

        <div class="card-body stack" style="border-top:1px solid var(--line)">
            <p class="bold">{{ __('Test SMS') }}</p>
            <div class="row wrap">
                <input type="tel" wire:model="testPhone" class="input @error('testPhone') is-invalid @enderror" placeholder="01XXXXXXXXX" style="max-width:220px">
                <button type="button" class="btn btn-light" wire:click="sendTestSms" wire:loading.attr="disabled" wire:target="sendTestSms">{{ __('Send test SMS') }}</button>
            </div>
            @error('testPhone')<p class="error">{{ $message }}</p>@enderror
            @if ($testResult)<div class="alert alert-info small">{{ $testResult }}</div>@endif
            <p class="hint">{{ __('Save first, then test.') }}</p>

            @if ($smsLog->isNotEmpty())
                <details>
                    <summary class="small" style="cursor:pointer">{{ __('Last SMS sent') }}</summary>
                    <table class="table mt-2">
                        @foreach ($smsLog as $row)
                            <tr>
                                <td class="nowrap small">{{ bn_digits($row->created_at->format('d M, h:i A')) }}</td>
                                <td class="small">{{ $row->phone }}</td>
                                <td class="small">{{ \Illuminate\Support\Str::limit($row->message, 60) }}</td>
                                <td><span class="badge {{ $row->status === 'sent' ? 'badge-green' : 'badge-red' }}">{{ $row->status === 'sent' ? __('Sent') : __('Failed') }}</span></td>
                            </tr>
                        @endforeach
                    </table>
                </details>
            @endif
        </div>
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
