<?php

namespace App\Livewire\Admin;

use App\Services\ImageService;
use App\Services\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts::admin')]
class SiteSettings extends Component
{
    use RequiresArea, WithFileUploads;

    private const TEXT = [
        'site_name', 'site_name_bn', 'tagline', 'tagline_bn', 'phone', 'whatsapp', 'email', 'address', 'address_bn', 'facebook_url',
        'bkash_number', 'nagad_number', 'mobile_payment_note', 'mobile_payment_note_bn',
        'delivery_charge_inside', 'delivery_charge_outside', 'free_delivery_over', 'pickup_address', 'pickup_address_bn',
        'default_locale', 'low_stock_hint', 'fb_pixel_id', 'header_logo',
    ];

    private const FLAGS = ['cod_enabled', 'delivery_enabled', 'pickup_enabled', 'show_out_of_stock'];

    /** @var array<string, mixed> */
    public array $form = [];

    public $logo = null;

    public $banner = null;

    public string $current_password = '';

    public string $new_password = '';

    public string $new_password_confirmation = '';

    public function mount(Settings $settings): void
    {
        foreach (self::TEXT as $key) {
            $this->form[$key] = (string) $settings->get($key);
        }

        foreach (self::FLAGS as $key) {
            $this->form[$key] = $settings->bool($key);
        }
    }

    public function save(Settings $settings, ImageService $images): void
    {
        $this->validate([
            'form.site_name' => 'required|string|max:100',
            'form.site_name_bn' => 'nullable|string|max:100',
            'form.tagline' => 'nullable|string|max:200',
            'form.tagline_bn' => 'nullable|string|max:200',
            'form.phone' => 'nullable|string|max:20',
            'form.whatsapp' => 'nullable|string|max:20',
            'form.email' => 'nullable|email|max:100',
            'form.address' => 'nullable|string|max:255',
            'form.address_bn' => 'nullable|string|max:255',
            'form.facebook_url' => 'nullable|url|max:255',
            'form.bkash_number' => 'nullable|string|max:20',
            'form.nagad_number' => 'nullable|string|max:20',
            'form.mobile_payment_note' => 'nullable|string|max:300',
            'form.mobile_payment_note_bn' => 'nullable|string|max:300',
            'form.delivery_charge_inside' => 'required|numeric|min:0|max:100000',
            'form.delivery_charge_outside' => 'required|numeric|min:0|max:100000',
            'form.free_delivery_over' => 'nullable|numeric|min:0',
            'form.pickup_address' => 'nullable|string|max:255',
            'form.pickup_address_bn' => 'nullable|string|max:255',
            'form.default_locale' => 'required|in:bn,en',
            'form.low_stock_hint' => 'nullable|integer|min:0|max:1000',
            'form.fb_pixel_id' => ['nullable', 'regex:/^\d{6,20}$/'],
            'form.header_logo' => 'required|in:ostad,upload',
            'logo' => 'nullable|image|max:4096',
            'banner' => 'nullable|image|max:8192',
        ]);

        if (! $this->form['cod_enabled'] && ! $this->form['bkash_number'] && ! $this->form['nagad_number']) {
            $this->addError('form.cod_enabled', __('Turn on at least one payment method.'));

            return;
        }

        if (! $this->form['delivery_enabled'] && ! $this->form['pickup_enabled']) {
            $this->addError('form.delivery_enabled', __('Turn on home delivery or shop pickup.'));

            return;
        }

        $values = $this->form;

        if ($this->logo) {
            $images->delete($settings->get('logo'));
            $values['logo'] = $images->store($this->logo, 'site', 400);
        }

        if ($this->banner) {
            $images->delete($settings->get('banner'));
            $values['banner'] = $images->store($this->banner, 'site', 1800);
        }

        $settings->save($values);

        session()->flash('ok', __('Settings saved.'));
        $this->redirectRoute('admin.settings');
    }

    public function removeImage(string $key, Settings $settings, ImageService $images): void
    {
        if (in_array($key, ['logo', 'banner'], true)) {
            $images->delete($settings->get($key));
            $settings->save([$key => null]);
        }
    }

    public function changePassword(): void
    {
        $this->validate([
            'current_password' => 'required|current_password',
            'new_password' => ['required', 'confirmed', Password::min(8)],
        ]);

        Auth::user()->update(['password' => Hash::make($this->new_password)]);
        $this->reset('current_password', 'new_password', 'new_password_confirmation');

        session()->flash('ok', __('Password changed.'));
        $this->redirectRoute('admin.settings');
    }

    protected function area(): string
    {
        return 'settings';
    }

    public function render(Settings $settings): View
    {
        return view('livewire.admin.site-settings', [
            'logoPath' => $settings->get('logo'),
            'bannerPath' => $settings->get('banner'),
        ])->title(__('Settings'));
    }
}
