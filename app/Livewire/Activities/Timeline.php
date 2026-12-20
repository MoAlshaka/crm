<?php

namespace App\Livewire\Activities;

use App\Models\Activity;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Timeline extends Component
{
    public string $recordType = '';

    public int $recordId = 0;

    public string $note = '';

    public function mount(string $recordType, int $recordId): void
    {
        $this->recordType = $recordType;
        $this->recordId = $recordId;
    }

    public function addNote(): void
    {
        $this->validate(['note' => ['required', 'string', 'max:2000']]);

        Activity::create([
            'tenant_id' => current_tenant()->id,
            'type' => 'note',
            'subject' => mb_substr($this->note, 0, 120),
            'description' => $this->note,
            'status' => 'completed',
            'completed_at' => now(),
            'priority' => 'normal',
            'owner_id' => Auth::id(),
            'created_by' => Auth::id(),
            'activityable_type' => $this->recordType,
            'activityable_id' => $this->recordId,
        ]);

        $this->note = '';
        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    public function render()
    {
        $activities = Activity::query()
            ->with('owner')
            ->where('activityable_type', $this->recordType)
            ->where('activityable_id', $this->recordId)
            ->latest()
            ->limit(50)
            ->get();

        $audits = AuditLog::query()
            ->where('auditable_type', $this->recordType)
            ->where('auditable_id', $this->recordId)
            ->latest()
            ->limit(50)
            ->get();

        return view('livewire.activities.timeline', [
            'activities' => $activities,
            'audits' => $audits,
        ]);
    }
}
