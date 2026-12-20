<?php

namespace App\Livewire\Settings;

use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class Users extends Component
{
    public bool $showForm = false;

    public ?int $userId = null;

    public string $name = '';

    public string $email = '';

    public ?string $phone = null;

    public ?string $job_title = null;

    public ?string $password = null;

    public ?int $role_id = null;

    public ?int $team_id = null;

    public bool $is_active = true;

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $user = User::query()->findOrFail($id);
        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = $user->phone;
        $this->job_title = $user->job_title;
        $this->team_id = $user->team_id;
        $this->is_active = $user->is_active;
        $this->role_id = $user->roles->first()?->id;
        $this->password = null;
        $this->showForm = true;
    }

    public function save(): void
    {
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'role_id' => ['required', 'exists:roles,id'],
            'team_id' => ['nullable', 'exists:teams,id'],
            'is_active' => ['boolean'],
            'password' => [$this->userId ? 'nullable' : 'required', 'string', 'min:6'],
        ];

        $this->validate($rules);

        $tenant = current_tenant();
        $maxUsers = $tenant->plan?->max_users;

        if (! $this->userId && $maxUsers && User::query()->count() >= $maxUsers) {
            $this->addError('name', __('crm.admin.max_users').': '.$maxUsers);

            return;
        }

        $role = Role::query()->where('tenant_id', $tenant->id)->findOrFail($this->role_id);

        $data = [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'job_title' => $this->job_title,
            'team_id' => $this->team_id,
            'is_active' => $this->is_active,
        ];

        if ($this->password) {
            $data['password'] = Hash::make($this->password);
        }

        if ($this->userId) {
            $user = User::query()->findOrFail($this->userId);
            $user->update($data);
        } else {
            $user = User::create($data + [
                'tenant_id' => $tenant->id,
                'locale' => $tenant->locale,
            ]);
        }

        $user->syncRoles([$role]);

        $this->showForm = false;
        $this->resetForm();
        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    public function toggleActive(int $id): void
    {
        $user = User::query()->findOrFail($id);

        if ($user->id === Auth::id()) {
            $this->dispatch('toast', message: __('crm.common.something_wrong'));

            return;
        }

        $user->update(['is_active' => ! $user->is_active]);
        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    protected function resetForm(): void
    {
        $this->reset(['userId', 'name', 'email', 'phone', 'job_title', 'password', 'role_id', 'team_id']);
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.settings.users', [
            'users' => User::query()->with(['roles', 'team'])->orderBy('name')->get(),
            'roles' => Role::query()->where('tenant_id', current_tenant()->id)->orderBy('label_ar')->get(),
            'teams' => Team::query()->orderBy('name')->get(),
        ]);
    }
}
