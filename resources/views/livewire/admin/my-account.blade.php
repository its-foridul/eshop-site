<div class="stack" style="--gap:14px; max-width:560px">
    @if (session('ok'))
        <div class="alert alert-ok"><x-icon name="check" class="icon-sm" /> {{ session('ok') }}</div>
    @endif

    <form wire:submit="saveName" class="card">
        <div class="card-head"><h2 class="card-title">{{ __('My name') }}</h2></div>
        <div class="card-body stack">
            <p class="muted small">{{ auth()->user()->email }}</p>
            <input type="text" wire:model="name" class="input @error('name') is-invalid @enderror">
            @error('name')<p class="error">{{ $message }}</p>@enderror
            <div><button type="submit" class="btn btn-light">{{ __('Save') }}</button></div>
        </div>
    </form>

    <form wire:submit="changePassword" class="card">
        <div class="card-head"><h2 class="card-title">{{ __('Change my password') }}</h2></div>
        <div class="card-body form-grid">
            <label class="field"><span class="label">{{ __('Current password') }}</span>
                <input type="password" wire:model="current_password" class="input" autocomplete="current-password">
                @error('current_password')<p class="error">{{ $message }}</p>@enderror</label>
            <label class="field"><span class="label">{{ __('New password') }}</span>
                <input type="password" wire:model="new_password" class="input" autocomplete="new-password">
                @error('new_password')<p class="error">{{ $message }}</p>@enderror</label>
            <label class="field"><span class="label">{{ __('New password again') }}</span>
                <input type="password" wire:model="new_password_confirmation" class="input" autocomplete="new-password"></label>
            <div><button type="submit" class="btn">{{ __('Change password') }}</button></div>
        </div>
    </form>
</div>
