<?php

namespace App\Livewire\Settings;

use App\Models\Role;
use App\Services\RoleProvisioner;
use Livewire\Component;
use Spatie\Permission\Models\Permission;

class Roles extends Component
{
    public bool $showForm = false;

    public ?int $roleId = null;

    public string $name = '';

    public string $label_ar = '';

    public array $permissions = [];

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $role = Role::query()->where('tenant_id', $this->tenantId())->findOrFail($id);
        $this->roleId = $role->id;
        $this->name = $role->name;
        $this->label_ar = $role->label_ar ?? '';
        $this->permissions = $role->permissions->pluck('name')->all();
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_\-]+$/'],
            'label_ar' => ['required', 'string', 'max:80'],
            'permissions' => ['array'],
        ]);

        $tenant = current_tenant();

        $role = $this->roleId
            ? Role::query()->where('tenant_id', $tenant->id)->findOrFail($this->roleId)
            : new Role(['tenant_id' => $tenant->id, 'guard_name' => 'web']);

        $role->fill([
            'name' => $this->name,
            'label_ar' => $this->label_ar,
            'guard_name' => 'web',
            'tenant_id' => $tenant->id,
        ])->save();

        $role->syncPermissions($this->permissions);

        $this->showForm = false;
        $this->resetForm();
        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    public function delete(int $id): void
    {
        $role = Role::query()->where('tenant_id', $this->tenantId())->findOrFail($id);

        if ($role->is_system) {
            $this->dispatch('toast', message: __('crm.common.something_wrong'));

            return;
        }

        $role->delete();
        $this->dispatch('toast', message: __('crm.common.deleted'));
    }

    /**
     * The roles screen is the one place where a missing tenant context used to
     * surface as "Attempt to read property 'id' on null". Fail as a clean 403
     * instead, so a broken context can never turn into a 500 on this page.
     */
    protected function tenantId(): int
    {
        $tenant = current_tenant();

        abort_unless($tenant, 403, __('crm.auth.no_tenant'));

        return $tenant->id;
    }

    protected function resetForm(): void
    {
        $this->reset(['roleId', 'name', 'label_ar', 'permissions']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.settings.roles', [
            'roles' => Role::query()->where('tenant_id', $this->tenantId())->withCount(['permissions', 'users'])->orderBy('id')->get(),
            'groups' => RoleProvisioner::groups(),
        ]);
    }
}
