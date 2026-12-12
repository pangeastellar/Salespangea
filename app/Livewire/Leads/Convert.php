<?php

namespace App\Livewire\Leads;

use App\Models\Account;
use App\Models\Contact;
use App\Models\Lead;
use App\Services\AccountService;
use App\Services\LeadConversionService;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Convert extends Component
{
    public Lead $lead;

    public array $form = [];

    public bool $reviewing = false;

    public function mount(Lead $lead, AccountService $accounts): void
    {
        $this->lead = Lead::query()->with(['stage', 'source', 'owner'])->findOrFail($lead->id);
        $this->authorize('view', $this->lead);
        abort_unless(auth()->user()->can('opportunities.create'), 403);
        $matched = $this->matchedAccount($accounts);
        $this->form = [
            'account_id' => $matched?->id ?: '',
            'account_name' => $this->lead->company_name ?: $this->lead->full_name,
            'contact_id' => '',
            'name' => trim($this->lead->full_name.' - '.$this->lead->interested_brand),
            'type' => '',
            'product' => $this->lead->interested_brand,
            'deal_value' => $this->lead->expected_investment,
            'probability' => 20,
            'expected_close_date' => now()->addMonth()->toDateString(),
        ];
    }

    public function review(): void
    {
        $this->validate([
            'form.name' => 'required|string|max:255',
            'form.account_name' => 'required_without:form.account_id|string|max:255',
            'form.deal_value' => 'nullable|numeric|min:0',
            'form.probability' => 'required|integer|min:0|max:100',
        ]);
        $this->reviewing = true;
    }

    public function convert(LeadConversionService $conversions)
    {
        $opportunity = $conversions->convert(auth()->user(), $this->lead, $this->form);
        session()->flash('status', 'Lead converted. Stage is Converted. The opportunity is linked to the customer account.');

        return redirect()->route('leads.edit', ['record' => $this->lead->id, 'tab' => 'converted']);
    }

    public function render(AccountService $accounts)
    {
        $matched = $this->matchedAccount($accounts);
        $conflict = null;
        try {
            $accounts->findDuplicate(
                (int) $this->lead->business_unit_id,
                $this->lead->email,
                $this->lead->mobile,
                null,
                'convert',
            );
        } catch (ValidationException $exception) {
            $conflict = collect($exception->errors())->flatten()->first();
            $matched = null;
        }

        return view('livewire.leads.convert', [
            'matchedAccount' => $matched,
            'accountConflict' => $conflict,
            'accounts' => $matched ? collect() : Account::query()->orderBy('name')->get(),
            'contacts' => $this->form['account_id']
                ? Contact::query()->where('account_id', $this->form['account_id'])->get()
                : collect(),
        ])->layout('components.layouts.app');
    }

    private function matchedAccount(AccountService $accounts): ?Account
    {
        try {
            return $accounts->findDuplicate(
                (int) $this->lead->business_unit_id,
                $this->lead->email,
                $this->lead->mobile,
                null,
                'convert',
            );
        } catch (ValidationException) {
            return null;
        }
    }
}
