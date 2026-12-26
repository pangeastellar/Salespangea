<?php

use App\Livewire\Settings\Meta as MetaSettings;
use App\Models\Activity;
use App\Models\BusinessUnit;
use App\Models\Lead;
use App\Models\LeadStage;
use App\Models\MetaCampaign;
use App\Models\MetaConnection;
use App\Models\MetaLeadReview;
use App\Models\User;
use App\Services\Meta\MetaLeadImporter;
use App\Support\Roles;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->seed(CatalogSeeder::class);
    $this->pfl = BusinessUnit::query()->create(['name' => 'PFL', 'code' => 'PFL', 'is_active' => true]);
    $this->pangea = BusinessUnit::query()->create(['name' => 'Pangea', 'code' => 'PANGEA', 'is_active' => true]);
});

function metaConnection(int $unitId, int $ownerId, array $extra = []): MetaConnection
{
    return MetaConnection::query()->create(array_merge([
        'business_unit_id' => $unitId,
        'app_id' => 'app-1',
        'graph_version' => 'v26.0',
        'page_id' => 'page-pfl',
        'ad_account_id' => 'act_100',
        'app_secret' => 'super-secret-value',
        'access_token' => 'super-token-value-1234',
        'webhook_verify_token' => 'verify-token-value',
        'default_owner_id' => $ownerId,
        'is_enabled' => true,
    ], $extra));
}

function fakeMeta(array $map): void
{
    Http::fake(function ($request) use ($map) {
        $url = $request->url();
        foreach ($map as $needle => $payload) {
            if (str_contains($url, $needle)) {
                return Http::response($payload['body'], $payload['status'] ?? 200);
            }
        }

        if (str_contains($url, 'fields=id%2Cname%2Caccess_token') || str_contains($url, 'fields=id,name,access_token')) {
            return Http::response(['id' => 'page-pfl', 'name' => 'PFL Page', 'access_token' => 'page-token-abc']);
        }

        return Http::response(['error' => ['message' => 'Unexpected Meta URL '.$url]], 404);
    });
}

it('keeps the token off the settings page and shows a permission error without importing', function () {
    $admin = crmUser(Roles::ADMIN, $this->pfl->id);
    $owner = crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id);

    Livewire::actingAs($admin)->test(MetaSettings::class)
        ->set('forms.'.$this->pfl->id.'.app_id', '999')
        ->set('forms.'.$this->pfl->id.'.page_id', 'page-pfl')
        ->set('forms.'.$this->pfl->id.'.ad_account_id', 'act_100')
        ->set('forms.'.$this->pfl->id.'.app_secret', 'super-secret-value')
        ->set('forms.'.$this->pfl->id.'.access_token', 'super-token-value-1234')
        ->set('forms.'.$this->pfl->id.'.default_owner_id', $owner->id)
        ->call('save', $this->pfl->id)
        ->assertDontSee('super-token-value-1234')
        ->assertDontSee('super-secret-value');

    fakeMeta([
        'page-pfl' => ['body' => ['error' => ['message' => 'Requires leads_retrieval permission']], 'status' => 400],
    ]);

    Livewire::actingAs($admin)->test(MetaSettings::class)
        ->call('testConnection', $this->pfl->id)
        ->assertSee('Requires leads_retrieval permission');

    expect(Lead::withoutGlobalScopes()->count())->toBe(0);
    expect(crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id)->can('meta.manage'))->toBeFalse();
    $this->actingAs(crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id))->get(route('settings.meta'))->assertForbidden();
});

it('reads one real lead id on a successful access test', function () {
    $admin = crmUser(Roles::ADMIN, $this->pfl->id);
    $owner = crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    metaConnection($this->pfl->id, $owner->id);
    fakeMeta([
        'leadgen_forms' => ['body' => ['data' => [['id' => 'form-1', 'name' => 'Franchise form']]]],
        'form-1/leads' => ['body' => ['data' => [['id' => 'lg-real', 'created_time' => '2026-11-27T10:00:00+0000', 'field_data' => [['name' => 'email', 'values' => ['hidden@example.com']]]]]]],
        'page-pfl' => ['body' => ['id' => 'page-pfl', 'name' => 'PFL Page', 'access_token' => 'page-token-abc']],
    ]);

    Livewire::actingAs($admin)->test(MetaSettings::class)
        ->call('testConnection', $this->pfl->id)
        ->assertSee('PFL Page')
        ->assertSee('lg-real')
        ->assertDontSee('hidden@example.com');

    $leadRequest = collect(Http::recorded())->first(fn ($pair) => str_contains($pair[0]->url(), 'leadgen_forms'));
    expect($leadRequest[0]->data()['access_token'])->toBe('page-token-abc');
    expect(Lead::withoutGlobalScopes()->count())->toBe(0);
});

it('imports paused campaigns and flags a conflicting campaign name', function () {
    $owner = crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $connection = metaConnection($this->pfl->id, $owner->id);
    fakeMeta([
        'act_100/campaigns' => ['body' => ['data' => [
            ['id' => 'camp-paused', 'name' => 'PFL Offers', 'effective_status' => 'PAUSED'],
            ['id' => 'camp-archived', 'name' => 'PFL Old', 'effective_status' => 'ARCHIVED'],
            ['id' => 'camp-conflict', 'name' => 'Pangea Special', 'effective_status' => 'ACTIVE'],
        ]]],
        'camp-paused/ads' => ['body' => ['data' => [['id' => 'ad-1', 'name' => 'Ad', 'adset' => ['id' => 'set-1', 'name' => 'PFL Insta Prospecting']]]]],
        'ad-1/leads' => ['body' => ['data' => [[
            'id' => 'lg-9',
            'ad_id' => 'ad-1',
            'ad_name' => 'Ad one',
            'adset_id' => 'set-1',
            'adset_name' => 'PFL Insta Prospecting',
            'field_data' => [
                ['name' => 'full_name', 'values' => ['Asha Rao']],
                ['name' => 'email', 'values' => ['asha.meta@example.com']],
                ['name' => 'phone_number', 'values' => ['+91 98450 22222']],
                ['name' => 'city', 'values' => ['Bengaluru']],
                ['name' => 'job_title', 'values' => ['Owner']],
                ['name' => 'budget', 'values' => ['250000']],
                ['name' => 'Will this be your first venture?', 'values' => ['Yes, a cafe in the city']],
            ],
        ]]]],
        'camp-conflict/ads' => ['body' => ['data' => [['id' => 'ad-2', 'name' => 'Ad 2', 'adset' => ['id' => 'set-2', 'name' => 'PFL Facebook Leads']]]]],
        'ad-2/leads' => ['body' => ['data' => [[
            'id' => 'lg-10',
            'ad_id' => 'ad-2',
            'ad_name' => 'Ad two',
            'adset_name' => 'PFL Facebook Leads',
            'field_data' => [
                ['name' => 'full_name', 'values' => ['Ravi Das']],
                ['name' => 'email', 'values' => ['ravi.meta@example.com']],
                ['name' => 'phone_number', 'values' => ['9845033333']],
                ['name' => 'budget', 'values' => ['10 lakh']],
            ],
        ]]]],
    ]);

    $counts = app(MetaLeadImporter::class)->sync($connection);

    expect($counts['leads_created'])->toBe(2)
        ->and($counts['reviews_opened'])->toBe(1)
        ->and(MetaCampaign::query()->where('external_id', 'camp-paused')->first()->isFetchable())->toBeTrue()
        ->and(MetaCampaign::query()->where('external_id', 'camp-archived')->first()->isFetchable())->toBeFalse()
        ->and(MetaCampaign::query()->where('external_id', 'camp-conflict')->first()->name_flag)->toBe('conflict');

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'camp-archived/ads'));

    $instagram = Lead::withoutGlobalScopes()->where('external_id', 'lg-9')->first();
    $facebook = Lead::withoutGlobalScopes()->where('external_id', 'lg-10')->first();

    expect($instagram->external_platform)->toBe('instagram')
        ->and($instagram->first_name)->toBe('Asha')
        ->and($instagram->last_name)->toBe('Rao')
        ->and($instagram->email)->toBe('asha.meta@example.com')
        ->and($instagram->city)->toBe('Bengaluru')
        ->and($instagram->job_title)->toBe('Owner')
        ->and($instagram->first_venture)->toBe('Yes, a cafe in the city')
        ->and((float) $instagram->expected_investment)->toBe(250000.0)
        ->and($instagram->business_unit_id)->toBe($this->pfl->id)
        ->and($facebook->external_platform)->toBe('facebook')
        ->and($facebook->meta_name_flag)->toBe('conflict')
        ->and($facebook->expected_investment)->toBeNull()
        ->and($facebook->description)->toContain('10 lakh')
        ->and($facebook->business_unit_id)->toBe($this->pfl->id);

    app(MetaLeadImporter::class)->sync($connection->fresh());
    expect(Lead::withoutGlobalScopes()->where('external_id', 'lg-9')->count())->toBe(1);

    $pangea = crmUser(Roles::SALES_EXECUTIVE, $this->pangea->id);
    $this->actingAs($pangea)->get(route('leads.show', $instagram))->assertNotFound();
});

it('adds a repeat enquiry to the existing lead and flags a split match', function () {
    $owner = crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $connection = metaConnection($this->pfl->id, $owner->id);
    $existing = makeLead($this->pfl->id, $owner->id, ['email' => 'asha.meta@example.com', 'mobile' => '9000000001', 'first_name' => 'Asha']);
    $other = makeLead($this->pfl->id, $owner->id, ['email' => 'other.meta@example.com', 'mobile' => '9000000002', 'first_name' => 'Other']);

    fakeMeta([
        'act_100/campaigns' => ['body' => ['data' => [
            ['id' => 'camp-pfl', 'name' => 'PFL Repeat', 'effective_status' => 'ACTIVE'],
        ]]],
        'camp-pfl/ads' => ['body' => ['data' => [[
            'id' => 'ad-repeat',
            'name' => 'Repeat ad',
            'adset' => ['id' => 'set-r', 'name' => 'PFL Facebook Leads'],
        ]]]],
        'ad-repeat/leads' => ['body' => ['data' => [
            [
                'id' => 'lg-repeat',
                'adset_name' => 'PFL Facebook Leads',
                'field_data' => [
                    ['name' => 'email', 'values' => ['asha.meta@example.com']],
                    ['name' => 'phone_number', 'values' => ['9000000099']],
                    ['name' => 'full_name', 'values' => ['Asha Again']],
                ],
            ],
            [
                'id' => 'lg-split',
                'adset_name' => 'PFL Facebook Leads',
                'field_data' => [
                    ['name' => 'email', 'values' => ['asha.meta@example.com']],
                    ['name' => 'phone_number', 'values' => ['9000000002']],
                ],
            ],
        ]]],
    ]);

    $counts = app(MetaLeadImporter::class)->sync($connection);

    expect($counts['repeats_attached'])->toBe(1)
        ->and($counts['reviews_opened'])->toBe(1)
        ->and(Lead::withoutGlobalScopes()->where('external_id', 'lg-repeat')->exists())->toBeFalse()
        ->and(Activity::withoutGlobalScopes()->where('lead_id', $existing->id)->where('subject', 'Meta enquiry repeated')->exists())->toBeTrue()
        ->and($owner->fresh()->notifications)->toHaveCount(1);

    $review = MetaLeadReview::query()->where('reason', 'split_match')->first();
    expect($review->email_lead_id)->toBe($existing->id)
        ->and($review->mobile_lead_id)->toBe($other->id)
        ->and($review->lead_id)->toBeNull();
});

it('rejects a bad webhook signature and imports a valid one', function () {
    $owner = crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    metaConnection($this->pfl->id, $owner->id);
    $body = json_encode([
        'object' => 'page',
        'entry' => [[
            'id' => 'page-pfl',
            'changes' => [[
                'field' => 'leadgen',
                'value' => ['leadgen_id' => 'lg-web', 'page_id' => 'page-pfl'],
            ]],
        ]],
    ], JSON_THROW_ON_ERROR);

    $this->call('POST', '/webhooks/meta', [], [], [], [
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256=bad',
        'CONTENT_TYPE' => 'application/json',
    ], $body)->assertForbidden();
    expect(Lead::withoutGlobalScopes()->where('external_id', 'lg-web')->exists())->toBeFalse();

    fakeMeta([
        'lg-web' => ['body' => [
            'id' => 'lg-web',
            'campaign_id' => 'camp-web',
            'campaign_name' => 'PFL Web',
            'adset_name' => 'PFL Insta Prospecting',
            'field_data' => [
                ['name' => 'full_name', 'values' => ['Web Lead']],
                ['name' => 'email', 'values' => ['web.meta@example.com']],
                ['name' => 'phone_number', 'values' => ['9845044444']],
            ],
        ]],
        'camp-web' => ['body' => ['id' => 'camp-web', 'name' => 'PFL Web', 'effective_status' => 'PAUSED']],
    ]);

    $signature = 'sha256='.hash_hmac('sha256', $body, 'super-secret-value');
    $this->call('POST', '/webhooks/meta', [], [], [], [
        'HTTP_X_HUB_SIGNATURE_256' => $signature,
        'CONTENT_TYPE' => 'application/json',
    ], $body)->assertOk();

    $lead = Lead::withoutGlobalScopes()->where('external_id', 'lg-web')->first();
    expect($lead)->not->toBeNull()
        ->and($lead->external_platform)->toBe('instagram')
        ->and($lead->campaign_name)->toBe('PFL Web')
        ->and(MetaCampaign::query()->where('external_id', 'camp-web')->first()->effective_status)->toBe('PAUSED');
});

it('answers the webhook challenge only for a stored verify token', function () {
    $owner = crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    metaConnection($this->pfl->id, $owner->id);

    $this->get('/webhooks/meta?hub.mode=subscribe&hub.verify_token=verify-token-value&hub.challenge=12345')
        ->assertOk()
        ->assertSee('12345');

    $this->get('/webhooks/meta?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=12345')
        ->assertForbidden();
});

it('rotates new Meta leads among active Sales Executives in the same unit', function () {
    enableLeadRoundRobin($this->pfl);
    enableLeadRoundRobin($this->pangea);
    $pflA = crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $inactive = crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $inactive->update(['is_active' => false]);
    $pflB = crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $pangeaExec = crmUser(Roles::SALES_EXECUTIVE, $this->pangea->id);

    $pflConnection = metaConnection($this->pfl->id, $pflA->id);
    $pangeaConnection = metaConnection($this->pangea->id, $pangeaExec->id, [
        'page_id' => 'page-pangea',
        'ad_account_id' => 'act_200',
    ]);

    fakeMeta([
        'act_100/campaigns' => ['body' => ['data' => [
            ['id' => 'camp-pfl-rr', 'name' => 'PFL RR', 'effective_status' => 'ACTIVE'],
        ]]],
        'camp-pfl-rr/ads' => ['body' => ['data' => [[
            'id' => 'ad-pfl-rr',
            'name' => 'Ad',
            'adset' => ['id' => 'set-pfl-rr', 'name' => 'PFL Facebook Leads'],
        ]]]],
        'ad-pfl-rr/leads' => ['body' => ['data' => [
            roundRobinGraphLead('lg-rr-1', 'One Pfl', 'one.rr@example.com', '9845000001'),
            roundRobinGraphLead('lg-rr-2', 'Two Pfl', 'two.rr@example.com', '9845000002'),
            roundRobinGraphLead('lg-rr-3', 'Three Pfl', 'three.rr@example.com', '9845000003'),
        ]]],
        'act_200/campaigns' => ['body' => ['data' => [
            ['id' => 'camp-pangea-rr', 'name' => 'Pangea RR', 'effective_status' => 'ACTIVE'],
        ]]],
        'camp-pangea-rr/ads' => ['body' => ['data' => [[
            'id' => 'ad-pangea-rr',
            'name' => 'Ad',
            'adset' => ['id' => 'set-pangea-rr', 'name' => 'Pangea Facebook Leads'],
        ]]]],
        'ad-pangea-rr/leads' => ['body' => ['data' => [
            roundRobinGraphLead('lg-rr-pangea', 'Pangea Lead', 'pangea.rr@example.com', '9845000099'),
        ]]],
        'page-pangea' => ['body' => ['id' => 'page-pangea', 'name' => 'Pangea Page', 'access_token' => 'page-token-abc']],
    ]);

    app(MetaLeadImporter::class)->sync($pflConnection);
    app(MetaLeadImporter::class)->sync($pangeaConnection);

    expect(Lead::withoutGlobalScopes()->where('external_id', 'lg-rr-1')->value('owner_id'))->toBe($pflA->id)
        ->and(Lead::withoutGlobalScopes()->where('external_id', 'lg-rr-2')->value('owner_id'))->toBe($pflB->id)
        ->and(Lead::withoutGlobalScopes()->where('external_id', 'lg-rr-3')->value('owner_id'))->toBe($pflA->id)
        ->and(Lead::withoutGlobalScopes()->where('external_id', 'lg-rr-pangea')->value('owner_id'))->toBe($pangeaExec->id)
        ->and(Lead::withoutGlobalScopes()->where('owner_id', $inactive->id)->exists())->toBeFalse();
});

it('does not reassign the owner when a Meta enquiry repeats', function () {
    enableLeadRoundRobin($this->pfl);
    $firstOwner = crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $secondOwner = crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $connection = metaConnection($this->pfl->id, $firstOwner->id);

    fakeMeta([
        'act_100/campaigns' => ['body' => ['data' => [
            ['id' => 'camp-repeat-rr', 'name' => 'PFL Repeat RR', 'effective_status' => 'ACTIVE'],
        ]]],
        'camp-repeat-rr/ads' => ['body' => ['data' => [[
            'id' => 'ad-repeat-rr',
            'name' => 'Repeat ad',
            'adset' => ['id' => 'set-repeat-rr', 'name' => 'PFL Facebook Leads'],
        ]]]],
        'ad-repeat-rr/leads' => ['body' => ['data' => [
            roundRobinGraphLead('lg-keep-owner', 'Asha Rao', 'asha.keep@example.com', '9000001111'),
            roundRobinGraphLead('lg-keep-owner-2', 'Asha Again', 'asha.keep@example.com', '9000001111'),
            roundRobinGraphLead('lg-next-new', 'New Person', 'new.keep@example.com', '9000002222'),
        ]]],
    ]);

    $counts = app(MetaLeadImporter::class)->sync($connection);

    $lead = Lead::withoutGlobalScopes()->where('external_id', 'lg-keep-owner')->first();

    expect($counts['leads_created'])->toBe(2)
        ->and($counts['repeats_attached'])->toBe(1)
        ->and($lead->owner_id)->toBe($firstOwner->id)
        ->and(Lead::withoutGlobalScopes()->where('external_id', 'lg-keep-owner-2')->exists())->toBeFalse()
        ->and(Lead::withoutGlobalScopes()->where('email', 'asha.keep@example.com')->count())->toBe(1)
        ->and(Lead::withoutGlobalScopes()->where('external_id', 'lg-next-new')->value('owner_id'))->toBe($secondOwner->id);
});

it('assigns new Meta leads to the default owner when round-robin is off', function () {
    $default = crmUser(Roles::SALES_MANAGER, $this->pfl->id);
    $execA = crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    crmUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $connection = metaConnection($this->pfl->id, $default->id);

    fakeMeta([
        'act_100/campaigns' => ['body' => ['data' => [
            ['id' => 'camp-manual', 'name' => 'PFL Manual', 'effective_status' => 'ACTIVE'],
        ]]],
        'camp-manual/ads' => ['body' => ['data' => [[
            'id' => 'ad-manual',
            'name' => 'Ad',
            'adset' => ['id' => 'set-manual', 'name' => 'PFL Facebook Leads'],
        ]]]],
        'ad-manual/leads' => ['body' => ['data' => [
            roundRobinGraphLead('lg-manual-1', 'One Manual', 'one.manual@example.com', '9845000101'),
            roundRobinGraphLead('lg-manual-2', 'Two Manual', 'two.manual@example.com', '9845000102'),
            roundRobinGraphLead('lg-manual-3', 'Three Manual', 'three.manual@example.com', '9845000103'),
        ]]],
    ]);

    app(MetaLeadImporter::class)->sync($connection);

    expect(Lead::withoutGlobalScopes()->where('external_id', 'lg-manual-1')->value('owner_id'))->toBe($default->id)
        ->and(Lead::withoutGlobalScopes()->where('external_id', 'lg-manual-2')->value('owner_id'))->toBe($default->id)
        ->and(Lead::withoutGlobalScopes()->where('external_id', 'lg-manual-3')->value('owner_id'))->toBe($default->id)
        ->and(Lead::withoutGlobalScopes()->where('owner_id', $execA->id)->exists())->toBeFalse();
});

it('does not rotate Pangea Meta leads when that unit has round-robin off', function () {
    $default = crmUser(Roles::SALES_MANAGER, $this->pangea->id);
    crmUser(Roles::SALES_EXECUTIVE, $this->pangea->id);
    crmUser(Roles::SALES_EXECUTIVE, $this->pangea->id);
    $connection = metaConnection($this->pangea->id, $default->id, [
        'page_id' => 'page-pangea',
        'ad_account_id' => 'act_200',
    ]);

    fakeMeta([
        'act_200/campaigns' => ['body' => ['data' => [
            ['id' => 'camp-pangea-off', 'name' => 'Pangea Off', 'effective_status' => 'ACTIVE'],
        ]]],
        'camp-pangea-off/ads' => ['body' => ['data' => [[
            'id' => 'ad-pangea-off',
            'name' => 'Ad',
            'adset' => ['id' => 'set-pangea-off', 'name' => 'Pangea Facebook Leads'],
        ]]]],
        'ad-pangea-off/leads' => ['body' => ['data' => [
            roundRobinGraphLead('lg-pangea-off-1', 'One Off', 'one.off@example.com', '9845000201'),
            roundRobinGraphLead('lg-pangea-off-2', 'Two Off', 'two.off@example.com', '9845000202'),
        ]]],
        'page-pangea' => ['body' => ['id' => 'page-pangea', 'name' => 'Pangea Page', 'access_token' => 'page-token-abc']],
    ]);

    app(MetaLeadImporter::class)->sync($connection);

    expect(Lead::withoutGlobalScopes()->where('external_id', 'lg-pangea-off-1')->value('owner_id'))->toBe($default->id)
        ->and(Lead::withoutGlobalScopes()->where('external_id', 'lg-pangea-off-2')->value('owner_id'))->toBe($default->id);
});

it('falls back to the Meta default owner when the unit has no Sales Executive', function () {
    $manager = crmUser(Roles::SALES_MANAGER, $this->pfl->id);
    $connection = metaConnection($this->pfl->id, $manager->id);

    fakeMeta([
        'act_100/campaigns' => ['body' => ['data' => [
            ['id' => 'camp-fallback', 'name' => 'PFL Fallback', 'effective_status' => 'ACTIVE'],
        ]]],
        'camp-fallback/ads' => ['body' => ['data' => [[
            'id' => 'ad-fallback',
            'name' => 'Ad',
            'adset' => ['id' => 'set-fallback', 'name' => 'PFL Facebook Leads'],
        ]]]],
        'ad-fallback/leads' => ['body' => ['data' => [
            roundRobinGraphLead('lg-fallback', 'Fallback Lead', 'fallback.rr@example.com', '9845000888'),
        ]]],
    ]);

    app(MetaLeadImporter::class)->sync($connection);

    expect(Lead::withoutGlobalScopes()->where('external_id', 'lg-fallback')->value('owner_id'))->toBe($manager->id);
});

function enableLeadRoundRobin(BusinessUnit $unit): void
{
    $unit->forceFill(['lead_round_robin_enabled' => true])->save();
}

function roundRobinGraphLead(string $id, string $name, string $email, string $phone): array
{
    return [
        'id' => $id,
        'adset_name' => 'PFL Facebook Leads',
        'field_data' => [
            ['name' => 'full_name', 'values' => [$name]],
            ['name' => 'email', 'values' => [$email]],
            ['name' => 'phone_number', 'values' => [$phone]],
        ],
    ];
}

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
