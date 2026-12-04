<?php

namespace App\Livewire\Admin;

use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Owner only: staff logins and what each staff member may do.
 */
#[Layout('layouts::admin')]
class StaffIndex extends Component
{
    use RequiresArea;

    public bool $editing = false;

    public ?int $userId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $role = 'staff';

    /** @var list<string> ticked areas */
    public array $permissions = [];

    public bool $is_active = true;

    public function create(): void
    {
        $this->resetForm();
        $this->permissions = StaffRole::PRESETS['order_staff'];
        $this->editing = true;
    }

    public function edit(int $id): void
    {
        $user = User::query()->findOrFail($id);

        $this->resetForm();
        $this->fill([
            'userId' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'permissions' => array_values((array) $user->permissions),
            'is_active' => $user->is_active,
        ]);
        $this->editing = true;
    }

    public function usePreset(string $preset): void
    {
        $this->permissions = StaffRole::PRESETS[$preset] ?? $this->permissions;
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->userId)],
            'password' => [$this->userId ? 'nullable' : 'required', Password::min(8)],
            'role' => ['required', Rule::enum(StaffRole::class)],
            'permissions' => ['array'],
            'permissions.*' => [Rule::in(StaffRole::AREAS)],
            'is_active' => ['boolean'],
        ], [], [
            'name' => __('Name'),
            'email' => __('Email'),
            'password' => __('Password'),
        ]);

        $isSelf = $this->userId === Auth::id();
        $role = StaffRole::from($data['role']);

        // The owner cannot lock themself out, and there is always at least one active owner.
        if ($isSelf && ($role !== StaffRole::Owner || ! $data['is_active'])) {
            throw ValidationException::withMessages(['role' => __('You cannot remove your own owner access or switch off your own login.')]);
        }

        $attributes = [
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'role' => $role,
            'permissions' => $role === StaffRole::Owner ? [] : array_values(array_unique($data['permissions'])),
            'is_active' => $data['is_active'],
        ];

        if ($data['password']) {
            $attributes['password'] = $data['password'];
        }

        $this->userId
            ? User::query()->findOrFail($this->userId)->update($attributes)
            : User::query()->create($attributes);

        $this->editing = false;
        $this->resetForm();
        session()->flash('ok', __('Saved.'));
    }

    public function toggleActive(int $id): void
    {
        abort_if($id === Auth::id(), 403);

        $user = User::query()->findOrFail($id);
        $user->update(['is_active' => ! $user->is_active]);
    }

    public function delete(int $id): void
    {
        abort_if($id === Auth::id(), 403);

        User::query()->findOrFail($id)->delete();
        session()->flash('ok', __('Login deleted.'));
    }

    public function cancel(): void
    {
        $this->editing = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset('userId', 'name', 'email', 'password', 'role', 'permissions', 'is_active');
        $this->resetValidation();
    }

    protected function area(): string
    {
        return 'staff';
    }

    public function render(): View
    {
        return view('livewire.admin.staff-index', [
            'users' => User::query()->orderByRaw("role = 'owner' desc")->orderBy('name')->get(),
            'areas' => StaffRole::AREAS,
        ])->title(__('Staff & access'));
    }
}
