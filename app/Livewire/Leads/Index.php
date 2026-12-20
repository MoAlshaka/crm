<?php

namespace App\Livewire\Leads;

use App\Models\Lead;
use App\Models\User;
use App\Services\LeadConverter;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    public string $owner = '';

    public string $source = '';

    protected string $paginationTheme = 'tailwind';

    public function updating($field): void
    {
        if (in_array($field, ['search', 'status', 'owner', 'source'], true)) {
            $this->resetPage();
        }
    }

    public function convert(int $id, LeadConverter $converter): void
    {
        $lead = Lead::query()->findOrFail($id);

        try {
            $deal = $converter->convert($lead);
            $this->dispatch('toast', message: __('crm.leads.converted'));
            $this->redirectRoute('deals.edit', ['deal' => $deal->id]);
        } catch (\RuntimeException $e) {
            $this->dispatch('toast', message: $e->getMessage());
        }
    }

    public function delete(int $id): void
    {
        Lead::query()->findOrFail($id)->delete();
        $this->dispatch('toast', message: __('crm.common.deleted'));
    }

    public function render()
    {
        $leads = Lead::query()
            ->with(['owner', 'stage'])
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhere('company_name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term));
            })
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->owner !== '', fn ($q) => $q->where('owner_id', $this->owner))
            ->when($this->source !== '', fn ($q) => $q->where('source', $this->source))
            ->latest()
            ->paginate(15);

        return view('livewire.leads.index', [
            'leads' => $leads,
            'users' => User::query()->orderBy('name')->get(),
            'sources' => Lead::query()->whereNotNull('source')->distinct()->orderBy('source')->pluck('source'),
        ]);
    }
}
