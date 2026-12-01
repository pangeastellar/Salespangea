<?php

namespace App\Livewire\Accounts;

use App\Models\Account;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public function render()
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);

        return view('livewire.accounts.index', [
            'accounts' => Account::query()->with(['owner', 'businessUnit', 'type'])
                ->when($this->search, function ($query) {
                    $term = '%'.$this->search.'%';
                    $query->where(function ($query) use ($term) {
                        $query->where('name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('mobile', 'like', $term)->orWhere('reference', 'like', $term);
                    });
                })
                ->latest('id')->paginate(15),
        ])->layout('components.layouts.app');
    }
}
