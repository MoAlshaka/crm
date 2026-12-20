<?php

namespace App\Livewire\Companies;

use App\Models\Company;
use App\Services\CustomFieldService;
use Livewire\Component;

class Show extends Component
{
    public Company $company;

    public function mount(Company $company): void
    {
        $this->company = $company;
    }

    public function render()
    {
        return view('livewire.companies.show', [
            'customValues' => app(CustomFieldService::class)->display($this->company, 'company'),
            'contacts' => $this->company->contacts()->orderBy('first_name')->get(),
            'deals' => $this->company->deals()->with('stage')->latest()->get(),
            'invoices' => $this->company->invoices()->latest()->limit(10)->get(),
        ]);
    }
}
