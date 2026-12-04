<?php

namespace App\Livewire\Admin;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Every login (owner or staff) can change their own name and password here.
 */
#[Layout('layouts::admin')]
class MyAccount extends Component
{
    public string $name = '';

    public string $current_password = '';

    public string $new_password = '';

    public string $new_password_confirmation = '';

    public function mount(): void
    {
        $this->name = Auth::user()->name;
    }

    public function saveName(): void
    {
        $this->validate(['name' => ['required', 'string', 'max:100']]);
        Auth::user()->update(['name' => $this->name]);
        session()->flash('ok', __('Saved.'));
    }

    public function changePassword(): void
    {
        $this->validate([
            'current_password' => ['required', 'current_password'],
            'new_password' => ['required', 'confirmed', Password::min(8)],
        ]);

        Auth::user()->update(['password' => $this->new_password]);
        $this->reset('current_password', 'new_password', 'new_password_confirmation');
        session()->flash('ok', __('Password changed.'));
    }

    public function render(): View
    {
        return view('livewire.admin.my-account')->title(__('My account'));
    }
}
