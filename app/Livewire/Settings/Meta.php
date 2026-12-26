<?php

namespace App\Livewire\Settings;

use App\Models\BusinessUnit;
use App\Models\MetaCampaign;
use App\Models\MetaConnection;
use App\Models\MetaLeadReview;
use App\Models\User;
use App\Services\Meta\MetaAccessTester;
use App\Services\Meta\MetaLeadImporter;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use RuntimeException;

class Meta extends Component
{
    public array $forms = [];

    public array $results = [];

    public function mount(): void
    {
        abort_unless(auth()->user()->canAccessMeta(), 403);

        foreach ($this->visibleUnits() as $unit) {
            $connection = MetaConnection::query()->firstWhere('business_unit_id', $unit->id);
            $this->forms[$unit->id] = [
                'app_id' => $connection?->app_id ?? '',
                'graph_version' => $connection?->graph_version ?? 'v26.0',
                'page_id' => $connection?->page_id ?? '',
                'ad_account_id' => $connection?->ad_account_id ?? '',
                'app_secret' => '',
                'access_token' => '',
                'default_owner_id' => $connection?->default_owner_id ?? '',
                'is_enabled' => (bool) ($connection?->is_enabled ?? false),
                'secret_hint' => $connection ? substr((string) $connection->app_secret, -4) : '',
                'token_hint' => $connection ? substr((string) $connection->access_token, -4) : '',
                'verify_token' => $connection?->webhook_verify_token ?? '',
            ];
        }
    }

    public function save(int $unitId): void
    {
        $this->assertCanSave($unitId);
        $this->validate([
            "forms.$unitId.app_id" => 'required|string|max:100',
            "forms.$unitId.graph_version" => 'required|string|max:20',
            "forms.$unitId.page_id" => 'required|string|max:100',
            "forms.$unitId.ad_account_id" => 'required|string|max:100',
            "forms.$unitId.default_owner_id" => 'nullable|exists:users,id',
            "forms.$unitId.app_secret" => 'nullable|string|max:500',
            "forms.$unitId.access_token" => 'nullable|string|max:2000',
        ], [], [
            "forms.$unitId.app_id" => 'App ID',
            "forms.$unitId.graph_version" => 'Graph version',
            "forms.$unitId.page_id" => 'Page ID',
            "forms.$unitId.ad_account_id" => 'Ad Account ID',
            "forms.$unitId.default_owner_id" => 'default owner',
            "forms.$unitId.app_secret" => 'App Secret',
            "forms.$unitId.access_token" => 'System User token',
        ]);

        $data = $this->forms[$unitId];
        if (! empty($data['is_enabled']) && empty($data['default_owner_id'])) {
            throw ValidationException::withMessages([
                "forms.$unitId.default_owner_id" => 'Choose an owner before enabling sync.',
            ]);
        }

        $connection = MetaConnection::query()->firstOrNew(['business_unit_id' => $unitId]);
        if (! $connection->exists && blank($data['app_secret'])) {
            throw ValidationException::withMessages(["forms.$unitId.app_secret" => 'Enter the App Secret.']);
        }
        if (! $connection->exists && blank($data['access_token'])) {
            throw ValidationException::withMessages(["forms.$unitId.access_token" => 'Enter the System User token.']);
        }

        $connection->fill([
            'app_id' => trim($data['app_id']),
            'graph_version' => trim($data['graph_version']) ?: 'v26.0',
            'page_id' => trim($data['page_id']),
            'ad_account_id' => trim($data['ad_account_id']),
            'default_owner_id' => $data['default_owner_id'] ?: null,
            'is_enabled' => (bool) $data['is_enabled'],
        ]);
        if (filled($data['app_secret'])) {
            $connection->app_secret = $data['app_secret'];
        }
        if (filled($data['access_token'])) {
            $connection->access_token = $data['access_token'];
        }
        if (blank($connection->webhook_verify_token)) {
            $connection->webhook_verify_token = Str::random(40);
        }
        $connection->save();

        $this->forms[$unitId]['app_secret'] = '';
        $this->forms[$unitId]['access_token'] = '';
        $this->forms[$unitId]['secret_hint'] = substr((string) $connection->app_secret, -4);
        $this->forms[$unitId]['token_hint'] = substr((string) $connection->access_token, -4);
        $this->forms[$unitId]['verify_token'] = $connection->webhook_verify_token;
        $this->results[$unitId] = 'Saved. The secret and token are stored encrypted.';
    }

    public function testConnection(int $unitId, MetaAccessTester $tester): void
    {
        $this->assertCanEditUnit($unitId);
        $connection = MetaConnection::query()->where('business_unit_id', $unitId)->firstOrFail();

        try {
            $result = $tester->probe($connection);
            $connection->update(['last_error' => null]);
            $this->results[$unitId] = 'Connected to '.$result['page_name'].'. Form '.$result['form_name'].'. Lead '.$result['lead_id'].' at '.$result['created_time'].'.';
        } catch (RuntimeException $exception) {
            $connection->update(['last_error' => $exception->getMessage()]);
            $this->results[$unitId] = $exception->getMessage();
        }
    }

    public function syncNow(int $unitId, MetaLeadImporter $importer): void
    {
        $this->assertCanEditUnit($unitId);
        $connection = MetaConnection::query()->where('business_unit_id', $unitId)->firstOrFail();

        try {
            $counts = $importer->sync($connection);
            $this->results[$unitId] = $counts['campaigns_seen'].' campaigns, '.$counts['leads_created'].' new leads, '.$counts['repeats_attached'].' repeats, '.$counts['reviews_opened'].' reviews.';
        } catch (RuntimeException $exception) {
            $this->results[$unitId] = $exception->getMessage();
        }
    }

    public function resolveReview(int $reviewId): void
    {
        abort_unless(auth()->user()->can('meta.edit') || auth()->user()->can('meta.manage'), 403);
        $review = MetaLeadReview::query()->findOrFail($reviewId);
        abort_unless(auth()->user()->canAccessAllUnits() || (int) $review->business_unit_id === (int) auth()->user()->business_unit_id, 403);
        $review->update(['resolved_at' => now()]);
    }

    private function assertCanSave(int $unitId): void
    {
        $user = auth()->user();
        abort_unless($user->canAccessMeta(), 403);
        abort_unless($this->canSeeUnit($unitId), 403);

        $exists = MetaConnection::query()->where('business_unit_id', $unitId)->exists();
        if ($exists) {
            abort_unless($user->can('meta.edit') || $user->can('meta.manage'), 403);

            return;
        }

        abort_unless($user->can('meta.create') || $user->can('meta.manage'), 403);
    }

    private function assertCanEditUnit(int $unitId): void
    {
        abort_unless(auth()->user()->can('meta.edit') || auth()->user()->can('meta.manage'), 403);
        abort_unless($this->canSeeUnit($unitId), 403);
    }

    private function canSeeUnit(int $unitId): bool
    {
        return $this->visibleUnits()->contains(fn (BusinessUnit $unit) => (int) $unit->id === $unitId);
    }

    /**
     * @return Collection<int, BusinessUnit>
     */
    private function visibleUnits()
    {
        $user = auth()->user();

        return BusinessUnit::query()
            ->where('is_active', true)
            ->when(! $user->canAccessAllUnits(), fn ($query) => $query->whereKey($user->business_unit_id))
            ->orderBy('name')
            ->get();
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.settings.meta', [
            'units' => $this->visibleUnits(),
            'owners' => User::query()->where('is_active', true)->orderBy('name')->get(),
            'connections' => MetaConnection::query()->get()->keyBy('business_unit_id'),
            'campaigns' => MetaCampaign::query()
                ->when(! $user->canAccessAllUnits(), fn ($query) => $query->where('business_unit_id', $user->business_unit_id))
                ->orderBy('name')
                ->get(),
            'reviews' => MetaLeadReview::query()
                ->with(['lead', 'emailLead', 'mobileLead', 'businessUnit'])
                ->whereNull('resolved_at')
                ->when(! $user->canAccessAllUnits(), fn ($query) => $query->where('business_unit_id', $user->business_unit_id))
                ->latest()
                ->limit(50)
                ->get(),
        ])->layout('components.layouts.app', ['title' => 'Meta leads']);
    }
}
