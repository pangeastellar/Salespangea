<?php

namespace App\Livewire\Accounts;

use App\Models\Account;
use App\Services\AccountService;
use Livewire\Component;

class Show extends Component
{
    public Account $account;

    public array $contact = ['first_name' => '', 'last_name' => '', 'email' => '', 'mobile' => '', 'is_primary' => false];

    public function mount(Account $account): void
    {
        $this->account = Account::query()->findOrFail($account->id);
        $this->authorize('view', $this->account);
    }

    public function addContact(AccountService $accounts): void
    {
        $this->validate(['contact.first_name' => 'required|string|max:100']);
        $accounts->addContact(auth()->user(), $this->account, $this->contact);
        $this->contact = ['first_name' => '', 'last_name' => '', 'email' => '', 'mobile' => '', 'is_primary' => false];
        $this->account->refresh();
    }

    public function render()
    {
        $this->account->load(['type', 'industry', 'owner', 'businessUnit', 'contacts', 'leads.stage', 'opportunities.stage', 'activities.type']);

        return view('livewire.accounts.show')->layout('components.layouts.app');
    }
}
