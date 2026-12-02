<form wire:submit="login" class="card login-card">
    <div class="card-body stack" style="padding:28px">
        <div class="center">
            <span class="brand-mark" style="margin:0 auto 10px">{{ mb_strtoupper(mb_substr(settings()->localized('site_name'), 0, 1)) }}</span>
            <h1 class="section-title">{{ settings()->localized('site_name') }}</h1>
            <p class="muted">{{ __('Admin login') }}</p>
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
