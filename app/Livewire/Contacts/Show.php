<?php

namespace App\Livewire\Contacts;

use App\Models\Contact;
use App\Services\CustomFieldService;
use Livewire\Component;

class Show extends Component
{
    public Contact $contact;

    public function mount(Contact $contact): void
    {
        $this->contact = $contact;
    }

    public function render()
    {
        return view('livewire.contacts.show', [
            'customValues' => app(CustomFieldService::class)->display($this->contact, 'contact'),
            'deals' => $this->contact->deals()->with('stage')->latest()->limit(10)->get(),
            'invoices' => \App\Models\Invoice::query()->where('contact_id', $this->contact->id)->latest()->limit(10)->get(),
            'quotes' => \App\Models\Quote::query()->where('contact_id', $this->contact->id)->latest()->limit(10)->get(),
        ]);
    }
}
