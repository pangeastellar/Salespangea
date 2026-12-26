<?php

namespace App\Livewire\Settings;

use App\Mail\SmtpTestMail;
use App\Models\BusinessUnit;
use App\Models\CustomFieldDefinition;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\LeadStage;
use App\Models\MailSetting;
use App\Models\Opportunity;
use App\Models\OpportunityStage;
use App\Services\MailSettingService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Throwable;

class Index extends Component
{
    public string $tab = 'catalog';

    public string $stageName = '';

    public string $sourceName = '';

    public array $field = ['module' => 'lead', 'name' => '', 'type' => 'text', 'options' => '', 'is_required' => false];

    public array $mail = [
        'is_enabled' => false,
        'host' => 'smtp-relay.brevo.com',
        'port' => '587',
        'encryption' => 'tls',
        'username' => '',
        'password' => '',
        'from_address' => 'noreply@pflcompany.com',
        'from_name' => 'SalesPangea',
    ];

    public bool $mailHasPassword = false;

    public ?string $mailResult = null;

    /** @var array<string, bool> */
    public array $roundRobin = [];

    public ?string $assignmentResult = null;

    public function mount(): void
    {
        $actor = auth()->user();
        abort_unless($actor->can('settings.manage') || $actor->can('settings.mail'), 403);

        if (! $actor->can('settings.manage')) {
            $this->tab = 'email';
        }

        $this->fillMailForm();
        $this->fillRoundRobin();
    }

    public function saveLeadAssignment(): void
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);

        foreach (BusinessUnit::query()->orderBy('name')->get() as $unit) {
            $unit->update([
                'lead_round_robin_enabled' => (bool) ($this->roundRobin[(string) $unit->id] ?? $this->roundRobin[$unit->id] ?? false),
            ]);
        }

        $this->fillRoundRobin();
        $this->assignmentResult = 'Lead assignment settings saved.';
    }

    public function saveMail(MailSettingService $mailSettings): void
    {
        abort_unless(auth()->user()->can('settings.mail'), 403);

        $this->validate([
            'mail.host' => 'required_if:mail.is_enabled,true|nullable|string|max:255',
            'mail.port' => 'required_if:mail.is_enabled,true|nullable|integer|min:1|max:65535',
            'mail.encryption' => 'nullable|in:tls,smtps',
            'mail.username' => 'required_if:mail.is_enabled,true|nullable|string|max:255',
            'mail.password' => 'nullable|string|max:500',
            'mail.from_address' => 'required_if:mail.is_enabled,true|nullable|email|max:255',
            'mail.from_name' => 'nullable|string|max:255',
        ], [], [
            'mail.host' => 'host',
            'mail.port' => 'port',
            'mail.username' => 'SMTP login',
            'mail.from_address' => 'from address',
        ]);

        $setting = MailSetting::current() ?? new MailSetting;
        if ($this->mail['is_enabled'] && blank($this->mail['password']) && blank($setting->password)) {
            throw ValidationException::withMessages(['mail.password' => 'Enter the Brevo SMTP key.']);
        }

        $setting->fill([
            'is_enabled' => (bool) $this->mail['is_enabled'],
            'host' => $this->mail['host'] ?: null,
            'port' => $this->mail['port'] ?: null,
            'encryption' => $this->mail['encryption'] ?: null,
            'username' => $this->mail['username'] ?: null,
            'from_address' => $this->mail['from_address'] ?: null,
            'from_name' => $this->mail['from_name'] ?: null,
        ]);
        if (filled($this->mail['password'])) {
            $setting->password = $this->mail['password'];
        }
        $setting->save();

        $this->mail['password'] = '';
        $this->mailHasPassword = filled($setting->password);
        $mailSettings->apply();
        $this->mailResult = 'Brevo SMTP settings saved.';
    }

    public function sendTestEmail(MailSettingService $mailSettings): void
    {
        abort_unless(auth()->user()->can('settings.mail'), 403);

        $this->saveMail($mailSettings);

        try {
            $to = auth()->user()->email;
            Mail::to($to)->send(new SmtpTestMail);
            $this->mailResult = 'Test email sent to '.$to.'.';
        } catch (Throwable $exception) {
            $this->mailResult = 'Could not send the test email: '.$exception->getMessage();
        }
    }

    private function fillMailForm(): void
    {
        $setting = MailSetting::current();
        if (! $setting) {
            return;
        }

        $this->mail = [
            'is_enabled' => $setting->is_enabled,
            'host' => $setting->host ?: 'smtp-relay.brevo.com',
            'port' => (string) ($setting->port ?: '587'),
            'encryption' => $setting->encryption ?: 'tls',
            'username' => $setting->username ?? '',
            'password' => '',
            'from_address' => $setting->from_address ?: 'noreply@pflcompany.com',
            'from_name' => $setting->from_name ?: 'SalesPangea',
        ];
        $this->mailHasPassword = filled($setting->password);
    }

    private function fillRoundRobin(): void
    {
        $this->roundRobin = BusinessUnit::query()
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (BusinessUnit $unit) => [(string) $unit->id => $unit->assignsLeadsRoundRobin()])
            ->all();
    }

    public function addLeadStage(): void
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);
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
        abort_unless(auth()->user()->can('settings.manage'), 403);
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
        abort_unless(auth()->user()->can('settings.manage'), 403);
        $model = $type === 'lead' ? LeadStage::query()->findOrFail($id) : OpportunityStage::query()->findOrFail($id);
        $model->update(['is_active' => ! $model->is_active]);
    }

    public function renameStage(string $type, int $id, string $name): void
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);
        $model = $type === 'lead' ? LeadStage::query()->findOrFail($id) : OpportunityStage::query()->findOrFail($id);
        $model->update(['name' => $name]);
    }

    public function deleteStage(string $type, int $id): void
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);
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
        abort_unless(auth()->user()->can('settings.manage'), 403);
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
        abort_unless(auth()->user()->can('settings.manage'), 403);
        $source = LeadSource::query()->findOrFail($id);
        $source->update(['is_active' => ! $source->is_active]);
    }

    public function addField(): void
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);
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
        abort_unless(auth()->user()->can('settings.manage'), 403);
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
            'assignmentUnits' => BusinessUnit::query()->orderBy('name')->get(),
        ])->layout('components.layouts.app');
    }
}
