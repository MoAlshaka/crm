<?php

namespace App\Livewire\Companies;

use App\Models\Company;
use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $owner = '';

    public string $industry = '';

    protected string $paginationTheme = 'tailwind';

    public function updating($field): void
    {
        if (in_array($field, ['search', 'owner', 'industry'], true)) {
            $this->resetPage();
        }
    }

    public function delete(int $id): void
    {
        Company::query()->findOrFail($id)->delete();
        $this->dispatch('toast', message: __('crm.common.deleted'));
    }

    public function render()
    {
        $companies = Company::query()
            ->with('owner')
            ->withCount(['contacts', 'deals'])
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('tax_number', 'like', $term));
            })
            ->when($this->owner !== '', fn ($q) => $q->where('owner_id', $this->owner))
            ->when($this->industry !== '', fn ($q) => $q->where('industry', $this->industry))
            ->latest()
            ->paginate(15);

        return view('livewire.companies.index', [
            'companies' => $companies,
            'users' => User::query()->orderBy('name')->get(),
            'industries' => Company::query()->whereNotNull('industry')->distinct()->orderBy('industry')->pluck('industry'),
        ]);
    }
}
