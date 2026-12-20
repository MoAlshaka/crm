<?php

namespace App\Livewire\Admin;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantProvisioner;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class Companies extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public bool $showForm = false;

    public string $name = '';

    public string $slug = '';

    public ?string $companyEmail = null;

    public ?string $companyPhone = null;

    public ?int $plan_id = null;

    public int $trial_days = 14;

    public string $owner_name = '';

    public string $owner_email = '';

    public string $owner_password = '';

    protected string $paginationTheme = 'tailwind';

    public function updating($field): void
    {
        if (in_array($field, ['search', 'statusFilter'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        $this->reset(['name', 'slug', 'companyEmail', 'companyPhone', 'plan_id', 'owner_name', 'owner_email', 'owner_password']);
        $this->trial_days = 14;
        $this->plan_id = Plan::query()->where('is_active', true)->orderBy('sort_order')->value('id');
        $this->showForm = true;
    }

    public function updatedName($value): void
    {
        $this->slug = Str::slug($value);
    }

    public function save(TenantProvisioner $provisioner): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9\-]+$/', 'unique:tenants,slug'],
            'companyEmail' => ['nullable', 'email', 'max:150'],
            'companyPhone' => ['nullable', 'string', 'max:40'],
            'plan_id' => ['nullable', 'exists:plans,id'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'owner_name' => ['required', 'string', 'max:150'],
            'owner_email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'owner_password' => ['required', 'string', 'min:6'],
        ]);

        $tenant = Tenant::create([
            'name' => $this->name,
            'slug' => $this->slug,
            'email' => $this->companyEmail,
            'phone' => $this->companyPhone,
            'plan_id' => $this->plan_id,
            'status' => 'trial',
            'trial_ends_at' => now()->addDays($this->trial_days),
            'currency' => 'EGP',
            'timezone' => 'Africa/Cairo',
            'locale' => 'ar',
        ]);

        $provisioner->provision($tenant);

        $ownerRole = \App\Models\Role::query()->where('tenant_id', $tenant->id)->where('name', 'owner')->first();

        $owner = User::create([
            'tenant_id' => $tenant->id,
            'name' => $this->owner_name,
            'email' => $this->owner_email,
            'password' => Hash::make($this->owner_password),
            'is_active' => true,
            'locale' => 'ar',
        ]);

        if ($ownerRole) {
            $owner->syncRoles([$ownerRole]);
        }

        $this->showForm = false;
        $this->dispatch('toast', message: __('crm.admin.company_created'));
    }

    public function toggleStatus(int $id): void
    {
        $tenant = Tenant::query()->findOrFail($id);

        if ($tenant->status === 'suspended') {
            $tenant->update(['status' => 'active', 'suspended_at' => null, 'suspension_reason' => null]);
        } else {
            $tenant->update(['status' => 'suspended', 'suspended_at' => now(), 'suspension_reason' => __('crm.admin.suspended')]);
        }

        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    public function delete(int $id): void
    {
        Tenant::query()->findOrFail($id)->delete();
        $this->dispatch('toast', message: __('crm.common.deleted'));
    }

    public function render()
    {
        $tenants = Tenant::query()
            ->with('plan')
            ->withCount('users')
            ->when($this->search !== '', fn ($q) => $q->where(fn ($inner) => $inner
                ->where('name', 'like', '%'.$this->search.'%')
                ->orWhere('slug', 'like', '%'.$this->search.'%')))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->latest()
            ->paginate(15);

        return view('livewire.admin.companies', [
            'tenants' => $tenants,
            'plans' => Plan::query()->orderBy('sort_order')->get(),
        ]);
    }
}
