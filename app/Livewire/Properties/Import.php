<?php

namespace App\Livewire\Properties;

use App\Models\Property;
use App\Services\PropertyImporter;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;

class Import extends Component
{
    use WithFileUploads;

    public $file;

    /** @var array{created: int, skipped: list<array{row: int, reason: string}>}|null */
    public ?array $result = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('create', Property::class), 403);
    }

    public function save(PropertyImporter $importer)
    {
        abort_unless(auth()->user()->can('create', Property::class), 403);

        $this->validate([
            'file' => 'required|file|max:10240',
        ]);

        $extension = strtolower((string) $this->file->getClientOriginalExtension());
        if (! in_array($extension, ['csv', 'txt', 'xlsx'], true)) {
            $this->addError('file', 'Upload a CSV or Excel .xlsx file.');

            return null;
        }

        try {
            $this->result = $importer->import(auth()->user(), $this->file->getRealPath(), $extension);
        } catch (RuntimeException $exception) {
            $this->addError('file', $exception->getMessage());

            return null;
        }

        $this->reset('file');
    }

    public function render()
    {
        return view('livewire.properties.import', [
            'fields' => PropertyImporter::fields(),
        ])->layout('components.layouts.app', ['title' => 'Import properties']);
    }
}
