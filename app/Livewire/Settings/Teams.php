<?php

namespace App\Livewire\Settings;

use App\Models\Team;
use App\Models\User;
use Livewire\Component;

class Teams extends Component
{
    public bool $showForm = false;

    public ?int $teamId = null;

    public string $name = '';

    public ?int $manager_id = null;

    public ?string $description = null;

    public bool $is_active = true;

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $team = Team::query()->findOrFail($id);
        $this->teamId = $team->id;
        $this->name = $team->name;
        $this->manager_id = $team->manager_id;
        $this->description = $team->description;
        $this->is_active = $team->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'manager_id' => ['nullable', 'exists:users,id'],
            'description' => ['nullable', 'string', 'max:200'],
            'is_active' => ['boolean'],
        ]);

        $data = [
            'name' => $this->name,
            'manager_id' => $this->manager_id,
            'description' => $this->description,
            'is_active' => $this->is_active,
        ];

        if ($this->teamId) {
            Team::query()->findOrFail($this->teamId)->update($data);
        } else {
            Team::create($data + ['tenant_id' => current_tenant()->id]);
        }

        $this->showForm = false;
        $this->resetForm();
        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    public function addMember(int $teamId, int $userId): void
    {
        $team = Team::query()->findOrFail($teamId);
        User::query()->findOrFail($userId)->update(['team_id' => $team->id]);
        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    public function removeMember(int $userId): void
    {
        User::query()->findOrFail($userId)->update(['team_id' => null]);
        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    public function delete(int $id): void
    {
        Team::query()->findOrFail($id)->delete();
        $this->dispatch('toast', message: __('crm.common.deleted'));
    }

    protected function resetForm(): void
    {
        $this->reset(['teamId', 'name', 'manager_id', 'description']);
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.settings.teams', [
            'teams' => Team::query()->with(['manager', 'members'])->orderBy('name')->get(),
            'users' => User::query()->orderBy('name')->get(),
            'unassigned' => User::query()->whereNull('team_id')->orderBy('name')->get(),
        ]);
    }
}
