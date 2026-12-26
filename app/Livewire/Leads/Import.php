<?php

namespace App\Livewire\Leads;

use App\Models\BusinessUnit;
use App\Models\User;
use App\Services\LeadCsvImporter;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;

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
            'ownerId' => $this->requiresOwner($actor)
                ? 'required|integer|exists:users,id'
                : 'nullable|integer|exists:users,id',
        ]);

        $extension = strtolower((string) $this->file->getClientOriginalExtension());
        if (! in_array($extension, ['csv', 'txt'], true)) {
            $this->addError('file', 'Upload a CSV file.');

            return null;
        }

        $ownerId = $this->ownerId !== '' ? (int) $this->ownerId : null;
        if ($actor->seesOnlyOwnedRecords()) {
            $ownerId = $actor->id;
        }
        if ($ownerId) {
            $owner = User::query()->whereKey($ownerId)->where('is_active', true)->first();
            if (! $owner || ($owner->business_unit_id && (int) $owner->business_unit_id !== (int) $this->businessUnitId && ! $actor->seesOnlyOwnedRecords())) {
                $this->addError('ownerId', 'Choose an owner in this business unit.');

                return null;
            }
        }

        try {
            $this->result = $importer->import($actor, $this->file->getRealPath(), (int) $this->businessUnitId, $ownerId);
        } catch (RuntimeException $exception) {
            $this->addError('ownerId', $exception->getMessage());

            return null;
        }
        $this->reset('file');
    }

    public function render()
    {
        $actor = auth()->user();
        $unitId = $this->businessUnitId !== '' ? (int) $this->businessUnitId : null;

        $unit = $unitId ? BusinessUnit::query()->find($unitId) : null;

        return view('livewire.leads.import', [
            'units' => $actor->canAccessAllUnits()
                ? BusinessUnit::query()->where('is_active', true)->orderBy('name')->get()
                : collect(),
            'owners' => User::query()->where('is_active', true)
                ->when($unitId, fn ($query) => $query->where('business_unit_id', $unitId))
                ->orderBy('name')
                ->get(),
            'lockedOwner' => $actor->seesOnlyOwnedRecords(),
            'roundRobinEnabled' => $unit?->assignsLeadsRoundRobin() ?? false,
        ])->layout('components.layouts.app', ['title' => 'Import leads']);
    }

    private function requiresOwner(User $actor): bool
    {
        if ($actor->seesOnlyOwnedRecords()) {
            return true;
        }

        $unit = $this->businessUnitId !== ''
            ? BusinessUnit::query()->find($this->businessUnitId)
            : null;

        return ! $unit?->assignsLeadsRoundRobin();
    }
}
