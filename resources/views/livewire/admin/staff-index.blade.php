<div class="stack" style="--gap:14px">
    <div class="row-between wrap">
        <p class="muted">{{ __('Give each staff member their own login and tick only what they may do.') }}</p>
        <button type="button" class="btn" wire:click="create"><x-icon name="plus" class="icon-sm" /> {{ __('New staff login') }}</button>
    </div>

    @if (session('ok'))
        <div class="alert alert-ok"><x-icon name="check" class="icon-sm" /> {{ session('ok') }}</div>
    @endif

    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Can do') }}</th>
                        <th class="center">{{ __('Login') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr wire:key="user-{{ $user->id }}" style="{{ $user->is_active ? '' : 'opacity:.55' }}">
                            <td>
                                <p class="bold">{{ $user->name }} @if ($user->id === auth()->id())<span class="muted small">({{ __('you') }})</span>@endif</p>
                                <p class="muted small">{{ $user->email }}</p>
                            </td>
                            <td>
                                @if ($user->isOwner())
                                    <span class="badge badge-brand">{{ __('Owner – everything') }}</span>
                                @else
                                    <div class="row wrap" style="gap:4px">
                                        @forelse ($user->areas() as $area)
                                            <span class="badge badge-gray">{{ \App\Enums\StaffRole::areaLabel($area) }}</span>
                                        @empty
                                            <span class="muted small">{{ __('Nothing ticked') }}</span>
                                        @endforelse
                                    </div>
                                @endif
                            </td>
                            <td class="center">
                                @if ($user->id === auth()->id())
                                    <span class="badge badge-green">{{ __('On') }}</span>
                                @else
                                    <button type="button" class="btn btn-sm {{ $user->is_active ? 'btn-light' : '' }}" wire:click="toggleActive({{ $user->id }})">
                                        {{ $user->is_active ? __('On') : __('Off') }}
                                    </button>
                                @endif
                            </td>
                            <td class="right nowrap">
                                <button type="button" class="btn btn-sm btn-light" wire:click="edit({{ $user->id }})"><x-icon name="edit" class="icon-sm" /> {{ __('Edit') }}</button>
                                @if ($user->id !== auth()->id())
                                    <button type="button" class="icon-btn" wire:click="delete({{ $user->id }})" wire:confirm="{{ __('Delete the login of :name?', ['name' => $user->name]) }}" title="{{ __('Delete') }}" style="color:var(--danger)"><x-icon name="trash" class="icon-sm" /></button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if ($editing)
        <div class="modal-back" wire:keydown.escape.window="cancel">
            <form wire:submit="save" class="modal" style="max-width:620px">
                <div class="card-head">
                    <h2 class="card-title">{{ $userId ? __('Edit login') : __('New staff login') }}</h2>
                    <button type="button" class="icon-btn" wire:click="cancel" aria-label="{{ __('Close') }}"><x-icon name="x" /></button>
                </div>
                <div class="card-body stack">
                    <div class="form-grid cols-2">
                        <label class="field">
                            <span class="label">{{ __('Name') }} *</span>
                            <input type="text" wire:model="name" class="input @error('name') is-invalid @enderror">
                            @error('name')<p class="error">{{ $message }}</p>@enderror
                        </label>
                        <label class="field">
                            <span class="label">{{ __('Email (for login)') }} *</span>
                            <input type="email" wire:model="email" class="input @error('email') is-invalid @enderror" autocomplete="off">
                            @error('email')<p class="error">{{ $message }}</p>@enderror
                        </label>
                        <label class="field span-2">
                            <span class="label">{{ __('Password') }} {{ $userId ? '' : '*' }}</span>
                            <input type="text" wire:model="password" class="input @error('password') is-invalid @enderror" autocomplete="new-password" placeholder="{{ $userId ? __('Leave empty to keep the old password') : __('At least 8 characters') }}">
                            @error('password')<p class="error">{{ $message }}</p>@enderror
                        </label>
                    </div>

                    <div>
                        <p class="label">{{ __('Type') }}</p>
                        <div class="choice cols-2">
                            <label class="choice-card {{ $role === 'staff' ? 'is-on' : '' }}">
                                <input type="radio" wire:model.live="role" value="staff"><span class="dot"></span>
                                <span><span class="bold">{{ __('Staff') }}</span><br><span class="muted small">{{ __('Only what you tick below') }}</span></span>
                            </label>
                            <label class="choice-card {{ $role === 'owner' ? 'is-on' : '' }}">
                                <input type="radio" wire:model.live="role" value="owner"><span class="dot"></span>
                                <span><span class="bold">{{ __('Owner') }}</span><br><span class="muted small">{{ __('Everything, including staff logins') }}</span></span>
                            </label>
                        </div>
                        @error('role')<p class="error">{{ $message }}</p>@enderror
                    </div>

                    @if ($role === 'staff')
                        <div>
                            <div class="row-between wrap mb-2">
                                <p class="label" style="margin:0">{{ __('What can this person do?') }}</p>
                                <span class="row wrap" style="gap:6px">
                                    <span class="muted small">{{ __('Quick fill:') }}</span>
                                    <button type="button" class="btn btn-sm btn-light" wire:click="usePreset('order_staff')">{{ __('Order staff') }}</button>
                                    <button type="button" class="btn btn-sm btn-light" wire:click="usePreset('product_staff')">{{ __('Product staff') }}</button>
                                </span>
                            </div>
                            <div class="stack" style="--gap:8px">
                                @foreach ($areas as $area)
                                    <label class="choice-card {{ in_array($area, $permissions, true) ? 'is-on' : '' }}" style="align-items:center">
                                        <input type="checkbox" wire:model.live="permissions" value="{{ $area }}" style="position:static; opacity:1; pointer-events:auto; width:18px; height:18px; accent-color:var(--brand)">
                                        <span>
                                            <span class="bold">{{ \App\Enums\StaffRole::areaLabel($area) }}</span><br>
                                            <span class="muted small">{{ \App\Enums\StaffRole::areaHint($area) }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($userId !== auth()->id())
                        <label class="check"><input type="checkbox" wire:model="is_active"> {{ __('Login is on (untick to block this person)') }}</label>
                    @endif
                </div>
                <div class="card-body row" style="border-top:1px solid var(--line)">
                    <button type="submit" class="btn" wire:loading.attr="disabled"><x-icon name="check" class="icon-sm" /> {{ __('Save') }}</button>
                    <button type="button" class="btn btn-light" wire:click="cancel">{{ __('Cancel') }}</button>
                </div>
            </form>
        </div>
    @endif
</div>
