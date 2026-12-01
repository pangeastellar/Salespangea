<?php

namespace App\Livewire\Leads;

use App\Models\BusinessUnit;
use App\Models\User;
use App\Services\LeadCsvImporter;
use Livewire\Component;
use Livewire\WithFileUploads;

class Import extends Component
{
    use WithFileUploads;

    public $file;

    public string $businessUnitId = '';

    public string $ownerId = '';

    /** @var array{created: int, updated: int, duplicates: int, skipped: list<array{row: int, reason: string}>}|null */
    public ?array $result = null;

    public function mount(): void
    {
        $actor = auth()->user();
        abort_unless($actor->can('leads.create'), 403);

        $this->businessUnitId = (string) ($actor->business_unit_id ?: BusinessUnit::query()->where('is_active', true)->value('id'));
        $this->ownerId = $actor->seesOnlyOwnedRecords() ? (string) $actor->id : '';
    }

    public function updatedBusinessUnitId(): void
    {
        if (! auth()->user()->seesOnlyOwnedRecords()) {
            $this->ownerId = '';
        }
    }

    public function save(LeadCsvImporter $importer)
    {
        $actor = auth()->user();
        abort_unless($actor->can('leads.create'), 403);

        $this->validate([
            'file' => 'required|file|max:10240',
            'businessUnitId' => 'required|integer|exists:business_units,id',
            'ownerId' => 'required|integer|exists:users,id',
        ]);

        $extension = strtolower((string) $this->file->getClientOriginalExtension());
        if (! in_array($extension, ['csv', 'txt'], true)) {
            $this->addError('file', 'Upload a CSV file.');

            return null;
        }

        $owner = User::query()->whereKey($this->ownerId)->where('is_active', true)->first();
        if (! $owner || ($owner->business_unit_id && (int) $owner->business_unit_id !== (int) $this->businessUnitId && ! $actor->seesOnlyOwnedRecords())) {
            $this->addError('ownerId', 'Choose an owner in this business unit.');

            return null;
        }

        $this->result = $importer->import($actor, $this->file->getRealPath(), (int) $this->businessUnitId, (int) $this->ownerId);
        $this->reset('file');
    }

    public function render()
    {
        $actor = auth()->user();
        $unitId = $this->businessUnitId !== '' ? (int) $this->businessUnitId : null;

        return view('livewire.leads.import', [
            'units' => $actor->canAccessAllUnits()
                ? BusinessUnit::query()->where('is_active', true)->orderBy('name')->get()
                : collect(),
            'owners' => User::query()->where('is_active', true)
                ->when($unitId, fn ($query) => $query->where('business_unit_id', $unitId))
                ->orderBy('name')
                ->get(),
            'lockedOwner' => $actor->seesOnlyOwnedRecords(),
        ])->layout('components.layouts.app', ['title' => 'Import leads']);
    }
}
