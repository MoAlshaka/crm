<?php

namespace App\Livewire\Companies;

use App\Models\Company;
use App\Models\User;
use App\Services\CustomFieldService;
use App\Services\DuplicateDetector;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Form extends Component
{
    public ?Company $company = null;

    public string $name = '';

    public ?string $name_en = null;

    public ?string $industry = null;

    public ?string $website = null;

    public ?string $phone = null;

    public ?string $email = null;

    public ?string $address = null;

    public ?string $city = null;

    public ?string $country = null;

    public ?string $tax_number = null;

    public ?int $employees_count = null;

    public ?string $annual_revenue = null;

    public ?int $owner_id = null;

    public ?string $source = null;

    public ?string $notes = null;

    public bool $is_active = true;

    public array $custom = [];

    public array $duplicates = [];

    public bool $duplicateAck = false;

    public function mount(?Company $company = null): void
    {
        if ($company && $company->exists) {
            $this->company = $company;
            $this->fill($company->only([
                'name', 'name_en', 'industry', 'website', 'phone', 'email', 'address', 'city',
                'country', 'tax_number', 'employees_count', 'annual_revenue', 'owner_id',
                'source', 'notes', 'is_active',
            ]));
            $this->custom = app(CustomFieldService::class)->values($company, 'company');
        } else {
            $this->owner_id = Auth::id();
        }
    }

    protected function rules(): array
    {
        return array_merge([
            'name' => ['required', 'string', 'max:180'],
            'name_en' => ['nullable', 'string', 'max:180'],
            'industry' => ['nullable', 'string', 'max:80'],
            'website' => ['nullable', 'string', 'max:200'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:200'],
            'city' => ['nullable', 'string', 'max:80'],
            'country' => ['nullable', 'string', 'max:80'],
            'tax_number' => ['nullable', 'string', 'max:60'],
            'employees_count' => ['nullable', 'integer', 'min:0'],
            'annual_revenue' => ['nullable', 'numeric', 'min:0'],
            'owner_id' => ['required', 'exists:users,id'],
            'source' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['boolean'],
        ], app(CustomFieldService::class)->rules('company'));
    }

    public function save(DuplicateDetector $detector): void
    {
        $this->validate();

        if (! $this->duplicateAck) {
            $matches = $detector->companies([
                'name' => $this->name,
                'email' => $this->email,
                'phone' => $this->phone,
                'tax_number' => $this->tax_number,
            ], $this->company?->id);

            if ($matches->isNotEmpty()) {
                $this->duplicates = $matches->all();

                return;
            }
        }

        $data = [
            'name' => $this->name,
            'name_en' => $this->name_en,
            'industry' => $this->industry,
            'website' => $this->website,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'city' => $this->city,
            'country' => $this->country,
            'tax_number' => $this->tax_number,
            'employees_count' => $this->employees_count,
            'annual_revenue' => $this->annual_revenue ?: 0,
            'owner_id' => $this->owner_id,
            'source' => $this->source,
            'notes' => $this->notes,
            'is_active' => $this->is_active,
        ];

        if ($this->company) {
            $this->company->update($data);
            $company = $this->company;
        } else {
            $company = Company::create($data + [
                'tenant_id' => current_tenant()->id,
                'created_by' => Auth::id(),
            ]);
        }

        app(CustomFieldService::class)->save($company, 'company', $this->custom);

        session()->flash('status', __('crm.common.saved_success'));
        $this->redirectRoute('companies.show', ['company' => $company->id]);
    }

    public function render()
    {
        return view('livewire.companies.form', [
            'users' => User::query()->orderBy('name')->get(),
        ]);
    }
}
