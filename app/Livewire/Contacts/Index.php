<?php

namespace App\Livewire\Contacts;

use App\Models\Company;
use App\Models\Contact;
use App\Models\CustomField;
use App\Models\User;
use App\Services\CustomFieldService;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $company = '';

    public string $owner = '';

    public string $status = '';

    public string $customField = '';

    public string $customValue = '';

    protected string $paginationTheme = 'tailwind';

    public function updating($field): void
    {
        if (in_array($field, ['search', 'company', 'owner', 'status', 'customField', 'customValue'], true)) {
            $this->resetPage();
        }
    }

    public function delete(int $id): void
    {
        Contact::query()->findOrFail($id)->delete();
        $this->dispatch('toast', message: __('crm.common.deleted'));
    }

    public function render()
    {
        $query = Contact::query()
            ->with(['company', 'owner'])
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner->where('first_name', 'like', $term)
                    ->orWhere('last_name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('mobile', 'like', $term));
            })
            ->when($this->company !== '', fn ($q) => $q->where('company_id', $this->company))
            ->when($this->owner !== '', fn ($q) => $q->where('owner_id', $this->owner))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status));

        if ($this->customField !== '' && $this->customValue !== '') {
            app(CustomFieldService::class)->applyFilter($query, 'contact', (int) $this->customField, $this->customValue);
        }

        return view('livewire.contacts.index', [
            'contacts' => $query->latest()->paginate(15),
            'companies' => Company::query()->orderBy('name')->get(),
            'users' => User::query()->orderBy('name')->get(),
            'customFields' => CustomField::query()->where('entity', 'contact')->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }
}
