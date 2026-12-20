<?php

namespace App\Livewire\Leads;

use App\Models\Lead;
use App\Services\CustomFieldService;
use App\Services\LeadConverter;
use Livewire\Component;

class Show extends Component
{
    public Lead $lead;

    public function mount(Lead $lead): void
    {
        $this->lead = $lead;
    }

    public function convert(LeadConverter $converter): void
    {
        abort_unless(auth()->user()->can('leads.convert'), 403);

        try {
            $deal = $converter->convert($this->lead);
            $this->dispatch('toast', message: __('crm.leads.converted'));
            $this->redirectRoute('deals.edit', ['deal' => $deal->id]);
        } catch (\RuntimeException $e) {
            $this->dispatch('toast', message: $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.leads.show', [
            'customValues' => app(CustomFieldService::class)->display($this->lead, 'lead'),
        ]);
    }
}
