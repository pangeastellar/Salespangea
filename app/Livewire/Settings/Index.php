<?php

namespace App\Livewire\Settings;

use App\Models\CustomFieldDefinition;
use App\Models\LeadSource;
use App\Models\LeadStage;
use App\Models\Opportunity;
use App\Models\OpportunityStage;
use App\Models\Lead;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Index extends Component
{
    public string $stageName = '';

    public string $sourceName = '';

    public array $field = ['module' => 'lead', 'name' => '', 'type' => 'text', 'options' => '', 'is_required' => false];

    public function mount(): void
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);
    }

    public function addLeadStage(): void
    {
        $this->validate(['stageName' => 'required|string|max:100']);
        $slug = Str::slug($this->stageName);
        LeadStage::query()->create([
            'name' => $this->stageName,
            'slug' => $slug.'-'.Str::lower(Str::random(4)),
            'sort_order' => (int) LeadStage::query()->max('sort_order') + 1,
        ]);
        $this->stageName = '';
    }

    public function move(string $type, int $id, int $direction): void
    {
        $model = $type === 'lead' ? LeadStage::query()->findOrFail($id) : OpportunityStage::query()->findOrFail($id);
        $swap = ($type === 'lead' ? LeadStage::query() : OpportunityStage::query())
            ->where('sort_order', $direction < 0 ? '<' : '>', $model->sort_order)
            ->orderBy('sort_order', $direction < 0 ? 'desc' : 'asc')
            ->first();
        if (! $swap) {
            return;
        }
        [$model->sort_order, $swap->sort_order] = [$swap->sort_order, $model->sort_order];
        $model->save();
        $swap->save();
    }

    public function toggleStage(string $type, int $id): void
    {
        $model = $type === 'lead' ? LeadStage::query()->findOrFail($id) : OpportunityStage::query()->findOrFail($id);
        $model->update(['is_active' => ! $model->is_active]);
    }

    public function renameStage(string $type, int $id, string $name): void
    {
        $model = $type === 'lead' ? LeadStage::query()->findOrFail($id) : OpportunityStage::query()->findOrFail($id);
        $model->update(['name' => $name]);
    }

    public function deleteStage(string $type, int $id): void
    {
        if ($type === 'lead') {
            $stage = LeadStage::query()->findOrFail($id);
            if ($stage->is_system || Lead::withoutGlobalScopes()->where('lead_stage_id', $stage->id)->exists()) {
                throw ValidationException::withMessages(['stage' => 'This stage is in use or protected, so it can only be deactivated.']);
            }
            $stage->delete();

            return;
        }

        $stage = OpportunityStage::query()->findOrFail($id);
        if ($stage->is_system || Opportunity::withoutGlobalScopes()->where('opportunity_stage_id', $stage->id)->exists()) {
            throw ValidationException::withMessages(['stage' => 'This stage is in use or protected, so it can only be deactivated.']);
        }
        $stage->delete();
    }

    public function addSource(): void
    {
        $this->validate(['sourceName' => 'required|string|max:100']);
        LeadSource::query()->create([
            'name' => $this->sourceName,
            'slug' => Str::slug($this->sourceName).'-'.Str::lower(Str::random(3)),
            'sort_order' => (int) LeadSource::query()->max('sort_order') + 1,
        ]);
        $this->sourceName = '';
    }

    public function toggleSource(int $id): void
    {
        $source = LeadSource::query()->findOrFail($id);
        $source->update(['is_active' => ! $source->is_active]);
    }

    public function addField(): void
    {
        $this->validate(['field.name' => 'required|string|max:100', 'field.module' => 'required|in:lead,account,opportunity', 'field.type' => 'required|in:text,textarea,number,date,select']);
        $options = $this->field['type'] === 'select'
            ? array_values(array_filter(array_map('trim', explode(',', $this->field['options'] ?? ''))))
            : null;
        CustomFieldDefinition::query()->create([
            'module' => $this->field['module'],
            'name' => $this->field['name'],
            'key' => Str::slug($this->field['name'], '_').'_'.Str::lower(Str::random(3)),
            'type' => $this->field['type'],
            'options' => $options,
            'is_required' => (bool) $this->field['is_required'],
            'sort_order' => (int) CustomFieldDefinition::query()->where('module', $this->field['module'])->max('sort_order') + 1,
        ]);
        $this->field['name'] = '';
        $this->field['options'] = '';
    }

    public function toggleField(int $id): void
    {
        $field = CustomFieldDefinition::query()->findOrFail($id);
        $field->update(['is_active' => ! $field->is_active]);
    }

    public function render()
    {
        return view('livewire.settings.index', [
            'leadStages' => LeadStage::query()->orderBy('sort_order')->get(),
            'opportunityStages' => OpportunityStage::query()->orderBy('sort_order')->get(),
            'sources' => LeadSource::query()->orderBy('sort_order')->get(),
            'fields' => CustomFieldDefinition::query()->orderBy('module')->orderBy('sort_order')->get(),
        ])->layout('components.layouts.app');
    }
}
