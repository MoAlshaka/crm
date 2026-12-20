<?php

namespace App\Livewire\Invoices;

use App\Models\Invoice;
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

    public function delete(int $id): void
    {
        $invoice = Invoice::query()->findOrFail($id);
        $invoice->payments()->delete();
        $invoice->delete();
        $this->dispatch('toast', message: __('crm.common.deleted'));
    }

    public function render()
    {
        $invoices = Invoice::query()
            ->with(['company', 'contact'])
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner->where('number', 'like', $term));
            })
            ->when($this->status !== '', function ($q) {
                if ($this->status === 'overdue') {
                    $q->whereNotIn('status', ['paid', 'cancelled'])
                        ->whereNotNull('due_date')
                        ->whereDate('due_date', '<', today());
                } else {
                    $q->where('status', $this->status);
                }
            })
            ->latest()
            ->paginate(15);

        return view('livewire.invoices.index', [
            'invoices' => $invoices,
            'outstanding' => (float) Invoice::query()->whereNotIn('status', ['paid', 'cancelled'])->sum('balance'),
        ]);
    }
}
