<?php

namespace App\Livewire\Settings;

use App\Models\AuditLog;
use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;

class Audit extends Component
{
    use WithPagination;

    public string $event = '';

    public string $entityType = '';

    public string $user = '';

    public string $from = '';

    public string $to = '';

    public string $search = '';

    public ?int $expanded = null;

    protected string $paginationTheme = 'tailwind';

    public function updating($field): void
    {
        if (in_array($field, ['event', 'entityType', 'user', 'from', 'to', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function toggle(int $id): void
    {
        $this->expanded = $this->expanded === $id ? null : $id;
    }

    public function render()
    {
        $logs = AuditLog::query()
            ->where('tenant_id', current_tenant()->id)
            ->when($this->event !== '', fn ($q) => $q->where('event', $this->event))
            ->when($this->entityType !== '', fn ($q) => $q->where('auditable_type', $this->entityType))
            ->when($this->user !== '', fn ($q) => $q->where('user_id', $this->user))
            ->when($this->from !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->from))
            ->when($this->to !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->to))
            ->when($this->search !== '', fn ($q) => $q->where('user_name', 'like', '%'.$this->search.'%'))
            ->latest()
            ->paginate(25);

        return view('livewire.settings.audit', [
            'logs' => $logs,
            'users' => User::query()->orderBy('name')->get(),
            'types' => AuditLog::query()->where('tenant_id', current_tenant()->id)->distinct()->orderBy('auditable_type')->pluck('auditable_type'),
        ]);
    }
}
