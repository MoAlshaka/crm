<?php

namespace App\Livewire\Activities;

use App\Models\Activity;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class MyDay extends Component
{
    public bool $showForm = false;

    public string $subject = '';

    public string $type = 'task';

    public string $priority = 'normal';

    public ?string $due_at = null;

    public ?string $description = '';

    public function mount(): void
    {
        $this->due_at = now()->setTime(17, 0)->format('Y-m-d\TH:i');
    }

    protected function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:180'],
            'type' => ['required', 'in:'.implode(',', Activity::TYPES)],
            'priority' => ['required', 'in:'.implode(',', Activity::PRIORITIES)],
            'due_at' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        Activity::create([
            'tenant_id' => current_tenant()->id,
            'type' => $this->type,
            'subject' => $this->subject,
            'description' => $this->description,
            'due_at' => $this->due_at,
            'priority' => $this->priority,
            'status' => 'pending',
            'owner_id' => Auth::id(),
            'created_by' => Auth::id(),
        ]);

        $this->reset(['subject', 'description', 'showForm']);
        $this->type = 'task';
        $this->priority = 'normal';
        $this->due_at = now()->setTime(17, 0)->format('Y-m-d\TH:i');
        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    public function complete(int $id): void
    {
        $activity = Activity::query()->where('owner_id', Auth::id())->findOrFail($id);
        $activity->forceFill(['status' => 'completed', 'completed_at' => now()])->save();
        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    public function reopen(int $id): void
    {
        $activity = Activity::query()->where('owner_id', Auth::id())->findOrFail($id);
        $activity->forceFill(['status' => 'pending', 'completed_at' => null])->save();
        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    public function render()
    {
        $base = Activity::query()->where('owner_id', Auth::id());

        return view('livewire.activities.my-day', [
            'overdue' => (clone $base)->whereIn('status', ['pending', 'in_progress'])->whereNotNull('due_at')->where('due_at', '<', now()->startOfDay())->orderBy('due_at')->get(),
            'today' => (clone $base)->whereIn('status', ['pending', 'in_progress'])->whereDate('due_at', today())->orderBy('due_at')->get(),
            'upcoming' => (clone $base)->whereIn('status', ['pending', 'in_progress'])->whereDate('due_at', '>', today())->whereDate('due_at', '<=', today()->addDays(7))->orderBy('due_at')->get(),
            'completed' => (clone $base)->where('status', 'completed')->whereDate('completed_at', today())->latest('completed_at')->get(),
        ]);
    }
}
