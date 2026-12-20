<?php

namespace App\Livewire\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    public string $source = '';

    protected string $paginationTheme = 'tailwind';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('orders.view'), 403);
    }

    public function updating($field): void
    {
        if (in_array($field, ['search', 'status', 'source'], true)) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $query = Order::query()->with(['contact', 'items'])->withCount('items');

        if ($this->search !== '') {
            $term = '%'.$this->search.'%';
            $query->where(function ($builder) use ($term) {
                $builder->where('number', 'like', $term)
                    ->orWhereHas('contact', fn ($q) => $q->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhere('whatsapp', 'like', $term));
            });
        }

        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        if ($this->source !== '') {
            $query->where('source', $this->source);
        }

        return view('livewire.orders.index', [
            'orders' => $query->latest('id')->paginate(15),
            'statuses' => OrderStatus::cases(),
            'totals' => [
                'open' => Order::query()->whereIn('status', ['draft', 'pending', 'confirmed', 'processing', 'ready', 'out_for_delivery'])->count(),
                'delivered' => Order::query()->where('status', 'delivered')->count(),
                'value' => (float) Order::query()->whereNotIn('status', ['cancelled', 'returned'])->sum('grand_total'),
            ],
        ])->title(__('crm.orders.title'));
    }
}
