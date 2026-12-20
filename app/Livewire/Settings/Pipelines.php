<?php

namespace App\Livewire\Settings;

use App\Models\Pipeline;
use App\Models\Stage;
use Livewire\Component;

class Pipelines extends Component
{
    public bool $showPipelineForm = false;

    public ?int $pipelineId = null;

    public string $pipelineName = '';

    public string $pipelineType = 'deal';

    public bool $pipelineDefault = false;

    public bool $showStageForm = false;

    public ?int $stagePipelineId = null;

    public ?int $stageId = null;

    public string $stageName = '';

    public int $stageProbability = 0;

    public string $stageColor = 'slate';

    public bool $stageWon = false;

    public bool $stageLost = false;

    public function createPipeline(): void
    {
        $this->reset(['pipelineId', 'pipelineName', 'pipelineType', 'pipelineDefault']);
        $this->pipelineType = 'deal';
        $this->showPipelineForm = true;
    }

    public function editPipeline(int $id): void
    {
        $pipeline = Pipeline::query()->findOrFail($id);
        $this->pipelineId = $pipeline->id;
        $this->pipelineName = $pipeline->name;
        $this->pipelineType = $pipeline->type;
        $this->pipelineDefault = $pipeline->is_default;
        $this->showPipelineForm = true;
    }

    public function savePipeline(): void
    {
        $this->validate([
            'pipelineName' => ['required', 'string', 'max:120'],
            'pipelineType' => ['required', 'in:lead,deal'],
        ]);

        if ($this->pipelineDefault) {
            Pipeline::query()->where('type', $this->pipelineType)->update(['is_default' => false]);
        }

        $data = [
            'name' => $this->pipelineName,
            'type' => $this->pipelineType,
            'is_default' => $this->pipelineDefault,
            'is_active' => true,
        ];

        if ($this->pipelineId) {
            Pipeline::query()->findOrFail($this->pipelineId)->update($data);
        } else {
            Pipeline::create($data + ['tenant_id' => current_tenant()->id]);
        }

        $this->showPipelineForm = false;
        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    public function deletePipeline(int $id): void
    {
        $pipeline = Pipeline::query()->withCount('deals')->findOrFail($id);

        if ($pipeline->deals_count > 0) {
            $this->dispatch('toast', message: __('crm.common.something_wrong'));

            return;
        }

        $pipeline->delete();
        $this->dispatch('toast', message: __('crm.common.deleted'));
    }

    public function addStage(int $pipelineId): void
    {
        $this->reset(['stageId', 'stageName', 'stageProbability', 'stageColor', 'stageWon', 'stageLost']);
        $this->stagePipelineId = $pipelineId;
        $this->showStageForm = true;
    }

    public function editStage(int $id): void
    {
        $stage = Stage::query()->findOrFail($id);
        $this->stageId = $stage->id;
        $this->stagePipelineId = $stage->pipeline_id;
        $this->stageName = $stage->name;
        $this->stageProbability = $stage->probability;
        $this->stageColor = $stage->color;
        $this->stageWon = $stage->is_won;
        $this->stageLost = $stage->is_lost;
        $this->showStageForm = true;
    }

    public function saveStage(): void
    {
        $this->validate([
            'stageName' => ['required', 'string', 'max:120'],
            'stageProbability' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $data = [
            'name' => $this->stageName,
            'probability' => $this->stageProbability,
            'color' => $this->stageColor,
            'is_won' => $this->stageWon,
            'is_lost' => $this->stageLost,
        ];

        if ($this->stageId) {
            Stage::query()->findOrFail($this->stageId)->update($data);
        } else {
            $sort = (int) Stage::query()->where('pipeline_id', $this->stagePipelineId)->max('sort_order');
            Stage::create($data + [
                'tenant_id' => current_tenant()->id,
                'pipeline_id' => $this->stagePipelineId,
                'sort_order' => $sort + 1,
            ]);
        }

        $this->showStageForm = false;
        $this->dispatch('toast', message: __('crm.common.saved'));
    }

    public function deleteStage(int $id): void
    {
        $stage = Stage::query()->withCount('deals')->findOrFail($id);

        if ($stage->deals_count > 0) {
            $this->dispatch('toast', message: __('crm.common.something_wrong'));

            return;
        }

        $stage->delete();
        $this->dispatch('toast', message: __('crm.common.deleted'));
    }

    public function moveStage(int $id, string $direction): void
    {
        $stage = Stage::query()->findOrFail($id);
        $swap = Stage::query()
            ->where('pipeline_id', $stage->pipeline_id)
            ->where('sort_order', $direction === 'up' ? '<' : '>', $stage->sort_order)
            ->orderBy('sort_order', $direction === 'up' ? 'desc' : 'asc')
            ->first();

        if (! $swap) {
            return;
        }

        $current = $stage->sort_order;
        $stage->update(['sort_order' => $swap->sort_order]);
        $swap->update(['sort_order' => $current]);
    }

    public function render()
    {
        return view('livewire.settings.pipelines', [
            'pipelines' => Pipeline::query()->with(['stages' => fn ($q) => $q->withCount('deals')->orderBy('sort_order')])->orderBy('sort_order')->get(),
        ]);
    }
}
