<?php

namespace App\Livewire\Leads;

use App\Models\Lead;
use App\Models\Pipeline;
use App\Models\User;
use App\Services\CustomFieldService;
use App\Services\DuplicateDetector;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Form extends Component
{
    public ?Lead $lead = null;

    public string $name = '';

    public ?string $company_name = null;

    public ?string $job_title = null;

    public ?string $email = null;

    public ?string $phone = null;

    public ?string $source = null;

    public string $status = 'new';

    public int $score = 0;

    public ?string $value = null;

    public ?int $pipeline_id = null;

    public ?int $stage_id = null;

    public ?int $owner_id = null;

    public ?int $team_id = null;

    public ?string $expected_close_date = null;

    public ?string $lost_reason = null;

    public ?string $notes = null;

    public array $custom = [];

    public array $duplicates = [];

    public bool $duplicateAck = false;

    public function mount(?Lead $lead = null): void
    {
        if ($lead && $lead->exists) {
            $this->lead = $lead;
            $this->fill($lead->only([
                'name', 'company_name', 'job_title', 'email', 'phone', 'source', 'status', 'score',
                'value', 'pipeline_id', 'stage_id', 'owner_id', 'team_id', 'lost_reason', 'notes',
            ]));
            $this->expected_close_date = $lead->expected_close_date?->format('Y-m-d');
            $this->custom = app(CustomFieldService::class)->values($lead, 'lead');
        } else {
            $pipeline = Pipeline::query()->where('type', 'lead')->where('is_default', true)->first();
            $this->pipeline_id = $pipeline?->id;
            $this->stage_id = $pipeline?->stages()->orderBy('sort_order')->first()?->id;
            $this->owner_id = Auth::id();
            $this->custom = [];
        }
    }

    protected function rules(): array
    {
        return array_merge([
            'name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'source' => ['nullable', 'string', 'max:40'],
            'status' => ['required', 'in:'.implode(',', Lead::STATUSES)],
            'score' => ['required', 'integer', 'min:0', 'max:100'],
            'value' => ['nullable', 'numeric', 'min:0'],
            'pipeline_id' => ['nullable', 'exists:pipelines,id'],
            'stage_id' => ['nullable', 'exists:stages,id'],
            'owner_id' => ['required', 'exists:users,id'],
            'team_id' => ['nullable', 'exists:teams,id'],
            'expected_close_date' => ['nullable', 'date'],
            'lost_reason' => ['nullable', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ], app(CustomFieldService::class)->rules('lead'));
    }

    public function save(DuplicateDetector $detector): void
    {
        $this->validate();

        if (! $this->duplicateAck) {
            $matches = $detector->leads([
                'name' => $this->name,
                'email' => $this->email,
                'phone' => $this->phone,
            ], $this->lead?->id);

            if ($matches->isNotEmpty()) {
                $this->duplicates = $matches->all();

                return;
            }
        }

        $data = [
            'name' => $this->name,
            'company_name' => $this->company_name,
            'job_title' => $this->job_title,
            'email' => $this->email,
            'phone' => $this->phone,
            'source' => $this->source,
            'status' => $this->status,
            'score' => $this->score,
            'value' => $this->value ?: 0,
            'pipeline_id' => $this->pipeline_id,
            'stage_id' => $this->stage_id,
            'owner_id' => $this->owner_id,
            'team_id' => $this->team_id,
            'expected_close_date' => $this->expected_close_date ?: null,
            'lost_reason' => $this->lost_reason,
            'notes' => $this->notes,
        ];

        if ($this->lead) {
            $this->lead->update($data);
            $lead = $this->lead;
        } else {
            $lead = Lead::create($data + [
                'tenant_id' => current_tenant()->id,
                'created_by' => Auth::id(),
            ]);
        }

        app(CustomFieldService::class)->save($lead, 'lead', $this->custom);

        session()->flash('status', __('crm.common.saved_success'));

        $this->redirectRoute('leads.show', ['lead' => $lead->id]);
    }

    public function render()
    {
        return view('livewire.leads.form', [
            'users' => User::query()->orderBy('name')->get(),
            'teams' => \App\Models\Team::query()->where('is_active', true)->orderBy('name')->get(),
            'pipelines' => Pipeline::query()->where('type', 'lead')->where('is_active', true)->get(),
            'stages' => $this->pipeline_id
                ? \App\Models\Stage::query()->where('pipeline_id', $this->pipeline_id)->orderBy('sort_order')->get()
                : collect(),
            'entity' => 'lead',
        ]);
    }
}
