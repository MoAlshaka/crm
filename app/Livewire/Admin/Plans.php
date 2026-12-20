<?php

namespace App\Livewire\Admin;

use App\Models\Plan;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Plans extends Component
{
    public bool $showForm = false;

    public ?int $planId = null;

    public string $name = '';

    public string $code = '';

    public ?string $price_monthly = '0';

    public ?string $price_yearly = '0';

    public ?int $max_users = null;

    public ?int $max_contacts = null;

    public bool $is_active = true;

    public function create(): void
    {
        $this->reset(['planId', 'name', 'code', 'max_users', 'max_contacts']);
        $this->price_monthly = '0';
        $this->price_yearly = '0';
        $this->is_active = true;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $plan = Plan::query()->findOrFail($id);
        $this->planId = $plan->id;
        $this->name = $plan->name;
        $this->code = $plan->code;
        $this->price_monthly = (string) $plan->price_monthly;
        $this->price_yearly = (string) $plan->price_yearly;
        $this->max_users = $plan->max_users;
        $this->max_contacts = $plan->max_contacts;
        $this->is_active = $plan->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_\-]+$/'],
            'price_monthly' => ['required', 'numeric', 'min:0'],
            'price_yearly' => ['required', 'numeric', 'min:0'],
            'max_users' => ['nullable', 'integer', 'min:1'],
            'max_contacts' => ['nullable', 'integer', 'min:1'],
        ]);

        $data = [
            'name' => $this->name,
            'code' => Str::slug($this->code, '_'),
            'price_monthly' => $this->price_monthly,
            'price_yearly' => $this->price_yearly,
            'max_users' => $this->max_users,
            'max_contacts' => $this->max_contacts,
            'is_active' => $this->is_active,
        ];

        if ($this->planId) {
            Plan::query()->findOrFail($this->planId)->update($data);
        } else {
            Plan::create($data);
        }

        $this->showForm = false;
        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    public function delete(int $id): void
    {
        $plan = Plan::query()->withCount('tenants')->findOrFail($id);

        if ($plan->tenants_count > 0) {
            $this->dispatch('toast', message: __('crm.common.something_wrong'));

            return;
        }

        $plan->delete();
        $this->dispatch('toast', message: __('crm.common.deleted'));
    }

    public function render()
    {
        return view('livewire.admin.plans', [
            'plans' => Plan::query()->withCount('tenants')->orderBy('sort_order')->get(),
        ]);
    }
}
