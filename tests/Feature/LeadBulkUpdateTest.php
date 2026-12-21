<?php

use App\Livewire\Leads\Index as LeadIndex;
use App\Models\BusinessUnit;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\LeadStage;
use App\Models\MetaCampaign;
use App\Models\MetaConnection;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->seed(CatalogSeeder::class);
    $this->pfl = BusinessUnit::query()->create(['name' => 'PFL', 'code' => 'PFL', 'is_active' => true]);
    $this->pangea = BusinessUnit::query()->create(['name' => 'Pangea', 'code' => 'PANGEA', 'is_active' => true]);
});

it('bulk-updates owner, source, business unit, campaign, and priority', function () {
    $admin = bulkLeadUser(Roles::SUPER_ADMIN);
    $owner = bulkLeadUser(Roles::SALES_MANAGER, $this->pangea->id);
    $website = LeadSource::query()->where('slug', 'website')->value('id');
    $lead = bulkLead($this->pfl->id, $admin->id, [
        'priority' => 'low',
        'lead_source_id' => LeadSource::query()->where('slug', 'fb')->value('id'),
        'campaign_name' => 'Old campaign',
    ]);
    $campaign = bulkCampaign($this->pangea->id, 'South Ex Pangea');
    $stageId = LeadStage::query()->where('slug', 'contacted')->value('id');

    Livewire::actingAs($admin)
        ->test(LeadIndex::class)
        ->set('selected', [$lead->id])
        ->set('assignTo', (string) $owner->id)
        ->set('bulkSourceId', (string) $website)
        ->set('bulkUnitId', (string) $this->pangea->id)
        ->set('bulkCampaign', 'South Ex Pangea')
        ->set('bulkPriority', 'urgent')
        ->set('bulkStageId', (string) $stageId)
        ->call('bulkUpdate')
        ->assertSet('bulkMessage', '1 lead(s) updated.');

    $lead->refresh();
    expect($lead->owner_id)->toBe($owner->id)
        ->and($lead->lead_source_id)->toBe($website)
        ->and($lead->business_unit_id)->toBe($this->pangea->id)
        ->and($lead->campaign_name)->toBe('South Ex Pangea')
        ->and($lead->lead_campaign)->toBe('South Ex Pangea')
        ->and($lead->campaign_external_id)->toBe($campaign->external_id)
        ->and($lead->priority)->toBe('urgent')
        ->and($lead->lead_stage_id)->toBe($stageId);
});

it('leaves blank bulk fields unchanged', function () {
    $admin = bulkLeadUser(Roles::ADMIN, $this->pfl->id);
    $lead = bulkLead($this->pfl->id, $admin->id, [
        'priority' => 'medium',
        'lead_source_id' => LeadSource::query()->where('slug', 'fb')->value('id'),
        'campaign_name' => 'Keep me',
    ]);

    Livewire::actingAs($admin)
        ->test(LeadIndex::class)
        ->set('selected', [$lead->id])
        ->set('bulkPriority', 'high')
        ->call('bulkUpdate');

    $lead->refresh();
    expect($lead->priority)->toBe('high')
        ->and($lead->owner_id)->toBe($admin->id)
        ->and($lead->lead_source_id)->toBe(LeadSource::query()->where('slug', 'fb')->value('id'))
        ->and($lead->campaign_name)->toBe('Keep me')
        ->and($lead->business_unit_id)->toBe($this->pfl->id);
});

it('does not let a sales executive change owner or business unit', function () {
    $executive = bulkLeadUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $other = bulkLeadUser(Roles::SALES_MANAGER, $this->pfl->id);
    $lead = bulkLead($this->pfl->id, $executive->id);

    Livewire::actingAs($executive)
        ->test(LeadIndex::class)
        ->assertDontSee('Business unit', false)
        ->set('selected', [$lead->id])
        ->set('assignTo', (string) $other->id)
        ->set('bulkUnitId', (string) $this->pangea->id)
        ->set('bulkPriority', 'high')
        ->call('bulkUpdate')
        ->assertSet('bulkMessage', '1 lead(s) updated.');

    expect($lead->refresh()->owner_id)->toBe($executive->id)
        ->and($lead->business_unit_id)->toBe($this->pfl->id)
        ->and($lead->priority)->toBe('high');
});

it('filters leads by business unit instead of campaign brand names', function () {
    $admin = bulkLeadUser(Roles::SUPER_ADMIN);
    bulkLead($this->pfl->id, $admin->id, ['first_name' => 'PflPerson']);
    bulkLead($this->pangea->id, $admin->id, ['first_name' => 'PangeaPerson']);

    Livewire::actingAs($admin)->test(LeadIndex::class)
        ->assertSee('All business units')
        ->assertDontSee('All campaign names')
        ->set('unitId', (string) $this->pfl->id)
        ->assertSee('PflPerson')
        ->assertDontSee('PangeaPerson')
        ->set('unitId', (string) $this->pangea->id)
        ->assertSee('PangeaPerson')
        ->assertDontSee('PflPerson');
});

it('lists newly added lead campaigns in the all campaigns filter', function () {
    $admin = bulkLeadUser(Roles::SUPER_ADMIN);
    bulkCampaign($this->pfl->id, 'Meta South Ex');
    bulkLead($this->pfl->id, $admin->id, [
        'first_name' => 'Imported',
        'campaign_name' => 'Brand New Walk-in',
        'lead_campaign' => 'Brand New Walk-in',
    ]);
    bulkLead($this->pangea->id, $admin->id, [
        'first_name' => 'OtherUnit',
        'campaign_name' => 'Pangea Only Drive',
        'lead_campaign' => 'Pangea Only Drive',
    ]);

    Livewire::actingAs($admin)
        ->test(LeadIndex::class)
        ->assertSeeHtml('value="Brand New Walk-in"')
        ->assertSeeHtml('value="Meta South Ex"')
        ->assertSeeHtml('value="Pangea Only Drive"')
        ->set('campaignName', 'Brand New Walk-in')
        ->assertSee('Imported')
        ->assertDontSee('OtherUnit')
        ->set('campaignName', '')
        ->set('unitId', (string) $this->pfl->id)
        ->assertSeeHtml('value="Brand New Walk-in"')
        ->assertDontSeeHtml('value="Pangea Only Drive"');
});

it('lists every campaign name and source on bulk update, shows source, and hides company', function () {
    $admin = bulkLeadUser(Roles::SUPER_ADMIN);
    bulkCampaign($this->pfl->id, 'Meta South Ex');
    bulkLead($this->pangea->id, $admin->id, [
        'first_name' => 'Imported',
        'company_name' => 'Hidden Company Ltd',
        'campaign_name' => 'CSV Walk-in Drive',
        'lead_source_id' => LeadSource::query()->where('slug', 'website')->value('id'),
    ]);

    Livewire::actingAs($admin)
        ->test(LeadIndex::class)
        ->assertSee('Meta South Ex')
        ->assertSee('CSV Walk-in Drive')
        ->assertSee('Website')
        ->assertSee('FB')
        ->assertSee('IG')
        ->assertSeeHtml('<th>Source</th>')
        ->assertDontSeeHtml('<th>Company</th>')
        ->assertDontSeeHtml('<th>Channel</th>')
        ->assertDontSee('Hidden Company Ltd');
});

it('selects every lead that matches the current filters', function () {
    $admin = bulkLeadUser(Roles::ADMIN, $this->pfl->id);
    $first = bulkLead($this->pfl->id, $admin->id, ['first_name' => 'Alpha']);
    $second = bulkLead($this->pfl->id, $admin->id, ['first_name' => 'Bravo']);
    bulkLead($this->pangea->id, bulkLeadUser(Roles::ADMIN, $this->pangea->id)->id, ['first_name' => 'Other']);

    $component = Livewire::actingAs($admin)
        ->test(LeadIndex::class)
        ->assertSee('Select all')
        ->call('selectAll');

    expect($component->get('selected'))->toEqualCanonicalizing([(string) $first->id, (string) $second->id]);

    $component->call('clearSelection')->assertSet('selected', []);
});

function bulkLeadUser(string $role, ?int $unitId = null): User
{
    $user = User::factory()->create([
        'business_unit_id' => $unitId,
        'is_active' => true,
    ]);
    $user->assignRole($role);

    return $user;
}

function bulkLead(int $unitId, int $ownerId, array $extra = []): Lead
{
    return Lead::query()->create(array_merge([
        'business_unit_id' => $unitId,
        'owner_id' => $ownerId,
        'first_name' => 'Bulk',
        'last_name' => 'Lead',
        'email' => fake()->unique()->safeEmail(),
        'mobile' => fake()->numerify('9#########'),
        'lead_stage_id' => LeadStage::query()->where('slug', 'new')->value('id'),
        'priority' => 'medium',
    ], $extra));
}

function bulkCampaign(int $unitId, string $name): MetaCampaign
{
    $connection = MetaConnection::query()->create([
        'business_unit_id' => $unitId,
        'app_id' => '123',
        'page_id' => 'page',
        'ad_account_id' => 'act_1',
        'app_secret' => 'secret',
        'access_token' => 'token',
        'webhook_verify_token' => 'verify',
        'is_enabled' => true,
    ]);

    return MetaCampaign::query()->create([
        'meta_connection_id' => $connection->id,
        'business_unit_id' => $unitId,
        'external_id' => 'camp-'.$unitId,
        'name' => $name,
        'effective_status' => 'ACTIVE',
    ]);
}
