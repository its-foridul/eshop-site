<form wire:submit="login" class="card login-card">
    <div class="card-body stack" style="padding:28px">
        <div class="center">
            @if (settings()->get('login_logo') === 'upload' && settings()->get('logo'))
                <img src="{{ asset('storage/'.settings()->get('logo')) }}" alt="{{ settings()->localized('site_name') }}" class="login-logo-img">
            @else
                <x-ostad-logo style="margin:4px auto 14px" />
            @endif
            <h1 class="sr-only">{{ settings()->localized('site_name') }}</h1>
            <p class="login-title">{{ __('Admin login') }}</p>
        </div>
        <label class="field">
            <span class="label">{{ __('Email') }}</span>
            <input type="email" wire:model="email" class="input @error('email') is-invalid @enderror" autocomplete="username" autofocus>
            @error('email')<p class="error">{{ $message }}</p>@enderror
        </label>
        <label class="field">
            <span class="label">{{ __('Password') }}</span>
            <input type="password" wire:model="password" class="input" autocomplete="current-password">
        </label>
        <label class="check small"><input type="checkbox" wire:model="remember"> {{ __('Keep me logged in') }}</label>
        <button type="submit" class="btn btn-lg btn-block" wire:loading.attr="disabled">{{ __('Log in') }}</button>
    </div>
</form>
