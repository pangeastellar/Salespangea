<?php

use App\Livewire\Leads\Form as LeadForm;
use App\Livewire\Leads\Index as LeadIndex;
use App\Livewire\Opportunities\Form as OpportunityForm;
use App\Livewire\Opportunities\Index as OpportunityIndex;
use App\Models\Account;
use App\Models\Activity;
use App\Models\ActivityType;
use App\Models\BusinessUnit;
use App\Models\Document;
use App\Models\Lead;
use App\Models\LeadStage;
use App\Models\Opportunity;
use App\Models\OpportunityStage;
use App\Models\OwnershipHistory;
use App\Models\StatusHistory;
use App\Models\User;
use App\Services\AccountService;
use App\Services\LeadConversionService;
use App\Services\LeadService;
use App\Services\PipelineService;
use App\Support\Roles;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->seed(CatalogSeeder::class);
    $this->pfl = BusinessUnit::query()->create(['name' => 'PFL', 'code' => 'PFL', 'is_active' => true]);
    $this->pangea = BusinessUnit::query()->create(['name' => 'Pangea', 'code' => 'PANGEA', 'is_active' => true]);
});

if (! function_exists('crmUser')) {
    function crmUser(string $role, ?int $unitId = null): User
    {
        $user = User::factory()->create([
            'business_unit_id' => $unitId,
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }
}

if (! function_exists('makeLead')) {
    function makeLead(int $unitId, int $ownerId, array $extra = []): Lead
    {
        return Lead::query()->create(array_merge([
            'business_unit_id' => $unitId,
            'owner_id' => $ownerId,
            'first_name' => 'Test',
            'last_name' => 'Lead',
            'email' => fake()->unique()->safeEmail(),
            'mobile' => fake()->numerify('9#########'),
            'lead_stage_id' => LeadStage::query()->where('slug', 'new')->value('id'),
            'priority' => 'medium',
        ], $extra));
    }
}

it('hides the other business unit from direct requests', function () {
    $pfl = crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $pangeaOwner = crmUser(Roles::SALES_EXECUTIVE, $this->pangea->id);
    $lead = makeLead($this->pangea->id, $pangeaOwner->id, ['first_name' => 'Zara']);
    $account = Account::query()->create([
        'business_unit_id' => $this->pangea->id,
        'owner_id' => $pangeaOwner->id,
        'name' => 'Secret Account',
    ]);
    $opportunity = Opportunity::query()->create([
        'name' => 'Secret Deal',
        'business_unit_id' => $this->pangea->id,
        'account_id' => $account->id,
        'owner_id' => $pangeaOwner->id,
        'deal_value' => 1000,
        'probability' => 10,
        'opportunity_stage_id' => OpportunityStage::query()->where('slug', 'qualification')->value('id'),
    ]);
    $activity = Activity::query()->create([
        'business_unit_id' => $this->pangea->id,
        'lead_id' => $lead->id,
        'activity_type_id' => ActivityType::query()->where('slug', 'task')->value('id'),
        'subject' => 'Secret call',
        'activity_date' => now()->toDateString(),
        'assigned_to' => $pangeaOwner->id,
        'created_by' => $pangeaOwner->id,
    ]);
    $document = Document::query()->create([
        'documentable_type' => Lead::class,
        'documentable_id' => $lead->id,
        'business_unit_id' => $this->pangea->id,
        'path' => 'documents/secret.txt',
        'original_name' => 'secret.txt',
        'uploaded_by' => $pangeaOwner->id,
    ]);

    $this->actingAs($pfl)
        ->get(route('leads.show', $lead))->assertNotFound();
    $this->actingAs($pfl)
        ->get(route('accounts.show', $account))->assertNotFound();
    $this->actingAs($pfl)
        ->get(route('opportunities.show', $opportunity))->assertNotFound();
    $this->actingAs($pfl)
        ->get(route('activities.show', $activity))->assertNotFound();
    $this->actingAs($pfl)
        ->get(route('documents.download', $document))->assertNotFound();

    Livewire::actingAs($pfl)
        ->test(LeadForm::class, ['record' => $lead->id])
        ->assertNotFound();
});

it('limits a sales executive and manager to assigned leads and opportunities', function () {
    $owner = crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $other = crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $manager = crmUser(Roles::SALES_MANAGER, $this->pfl->id);
    $admin = crmUser(Roles::ADMIN, $this->pfl->id);
    $lead = makeLead($this->pfl->id, $owner->id);
    $managersLead = makeLead($this->pfl->id, $manager->id, ['first_name' => 'Mine']);
    $account = Account::query()->create([
        'business_unit_id' => $this->pfl->id,
        'owner_id' => $owner->id,
        'name' => 'Assign Account',
    ]);
    $stageId = OpportunityStage::query()->where('slug', 'qualification')->value('id');
    $opportunity = Opportunity::query()->create([
        'name' => 'Exec Deal',
        'business_unit_id' => $this->pfl->id,
        'account_id' => $account->id,
        'owner_id' => $owner->id,
        'deal_value' => 1000,
        'probability' => 10,
        'opportunity_stage_id' => $stageId,
    ]);
    $managersOpportunity = Opportunity::query()->create([
        'name' => 'Manager Deal',
        'business_unit_id' => $this->pfl->id,
        'account_id' => $account->id,
        'owner_id' => $manager->id,
        'deal_value' => 2000,
        'probability' => 20,
        'opportunity_stage_id' => $stageId,
    ]);

    $this->actingAs($other)->get(route('leads.show', $lead))->assertNotFound();
    $this->actingAs($manager)->get(route('leads.show', $lead))->assertNotFound();
    $this->actingAs($manager)->get(route('leads.show', $managersLead))->assertRedirect(route('leads.edit', $managersLead));
    $this->actingAs($admin)->get(route('leads.show', $lead))->assertRedirect(route('leads.edit', $lead));
    $this->actingAs($admin)->get(route('leads.edit', $lead))->assertOk();

    $this->actingAs($manager)->get(route('opportunities.show', $opportunity))->assertNotFound();
    $this->actingAs($manager)->get(route('opportunities.show', $managersOpportunity))->assertRedirect(route('opportunities.edit', $managersOpportunity));
    $this->actingAs($admin)->get(route('opportunities.show', $opportunity))->assertRedirect(route('opportunities.edit', $opportunity));
});

it('labels the assign field as assigned to on leads and opportunities', function () {
    $admin = crmUser(Roles::ADMIN, $this->pfl->id);
    $lead = makeLead($this->pfl->id, $admin->id, ['first_name' => 'Link']);

    Livewire::actingAs($admin)->test(LeadIndex::class)
        ->assertSee('Assigned to')
        ->assertSee(route('leads.edit', $lead), false);
    Livewire::actingAs($admin)->test(LeadForm::class)->assertSee('Assigned to');
    Livewire::actingAs($admin)->test(OpportunityIndex::class)->assertSee('Assigned to');
    Livewire::actingAs($admin)->test(OpportunityForm::class)->assertSee('Assigned to');
});

it('blocks finance from leads and keeps management read only across units', function () {
    $finance = crmUser(Roles::FINANCE_MANAGER, $this->pfl->id);
    $director = crmUser(Roles::MANAGEMENT, null);
    $owner = crmUser(Roles::SALES_EXECUTIVE, $this->pangea->id);
    $lead = makeLead($this->pangea->id, $owner->id);
    $pflLead = makeLead($this->pfl->id, crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id)->id);

    $this->actingAs($finance)->get(route('leads.index'))->assertForbidden();
    $this->actingAs($director)->get(route('leads.show', $lead))->assertRedirect(route('leads.edit', $lead));
    $this->actingAs($director)->get(route('leads.edit', $lead))->assertOk();
    $this->actingAs($director)->get(route('leads.show', $pflLead))->assertRedirect(route('leads.edit', $pflLead));

    Livewire::actingAs($director)
        ->test(LeadForm::class, ['record' => $lead->id])
        ->assertOk()
        ->assertDontSee('Save lead');
});

it('detects duplicate leads inside a business unit only', function () {
    $pfl = crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $pangea = crmUser(Roles::SALES_EXECUTIVE, $this->pangea->id);
    $stage = LeadStage::query()->where('slug', 'new')->value('id');
    $service = app(LeadService::class);

    $service->persist($pfl, [
        'first_name' => 'Asha',
        'email' => 'asha@example.com',
        'mobile' => '9845011111',
        'lead_stage_id' => $stage,
        'business_unit_id' => $this->pfl->id,
        'priority' => 'medium',
    ]);

    $service->persist($pangea, [
        'first_name' => 'Asha',
        'email' => 'asha@example.com',
        'mobile' => '9845011111',
        'lead_stage_id' => $stage,
        'business_unit_id' => $this->pangea->id,
        'priority' => 'medium',
    ]);

    expect(fn () => $service->persist($pfl, [
        'first_name' => 'Asha Again',
        'email' => 'asha@example.com',
        'lead_stage_id' => $stage,
        'business_unit_id' => $this->pfl->id,
        'priority' => 'medium',
    ]))->toThrow(ValidationException::class);

    expect(Lead::withoutGlobalScopes()->count())->toBe(2);
});

it('converts a qualified lead once and keeps the original', function () {
    $exec = crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $this->actingAs($exec);
    $lead = makeLead($this->pfl->id, $exec->id, [
        'lead_stage_id' => LeadStage::query()->where('slug', 'qualified')->value('id'),
        'company_name' => 'Acme Foods',
    ]);

    $input = [
        'account_name' => 'Acme Foods',
        'name' => 'Acme franchise',
        'deal_value' => 150000,
        'probability' => 30,
    ];

    $opportunity = app(LeadConversionService::class)->convert($exec, $lead, $input);

    expect($opportunity->lead_id)->toBe($lead->id);
    expect($opportunity->account_id)->not->toBeNull();
    expect(Account::query()->count())->toBe(1);
    expect(fn () => app(LeadConversionService::class)->convert($exec, $lead->fresh(), $input))
        ->toThrow(ValidationException::class);

    $fresh = Lead::withoutGlobalScopes()->find($lead->id);
    expect($fresh)->not->toBeNull();
    expect($fresh->converted_at)->not->toBeNull();
    expect($fresh->lead_stage_id)->toBe(LeadStage::query()->where('slug', 'converted')->value('id'));
    expect($fresh->stage?->slug)->toBe('converted');
    expect($fresh->stage?->name)->toBe('Converted');
    expect($fresh->deleted_at ?? null)->toBeNull();

    Livewire::actingAs($exec)
        ->test(LeadForm::class, ['record' => $fresh->id])
        ->assertSet('tab', 'converted')
        ->assertSet('lead.lead_stage_id', $fresh->lead_stage_id)
        ->assertSee('Converted');

    app(LeadService::class)->persist($exec, [
        'first_name' => $fresh->first_name,
        'email' => $fresh->email,
        'mobile' => $fresh->mobile,
        'lead_stage_id' => LeadStage::query()->where('slug', 'new')->value('id'),
        'business_unit_id' => $fresh->business_unit_id,
        'owner_id' => $fresh->owner_id,
        'priority' => 'medium',
    ], $fresh, true);

    expect($fresh->fresh()->stage?->slug)->toBe('converted');
});

it('reuses an existing account when converting a lead with the same email or mobile', function () {
    $admin = crmUser(Roles::ADMIN, $this->pfl->id);
    $this->actingAs($admin);
    $qualified = LeadStage::query()->where('slug', 'qualified')->value('id');
    $first = makeLead($this->pfl->id, $admin->id, [
        'lead_stage_id' => $qualified,
        'email' => 'same.customer@example.com',
        'mobile' => '9876500001',
        'company_name' => 'First Co',
    ]);
    $second = makeLead($this->pfl->id, $admin->id, [
        'lead_stage_id' => $qualified,
        'email' => 'same.customer@example.com',
        'mobile' => '9876500002',
        'company_name' => 'Second Co',
        'first_name' => 'Other',
    ]);

    $firstDeal = app(LeadConversionService::class)->convert($admin, $first, [
        'account_name' => 'First Co',
        'name' => 'First deal',
        'deal_value' => 10000,
        'probability' => 20,
    ]);
    $secondDeal = app(LeadConversionService::class)->convert($admin, $second, [
        'account_name' => 'Second Co',
        'name' => 'Second deal',
        'deal_value' => 20000,
        'probability' => 20,
    ]);

    expect(Account::query()->count())->toBe(1)
        ->and($secondDeal->account_id)->toBe($firstDeal->account_id);
});

it('blocks conversion when email and mobile match two different accounts', function () {
    $admin = crmUser(Roles::ADMIN, $this->pfl->id);
    $this->actingAs($admin);
    Account::query()->create([
        'business_unit_id' => $this->pfl->id,
        'owner_id' => $admin->id,
        'name' => 'Email Account',
        'email' => 'split@example.com',
        'mobile' => '9000000001',
    ]);
    Account::query()->create([
        'business_unit_id' => $this->pfl->id,
        'owner_id' => $admin->id,
        'name' => 'Mobile Account',
        'email' => 'other@example.com',
        'mobile' => '9000000002',
    ]);
    $lead = makeLead($this->pfl->id, $admin->id, [
        'lead_stage_id' => LeadStage::query()->where('slug', 'qualified')->value('id'),
        'email' => 'split@example.com',
        'mobile' => '9000000002',
    ]);

    expect(fn () => app(LeadConversionService::class)->convert($admin, $lead, [
        'name' => 'Split deal',
        'probability' => 20,
    ]))->toThrow(ValidationException::class);
});

it('blocks saving an account with a duplicate email or mobile in the same unit', function () {
    $admin = crmUser(Roles::ADMIN, $this->pfl->id);
    $this->actingAs($admin);
    Account::query()->create([
        'business_unit_id' => $this->pfl->id,
        'owner_id' => $admin->id,
        'name' => 'Existing Customer',
        'email' => 'dup@example.com',
        'mobile' => '9111111111',
    ]);

    expect(fn () => app(AccountService::class)->persist($admin, [
        'name' => 'New Customer',
        'business_unit_id' => $this->pfl->id,
        'owner_id' => $admin->id,
        'email' => 'dup@example.com',
        'mobile' => '9222222222',
        'account_type_id' => '',
        'industry_id' => '',
    ]))->toThrow(ValidationException::class);
});

it('records stage and ownership changes', function () {
    $manager = crmUser(Roles::SALES_MANAGER, $this->pfl->id);
    $exec = crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $this->actingAs($manager);
    $lead = makeLead($this->pfl->id, $manager->id);
    $contacted = LeadStage::query()->where('slug', 'contacted')->value('id');

    $lead->update([
        'lead_stage_id' => $contacted,
        'owner_id' => $exec->id,
    ]);

    expect(StatusHistory::query()->where('subject_id', $lead->id)->count())->toBeGreaterThan(1);
    expect(OwnershipHistory::query()->where('subject_id', $lead->id)->count())->toBeGreaterThan(1);
});

it('calculates weighted pipeline from open deals only', function () {
    $manager = crmUser(Roles::SALES_MANAGER, $this->pfl->id);
    $this->actingAs($manager);
    $account = Account::query()->create([
        'business_unit_id' => $this->pfl->id,
        'owner_id' => $manager->id,
        'name' => 'Pipeline Co',
    ]);
    $open = OpportunityStage::query()->where('slug', 'qualification')->value('id');
    $won = OpportunityStage::query()->where('slug', 'won')->value('id');

    foreach ([[10000, 50, $open], [20000, 25, $open], [99999, 100, $won]] as [$value, $probability, $stage]) {
        Opportunity::query()->create([
            'name' => 'Deal '.$value,
            'business_unit_id' => $this->pfl->id,
            'account_id' => $account->id,
            'owner_id' => $manager->id,
            'deal_value' => $value,
            'probability' => $probability,
            'opportunity_stage_id' => $stage,
        ]);
    }

    $summary = app(PipelineService::class)->summary();

    expect($summary['weighted'])->toEqual(10000.0);
    expect($summary['count'])->toBe(2);
});

it('disqualifies a lead from the header action', function () {
    $admin = crmUser(Roles::ADMIN, $this->pfl->id);
    $lead = makeLead($this->pfl->id, $admin->id);

    Livewire::actingAs($admin)
        ->test(LeadForm::class, ['record' => $lead->id])
        ->assertSee('Disqualify lead')
        ->call('disqualify')
        ->assertRedirect(route('leads.edit', $lead));

    expect($lead->fresh()->stage?->slug)->toBe('disqualified');

    Livewire::actingAs($admin)
        ->test(LeadForm::class, ['record' => $lead->id])
        ->assertDontSee('Disqualify lead')
        ->assertSee('This lead is disqualified.');
});

it('includes converted in the stage dropdown and sends a qualified lead to convert', function () {
    $admin = crmUser(Roles::ADMIN, $this->pfl->id);
    $convertedId = LeadStage::query()->where('slug', 'converted')->value('id');
    $lead = makeLead($this->pfl->id, $admin->id, [
        'lead_stage_id' => LeadStage::query()->where('slug', 'qualified')->value('id'),
    ]);

    Livewire::actingAs($admin)
        ->test(LeadForm::class, ['record' => $lead->id])
        ->assertSee('Converted')
        ->set('lead.lead_stage_id', $convertedId)
        ->assertRedirect(route('leads.convert', $lead));

    expect($lead->fresh()->converted_at)->toBeNull()
        ->and($lead->fresh()->stage?->slug)->toBe('converted');
});

it('sets the lead stage to converted when converted is saved', function () {
    $admin = crmUser(Roles::ADMIN, $this->pfl->id);
    $convertedId = LeadStage::query()->where('slug', 'converted')->value('id');
    $lead = makeLead($this->pfl->id, $admin->id);

    Livewire::actingAs($admin)
        ->test(LeadForm::class, ['record' => $lead->id])
        ->set('lead.lead_stage_id', $convertedId)
        ->call('save')
        ->assertRedirect();

    $fresh = $lead->fresh();
    expect($fresh->lead_stage_id)->toBe($convertedId)
        ->and($fresh->stage?->slug)->toBe('converted');
});

it('shows pipeline stage tabs with activity on the right and save at both ends', function () {
    $admin = crmUser(Roles::ADMIN, $this->pfl->id);
    $lead = makeLead($this->pfl->id, $admin->id);

    $page = Livewire::actingAs($admin)->test(LeadForm::class, ['record' => $lead->id]);
    $page->assertSee('New Lead')
        ->assertSee('Attempting Contact')
        ->assertSee('Contacted')
        ->assertSee('Qualified')
        ->assertSee('Nurturing / Follow-up')
        ->assertSee('Converted')
        ->assertSee('Log activity')
        ->assertSee('Save lead');

    foreach (['new', 'attempting-contact', 'contacted', 'qualified', 'nurturing', 'converted'] as $tab) {
        $page->call('setTab', $tab)->assertSee('Log activity')->assertSee('Save lead');
    }

    $page->call('setTab', 'new')->assertSee('Lead received through website, calls, referrals or marketing.');
    $page->call('setTab', 'converted')->assertSee('Creates the customer account first, then an opportunity linked to that account.');
    $page->assertSee('See all activity');
    $page->call('setTab', 'activity')->assertSee('All activity')->assertSee('Log activity')->assertDontSee('See all activity');
});

it('shows five latest activities and the rest on the activity tab', function () {
    $admin = crmUser(Roles::ADMIN, $this->pfl->id);
    $this->actingAs($admin);
    $lead = makeLead($this->pfl->id, $admin->id);
    $typeId = ActivityType::query()->where('slug', 'task')->value('id');

    foreach (range(1, 6) as $index) {
        Activity::query()->create([
            'business_unit_id' => $this->pfl->id,
            'lead_id' => $lead->id,
            'activity_type_id' => $typeId,
            'subject' => 'Note '.$index,
            'activity_date' => now()->subDays(6 - $index)->toDateString(),
            'assigned_to' => $admin->id,
            'created_by' => $admin->id,
        ]);
    }

    $page = Livewire::actingAs($admin)->test(LeadForm::class, ['record' => $lead->id]);
    $page->assertSee('Note 6')
        ->assertSee('Note 2')
        ->assertDontSee('Note 1')
        ->assertSee('See all activity');

    $page->call('setTab', 'activity')
        ->assertSee('Note 1')
        ->assertSee('Note 6')
        ->assertSee('Log activity');
});

it('shows account, contact and opportunity on the converted tab', function () {
    $admin = crmUser(Roles::ADMIN, $this->pfl->id);
    $this->actingAs($admin);
    $lead = makeLead($this->pfl->id, $admin->id, [
        'lead_stage_id' => LeadStage::query()->where('slug', 'qualified')->value('id'),
        'company_name' => 'Harbor Foods',
        'first_name' => 'Meera',
        'last_name' => 'Kapoor',
    ]);
    app(LeadConversionService::class)->convert($admin, $lead, [
        'account_name' => 'Harbor Foods',
        'name' => 'Harbor cafe deal',
        'deal_value' => 150000,
        'probability' => 30,
    ]);

    Livewire::actingAs($admin)
        ->test(LeadForm::class, ['record' => $lead->id])
        ->call('setTab', 'converted')
        ->assertSee('Harbor Foods')
        ->assertSee('Meera Kapoor')
        ->assertSee('Harbor cafe deal');
});

it('shows opportunity timeline beside the form', function () {
    $admin = crmUser(Roles::ADMIN, $this->pfl->id);
    $account = Account::query()->create([
        'business_unit_id' => $this->pfl->id,
        'owner_id' => $admin->id,
        'name' => 'Timeline Account',
    ]);
    $opportunity = Opportunity::query()->create([
        'name' => 'Timeline Deal',
        'business_unit_id' => $this->pfl->id,
        'account_id' => $account->id,
        'owner_id' => $admin->id,
        'deal_value' => 1000,
        'probability' => 10,
        'opportunity_stage_id' => OpportunityStage::query()->where('slug', 'qualification')->value('id'),
    ]);

    Livewire::actingAs($admin)
        ->test(OpportunityForm::class, ['record' => $opportunity->id])
        ->assertSee('Timeline')
        ->assertSee('Add activity')
        ->assertSee('Save opportunity');
});
