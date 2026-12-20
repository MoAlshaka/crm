<?php

namespace App\Livewire\Settings;

use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class Company extends Component
{
    use WithFileUploads;

    public string $name = '';

    public ?string $legal_name = null;

    public ?string $email = null;

    public ?string $phone = null;

    public ?string $website = null;

    public ?string $address = null;

    public ?string $city = null;

    public string $country = 'مصر';

    public ?string $tax_number = null;

    public string $currency = 'EGP';

    public string $timezone = 'Africa/Cairo';

    public string $locale = 'ar';

    public string $invoice_prefix = 'INV';

    public string $quote_prefix = 'QTN';

    public ?string $default_tax_rate = '14';

    public $logo = null;

    public function mount(): void
    {
        $tenant = current_tenant();
        $this->fill($tenant->only([
            'name', 'legal_name', 'email', 'phone', 'website', 'address', 'city', 'country',
            'tax_number', 'currency', 'timezone', 'locale', 'invoice_prefix', 'quote_prefix',
        ]));
        $this->default_tax_rate = (string) $tenant->default_tax_rate;
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:180'],
            'legal_name' => ['nullable', 'string', 'max:180'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'string', 'max:200'],
            'address' => ['nullable', 'string', 'max:200'],
            'city' => ['nullable', 'string', 'max:80'],
            'country' => ['required', 'string', 'max:80'],
            'tax_number' => ['nullable', 'string', 'max:60'],
            'currency' => ['required', 'string', 'max:8'],
            'timezone' => ['required', 'string', 'max:60'],
            'locale' => ['required', 'in:ar,en'],
            'invoice_prefix' => ['required', 'string', 'max:10'],
            'quote_prefix' => ['required', 'string', 'max:10'],
            'default_tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $tenant = current_tenant();
        $data = [
            'name' => $this->name,
            'legal_name' => $this->legal_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'website' => $this->website,
            'address' => $this->address,
            'city' => $this->city,
            'country' => $this->country,
            'tax_number' => $this->tax_number,
            'currency' => $this->currency,
            'timezone' => $this->timezone,
            'locale' => $this->locale,
            'invoice_prefix' => $this->invoice_prefix,
            'quote_prefix' => $this->quote_prefix,
            'default_tax_rate' => $this->default_tax_rate,
        ];

        if ($this->logo) {
            $path = $this->logo->store('logos', 'public');
            $data['logo_path'] = $path;
        }

        $tenant->update($data);

        app(\App\Support\TenantContext::class)->set($tenant->fresh());
        $this->logo = null;

        session()->flash('status', __('crm.settings.saved'));
    }

    public function render()
    {
        return view('livewire.settings.company', [
            'tenant' => current_tenant(),
        ]);
    }
}
