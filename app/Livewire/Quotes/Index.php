<?php

namespace App\Livewire\Quotes;

use App\Models\Quote;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    protected string $paginationTheme = 'tailwind';

    public function updating($field): void
    {
        if (in_array($field, ['search', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function markStatus(int $id, string $status): void
    {
        $quote = Quote::query()->findOrFail($id);
        $data = ['status' => $status];
        if ($status === 'sent') {
            $data['sent_at'] = now();
        }
        if ($status === 'accepted') {
            $data['accepted_at'] = now();
        }
        $quote->update($data);
        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    public function delete(int $id): void
    {
        Quote::query()->findOrFail($id)->delete();
        $this->dispatch('toast', message: __('crm.common.deleted'));
    }

    public function render()
    {
        $quotes = Quote::query()
            ->with(['company', 'contact', 'owner'])
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner->where('number', 'like', $term)->orWhere('notes', 'like', $term));
            })
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->latest()
            ->paginate(15);

        return view('livewire.quotes.index', ['quotes' => $quotes]);
    }
}
