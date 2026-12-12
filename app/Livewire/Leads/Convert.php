<?php

namespace App\Livewire\Leads;

use App\Models\Account;
use App\Models\Contact;
use App\Models\Lead;
use App\Services\LeadConversionService;
use Livewire\Component;

class Convert extends Component
{
    public Lead $lead;

    public array $form = [];

    public bool $reviewing = false;

    public function mount(Lead $lead): void
    {
        $this->lead = Lead::query()->with(['stage', 'source', 'owner'])->findOrFail($lead->id);
        $this->authorize('view', $this->lead);
        abort_unless(auth()->user()->can('opportunities.create'), 403);
        $this->form = [
            'account_id' => '',
            'account_name' => $this->lead->company_name ?: $this->lead->full_name,
            'confirm_new_account' => false,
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
        session()->flash('status', 'Lead converted. The original lead is still on file.');

        return redirect()->route('opportunities.edit', $opportunity);
    }

    public function render()
    {
        return view('livewire.leads.convert', [
            'accounts' => Account::query()->orderBy('name')->get(),
            'contacts' => $this->form['account_id']
                ? Contact::query()->where('account_id', $this->form['account_id'])->get()
                : collect(),
        ])->layout('components.layouts.app');
    }
}
