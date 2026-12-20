<?php

namespace App\Livewire\Deals;

use App\Models\Deal;
use App\Models\Pipeline;
use App\Models\Stage;
use App\Models\User;
use Livewire\Component;

class Board extends Component
{
    public ?int $pipelineId = null;

    public string $owner = '';

    public string $search = '';

    public function mount(): void
    {
        $this->pipelineId = Pipeline::query()->where('type', 'deal')->where('is_default', true)->value('id')
            ?? Pipeline::query()->where('type', 'deal')->value('id');
    }

    public function moveDeal(int $dealId, int $stageId): void
    {
        $deal = Deal::query()->findOrFail($dealId);
        $stage = Stage::query()->findOrFail($stageId);

        if ($deal->stage_id === $stage->id) {
            return;
        }

        $maxSort = (int) Deal::query()->where('stage_id', $stage->id)->max('sort_order');

        $data = [
            'stage_id' => $stage->id,
            'probability' => $stage->probability,
            'sort_order' => $maxSort + 1,
        ];

        if ($stage->is_won) {
            $data['status'] = 'won';
            $data['won_at'] = now();
            $data['closed_at'] = now();
        } elseif ($stage->is_lost) {
            $data['status'] = 'lost';
            $data['closed_at'] = now();
        } else {
            $data['status'] = 'open';
            $data['won_at'] = null;
            $data['closed_at'] = null;
        }

        $deal->update($data);

        $this->dispatch('toast', message: __('crm.deals.stage_changed'));
    }

    public function render()
    {
        $pipelines = Pipeline::query()->where('type', 'deal')->where('is_active', true)->orderBy('sort_order')->get();

        $stages = Stage::query()
            ->when($this->pipelineId, fn ($q) => $q->where('pipeline_id', $this->pipelineId))
            ->orderBy('sort_order')
            ->get();

        $deals = Deal::query()
            ->with(['company', 'contact', 'owner'])
            ->where('status', 'open')
            ->when($this->pipelineId, fn ($q) => $q->where('pipeline_id', $this->pipelineId))
            ->when($this->owner !== '', fn ($q) => $q->where('owner_id', $this->owner))
            ->when($this->search !== '', fn ($q) => $q->where('title', 'like', '%'.$this->search.'%'))
            ->orderBy('sort_order')
            ->get()
            ->groupBy('stage_id');

        return view('livewire.deals.board', [
            'pipelines' => $pipelines,
            'stages' => $stages,
            'dealsByStage' => $deals,
            'users' => User::query()->orderBy('name')->get(),
            'totalValue' => $deals->flatten()->sum('value'),
        ]);
    }
}
