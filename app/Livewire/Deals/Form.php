<?php

namespace App\Livewire\Deals;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Pipeline;
use App\Models\Stage;
use App\Models\Team;
use App\Models\User;
use App\Services\CustomFieldService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Form extends Component
{
    public ?Deal $deal = null;

    public string $title = '';

    public ?int $company_id = null;

    public ?int $contact_id = null;

    public ?int $pipeline_id = null;

    public ?int $stage_id = null;

    public ?string $value = null;

    public int $probability = 10;

    public ?string $expected_close_date = null;

    public ?int $owner_id = null;

    public ?int $team_id = null;

    public ?string $source = null;

    public string $status = 'open';

    public ?string $lost_reason = null;

    public ?string $description = null;

    public array $custom = [];

    public function mount(?Deal $deal = null): void
    {
        if ($deal && $deal->exists) {
            $this->deal = $deal;
            $this->fill($deal->only([
                'title', 'company_id', 'contact_id', 'pipeline_id', 'stage_id', 'value',
                'probability', 'owner_id', 'team_id', 'source', 'status', 'lost_reason', 'description',
            ]));
            $this->expected_close_date = $deal->expected_close_date?->format('Y-m-d');
            $this->custom = app(CustomFieldService::class)->values($deal, 'deal');
        } else {
            $pipeline = Pipeline::query()->where('type', 'deal')->where('is_default', true)->first()
                ?? Pipeline::query()->where('type', 'deal')->first();
            $this->pipeline_id = $pipeline?->id;
            $stage = $pipeline?->stages()->orderBy('sort_order')->first();
            $this->stage_id = $stage?->id;
            $this->probability = $stage?->probability ?? 10;
            $this->owner_id = Auth::id();
            $this->value = '0';
        }
    }

    public function updatedPipelineId($value): void
    {
        $stage = Stage::query()->where('pipeline_id', $value)->orderBy('sort_order')->first();
        $this->stage_id = $stage?->id;
        $this->probability = $stage?->probability ?? 0;
    }

    public function updatedStageId($value): void
    {
        $stage = Stage::query()->find($value);
        if ($stage) {
            $this->probability = $stage->probability;
        }
    }

    protected function rules(): array
    {
        return array_merge([
            'title' => ['required', 'string', 'max:180'],
            'company_id' => ['nullable', 'exists:companies,id'],
            'contact_id' => ['nullable', 'exists:contacts,id'],
            'pipeline_id' => ['required', 'exists:pipelines,id'],
            'stage_id' => ['required', 'exists:stages,id'],
            'value' => ['required', 'numeric', 'min:0'],
            'probability' => ['required', 'integer', 'min:0', 'max:100'],
            'expected_close_date' => ['nullable', 'date'],
            'owner_id' => ['required', 'exists:users,id'],
            'team_id' => ['nullable', 'exists:teams,id'],
            'source' => ['nullable', 'string', 'max:40'],
            'status' => ['required', 'in:open,won,lost'],
            'lost_reason' => ['nullable', 'required_if:status,lost', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
        ], app(CustomFieldService::class)->rules('deal'));
    }

    public function save(): void
    {
        $this->validate();

        $data = [
            'title' => $this->title,
            'company_id' => $this->company_id,
            'contact_id' => $this->contact_id,
            'pipeline_id' => $this->pipeline_id,
            'stage_id' => $this->stage_id,
            'value' => $this->value,
            'probability' => $this->probability,
            'expected_close_date' => $this->expected_close_date ?: null,
            'owner_id' => $this->owner_id,
            'team_id' => $this->team_id,
            'source' => $this->source,
            'status' => $this->status,
            'lost_reason' => $this->status === 'lost' ? $this->lost_reason : null,
            'description' => $this->description,
        ];

        if ($this->status === 'won') {
            $data['won_at'] = $this->deal?->won_at ?? now();
            $data['closed_at'] = now();
        } elseif ($this->status === 'lost') {
            $data['closed_at'] = now();
            $data['won_at'] = null;
        } else {
            $data['won_at'] = null;
            $data['closed_at'] = null;
        }

        if ($this->deal) {
            $this->deal->update($data);
            $deal = $this->deal;
        } else {
            $deal = Deal::create($data + [
                'tenant_id' => current_tenant()->id,
                'currency' => current_tenant()->currency,
                'created_by' => Auth::id(),
            ]);
        }

        app(CustomFieldService::class)->save($deal, 'deal', $this->custom);

        session()->flash('status', __('crm.common.saved_success'));
        $this->redirectRoute('deals.board');
    }

    public function delete(): void
    {
        abort_unless(auth()->user()->can('deals.delete'), 403);

        if ($this->deal) {
            $this->deal->delete();
            $this->dispatch('toast', message: __('crm.common.deleted'));
            $this->redirectRoute('deals.board');
        }
    }

    public function render()
    {
        return view('livewire.deals.form', [
            'pipelines' => Pipeline::query()->where('type', 'deal')->where('is_active', true)->orderBy('sort_order')->get(),
            'stages' => $this->pipeline_id
                ? Stage::query()->where('pipeline_id', $this->pipeline_id)->orderBy('sort_order')->get()
                : collect(),
            'companies' => Company::query()->orderBy('name')->get(),
            'contacts' => Contact::query()->orderBy('first_name')->limit(500)->get(),
            'users' => User::query()->orderBy('name')->get(),
            'teams' => Team::query()->where('is_active', true)->orderBy('name')->get(),
            'activities' => $this->deal
                ? $this->deal->activities()->with('owner')->latest()->limit(20)->get()
                : collect(),
        ]);
    }
}
