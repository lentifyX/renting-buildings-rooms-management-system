<?php

namespace App\Livewire\Admin;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class SettingsManager extends Component
{
    public string $brand_name = 'Blue Rent';

    public string $tagline = '';

    public string $currency_symbol = '$';

    public string $tax_rate = '0';

    public string $default_check_in_time = '14:00';

    public string $default_check_out_time = '12:00';

    public string $contact_email = '';

    public string $contact_phone = '';

    public ?string $toastMessage = null;

    public function mount(): void
    {
        $defaults = Setting::PUBLIC_DEFAULTS;

        $this->brand_name = (string) Setting::getValue('brand_name', $defaults['brand_name']);
        $this->tagline = (string) Setting::getValue('tagline', $defaults['tagline']);
        $this->currency_symbol = (string) Setting::getValue('currency_symbol', $defaults['currency_symbol']);
        $this->tax_rate = (string) Setting::getValue('tax_rate', $defaults['tax_rate']);
        $this->default_check_in_time = (string) Setting::getValue('default_check_in_time', $defaults['default_check_in_time']);
        $this->default_check_out_time = (string) Setting::getValue('default_check_out_time', $defaults['default_check_out_time']);
        $this->contact_email = (string) Setting::getValue('contact_email', $defaults['contact_email']);
        $this->contact_phone = (string) Setting::getValue('contact_phone', $defaults['contact_phone']);
    }

    public function save(): void
    {
        $validated = $this->validate(Setting::validationRules());

        foreach ($validated as $key => $value) {
            Setting::setValue($key, $value);
        }

        Cache::forget('app.settings');

        $this->toastMessage = 'System settings saved and portal cache cleared.';
    }

    public function render()
    {
        return view('livewire.admin.settings-manager');
    }
}
