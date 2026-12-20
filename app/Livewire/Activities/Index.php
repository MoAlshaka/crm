<?php

namespace App\Livewire\Activities;

use App\Models\Activity;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $typeFilter = '';

    public string $statusFilter = '';

    public string $ownerFilter = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $subject = '';

    public string $type = 'task';

    public string $priority = 'normal';

    public string $status = 'pending';

    public ?string $due_at = null;

    public ?string $description = '';

    public ?int $owner_id = null;

    public ?int $remind_minutes_before = null;

    public string $relatedType = '';

    public ?int $relatedId = null;

    protected string $paginationTheme = 'tailwind';

    public function mount(): void
    {
        $this->owner_id = Auth::id();
    }

    public function updating($field): void
    {
        if (in_array($field, ['search', 'typeFilter', 'statusFilter', 'ownerFilter'], true)) {
            $this->resetPage();
        }
    }

    protected function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:180'],
            'type' => ['required', 'in:'.implode(',', Activity::TYPES)],
            'priority' => ['required', 'in:'.implode(',', Activity::PRIORITIES)],
            'status' => ['required', 'in:'.implode(',', Activity::STATUSES)],
            'due_at' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:3000'],
            'owner_id' => ['required', 'exists:users,id'],
            'remind_minutes_before' => ['nullable', 'integer', 'min:0', 'max:10080'],
        ];
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $activity = Activity::query()->findOrFail($id);
        $this->editingId = $activity->id;
        $this->subject = $activity->subject;
        $this->type = $activity->type;
        $this->priority = $activity->priority;
        $this->status = $activity->status;
        $this->due_at = $activity->due_at?->format('Y-m-d\TH:i');
        $this->description = (string) $activity->description;
        $this->owner_id = $activity->owner_id;
        $this->remind_minutes_before = $activity->remind_minutes_before;
        $this->relatedType = (string) $activity->activityable_type;
        $this->relatedId = $activity->activityable_id;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate();

        $data = [
            'type' => $this->type,
            'subject' => $this->subject,
            'description' => $this->description,
            'due_at' => $this->due_at,
            'priority' => $this->priority,
            'status' => $this->status,
            'owner_id' => $this->owner_id,
            'remind_minutes_before' => $this->remind_minutes_before,
            'activityable_type' => $this->relatedType ?: null,
            'activityable_id' => $this->relatedType ? $this->relatedId : null,
        ];

        if ($this->status === 'completed') {
            $data['completed_at'] = now();
        }

        if ($this->remind_minutes_before && $this->due_at) {
            $data['remind_at'] = \Illuminate\Support\Carbon::parse($this->due_at)->subMinutes($this->remind_minutes_before);
            $data['reminder_sent_at'] = null;
        }

        if ($this->editingId) {
            $activity = Activity::query()->findOrFail($this->editingId);
            $activity->update($data);
        } else {
            Activity::create($data + [
                'tenant_id' => current_tenant()->id,
                'created_by' => Auth::id(),
            ]);
        }

        $this->showForm = false;
        $this->resetForm();
        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    public function delete(int $id): void
    {
        Activity::query()->findOrFail($id)->delete();
        $this->dispatch('toast', message: __('crm.common.deleted'));
    }

    public function complete(int $id): void
    {
        Activity::query()->findOrFail($id)->forceFill(['status' => 'completed', 'completed_at' => now()])->save();
    }

    protected function resetForm(): void
    {
        $this->reset(['editingId', 'subject', 'description', 'due_at', 'remind_minutes_before', 'relatedId', 'relatedType']);
        $this->type = 'task';
        $this->priority = 'normal';
        $this->status = 'pending';
        $this->owner_id = Auth::id();
        $this->resetValidation();
    }

    public function render()
    {
        $activities = Activity::query()
            ->with(['owner', 'activityable'])
            ->when($this->search !== '', fn ($q) => $q->where('subject', 'like', '%'.$this->search.'%'))
            ->when($this->typeFilter !== '', fn ($q) => $q->where('type', $this->typeFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->ownerFilter !== '', fn ($q) => $q->where('owner_id', $this->ownerFilter))
            ->orderByRaw('case when due_at is null then 1 else 0 end')
            ->orderBy('due_at')
            ->paginate(15);

        return view('livewire.activities.index', [
            'activities' => $activities,
            'users' => User::query()->orderBy('name')->get(),
            'relatedOptions' => $this->relatedOptions(),
        ]);
    }

    protected function relatedOptions(): array
    {
        return match ($this->relatedType) {
            'contact' => Contact::query()->orderBy('first_name')->limit(300)->get()->mapWithKeys(fn ($c) => [$c->id => $c->fullName()])->all(),
            'company' => Company::query()->orderBy('name')->limit(300)->get()->mapWithKeys(fn ($c) => [$c->id => $c->name])->all(),
            'deal' => Deal::query()->orderBy('title')->limit(300)->get()->mapWithKeys(fn ($d) => [$d->id => $d->title])->all(),
            'lead' => Lead::query()->orderBy('name')->limit(300)->get()->mapWithKeys(fn ($l) => [$l->id => $l->name])->all(),
            default => [],
        };
    }
}
