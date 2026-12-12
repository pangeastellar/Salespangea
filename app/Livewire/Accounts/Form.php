<?php

namespace App\Livewire\Accounts;

use App\Livewire\Concerns\DeletesAsSuperAdmin;
use App\Models\Account;
use App\Models\AccountType;
use App\Models\BusinessUnit;
use App\Models\Industry;
use App\Models\User;
use App\Services\AccountService;
use App\Services\CustomFieldService;
use Livewire\Component;

class Form extends Component
{
    use DeletesAsSuperAdmin;

    public ?int $accountId = null;

    public array $account = [];

    public array $custom = [];

    public bool $canEdit = true;

    public array $contact = ['first_name' => '', 'last_name' => '', 'email' => '', 'mobile' => '', 'is_primary' => false];

    public function mount($record = null): void
    {
        $record = $record ? Account::query()->findOrFail($record instanceof Account ? $record->id : $record) : null;
        $this->accountId = $record?->id;
        $actor = auth()->user();

        if ($record) {
            abort_unless($actor->can('view', $record), 403);
            $this->canEdit = $actor->can('update', $record);
            $this->account = $record->only(['name', 'account_type_id', 'company_name', 'email', 'mobile', 'alternate_mobile', 'address', 'city', 'state', 'country', 'industry_id', 'gst_number', 'pan_number', 'website', 'description', 'business_unit_id', 'owner_id']);
            $this->custom = app(CustomFieldService::class)->valuesFor($record);
        } else {
            abort_unless($actor->can('accounts.create'), 403);
            $this->canEdit = true;
            $this->account = [
                'name' => '', 'account_type_id' => '', 'company_name' => '', 'email' => '', 'mobile' => '',
                'alternate_mobile' => '', 'address' => '', 'city' => '', 'state' => '', 'country' => 'India',
                'industry_id' => '', 'gst_number' => '', 'pan_number' => '', 'website' => '', 'description' => '',
                'business_unit_id' => $actor->business_unit_id ?: BusinessUnit::query()->value('id'),
                'owner_id' => $actor->id,
            ];
        }
    }

    public function save(AccountService $accounts, CustomFieldService $fields)
    {
        abort_unless($this->canEdit, 403);
        $this->validate(['account.name' => 'required|string|max:255']);
        $record = $this->accountId ? Account::query()->findOrFail($this->accountId) : null;
        $saved = $accounts->persist(auth()->user(), $this->account, $record);
        $fields->sync($saved, 'account', $this->custom);
        session()->flash('status', 'Account saved.');

        return redirect()->route('accounts.edit', $saved);
    }

    public function addContact(AccountService $accounts): void
    {
        $account = Account::query()->findOrFail($this->accountId);
        $this->validate(['contact.first_name' => 'required|string|max:100']);
        $accounts->addContact(auth()->user(), $account, $this->contact);
        $this->contact = ['first_name' => '', 'last_name' => '', 'email' => '', 'mobile' => '', 'is_primary' => false];
        session()->flash('status', 'Contact added.');
    }

    public function deleteEntry()
    {
        $account = Account::query()->findOrFail($this->accountId);
        if (! $this->deleteModel($account)) {
            return null;
        }
        session()->flash('status', 'Account removed.');

        return redirect()->route('accounts.index');
    }

    public function render(AccountService $accounts)
    {
        $unitId = (int) ($this->account['business_unit_id'] ?? 0);
        $duplicate = $this->account['name'] ? $accounts->duplicateName($unitId, $this->account['name'], $this->accountId) : null;

        $record = $this->accountId
            ? Account::query()->with(['contacts', 'leads', 'opportunities', 'activities'])->find($this->accountId)
            : null;

        return view('livewire.accounts.form', [
            'record' => $record,
            'types' => AccountType::query()->where('is_active', true)->orderBy('name')->get(),
            'industries' => Industry::query()->where('is_active', true)->orderBy('name')->get(),
            'units' => auth()->user()->canAccessAllUnits() ? BusinessUnit::query()->orderBy('name')->get() : collect(),
            'owners' => User::query()->where('is_active', true)->when($unitId, fn ($query) => $query->where('business_unit_id', $unitId))->orderBy('name')->get(),
            'definitions' => app(CustomFieldService::class)->definitions('account'),
            'duplicate' => $duplicate,
        ])->layout('components.layouts.app');
    }
}
