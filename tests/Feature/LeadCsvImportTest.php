<?php

use App\Livewire\Leads\Import;
use App\Models\BusinessUnit;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\LeadStage;
use App\Models\User;
use App\Services\LeadCsvImporter;
use App\Support\Roles;
use Carbon\Carbon;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->seed(CatalogSeeder::class);
    $this->pangea = BusinessUnit::query()->create(['name' => 'Pangea', 'code' => 'PANGEA', 'is_active' => true]);
});

it('imports a meta csv, flags a duplicate, and updates the same meta id', function () {
    $admin = csvUser(Roles::ADMIN, $this->pangea->id);
    $existing = Lead::query()->create([
        'business_unit_id' => $this->pangea->id,
        'owner_id' => $admin->id,
        'first_name' => 'Existing',
        'last_name' => 'Lead',
        'email' => 'existing@example.com',
        'mobile' => '919911780481',
        'lead_stage_id' => LeadStage::query()->where('slug', 'new')->value('id'),
        'priority' => 'medium',
    ]);

    $result = app(LeadCsvImporter::class)->import($admin, csvFile(<<<'CSV'
id	created_time	campaign_name	platform	are_you_the_property_owner_or_a_broker/agent?	exact_property_location_/_market_/_sector?	available_floor_&_carpet_area?	email	full_name	phone_number
l:111	2026-11-27T23:43:13+05:30	south ex location campaign	ig	real_estate_agent	South Delhi	"3500-4500 sq.ft."	rohit@example.com	Rohit	p:+919900000001
l:222	2026-11-27T23:36:31+05:30	south ex location campaign	fb	real_estate_agent	Gurugram	2500	ankush@example.com	ANKUSH KAPOOR	p:+919911780481
l:333	not-a-date	south ex location campaign	ig	real_estate_agent	Delhi	1000	skip@example.com	Skip Me	p:+919900000099
l:444	2026-11-27T21:00:00+05:30	south ex location campaign	ig	real_estate_agent	Delhi	1000			No Contact
CSV
    ), $this->pangea->id, $admin->id);

    expect($result['created'])->toBe(2)
        ->and($result['updated'])->toBe(0)
        ->and($result['duplicates'])->toBe(1)
        ->and($result['skipped'])->toHaveCount(2);

    $rohit = Lead::withoutGlobalScopes()->where('email', 'rohit@example.com')->first();
    expect($rohit)->not->toBeNull()
        ->and($rohit->first_name)->toBe('Rohit')
        ->and($rohit->last_name)->toBeNull()
        ->and($rohit->mobile)->toBe('919900000001')
        ->and($rohit->campaign_name)->toBe('south ex location campaign')
        ->and($rohit->lead_campaign)->toBe('south ex location campaign')
        ->and($rohit->external_platform)->toBe('instagram')
        ->and($rohit->external_id)->toBe('111')
        ->and($rohit->lead_source_id)->toBe(LeadSource::query()->where('slug', 'ig')->value('id'))
        ->and($rohit->created_at->equalTo(Carbon::parse('2026-11-27T23:43:13+05:30')))->toBeTrue()
        ->and($rohit->description)->toContain('Are you the property owner or a broker/agent?: real_estate_agent')
        ->and($rohit->description)->toContain('Exact property location / market / sector: South Delhi')
        ->and($rohit->description)->toContain('Available floor and carpet area: 3500-4500 sq.ft.');

    $ankush = Lead::withoutGlobalScopes()->where('email', 'ankush@example.com')->first();
    expect($ankush->first_name)->toBe('ANKUSH')
        ->and($ankush->last_name)->toBe('KAPOOR')
        ->and($ankush->duplicate_of_id)->toBe($existing->id)
        ->and($ankush->external_platform)->toBe('facebook')
        ->and($ankush->lead_source_id)->toBe(LeadSource::query()->where('slug', 'fb')->value('id'));

    $again = app(LeadCsvImporter::class)->import($admin, csvFile(<<<'CSV'
id	created_time	campaign_name	platform	email	full_name	phone_number
l:111	2026-11-27T23:43:13+05:30	updated campaign	ig	rohit@example.com	Rohit Shah	p:+919900000001
CSV
    ), $this->pangea->id, $admin->id);

    expect($again['updated'])->toBe(1)
        ->and(Lead::withoutGlobalScopes()->where('external_id', '111')->count())->toBe(1)
        ->and($rohit->refresh()->campaign_name)->toBe('updated campaign')
        ->and($rohit->last_name)->toBe('Shah');
});

it('downloads a sample csv with the salespangea columns', function () {
    $admin = csvUser(Roles::ADMIN, $this->pangea->id);

    $response = $this->actingAs($admin)->get(route('leads.import.sample'));

    $response->assertOk()
        ->assertHeader('content-disposition', 'attachment; filename="lead-import-sample.csv"');
    expect($response->getContent())->toContain('name,campaign_name,email,mobile,created_date,source,city,description')
        ->and($response->getContent())->not->toContain('business_unit')
        ->and($response->getContent())->toContain('Website')
        ->and($response->getContent())->toContain('Referral')
        ->and($response->getContent())->toContain('Cold Call')
        ->and($response->getContent())->toContain('Walk-in')
        ->and($response->getContent())->toContain('Event')
        ->and($response->getContent())->not->toContain('Meta Ads')
        ->and($response->getContent())->toContain('FB')
        ->and($response->getContent())->toContain('IG')
        ->and($response->getContent())->toContain('Google Ads')
        ->and($response->getContent())->toContain('Other');

    $this->actingAs(csvUser(Roles::MANAGEMENT))->get(route('leads.import.sample'))->assertForbidden();
});

it('imports the sample csv columns including source, city, and description into the form unit', function () {
    $admin = csvUser(Roles::ADMIN, $this->pangea->id);

    $result = app(LeadCsvImporter::class)->import($admin, csvFile(<<<'CSV'
name,campaign_name,email,mobile,created_date,source,city,description
Rohit Sharma,South Ex location,rohit-sample@example.com,9876543210,2026-11-27,Website,Ahmedabad,Interested in ground floor shop
CSV
    ), $this->pangea->id, $admin->id);

    expect($result['created'])->toBe(1)
        ->and($result['skipped'])->toBe([]);

    $lead = Lead::withoutGlobalScopes()->where('email', 'rohit-sample@example.com')->first();
    expect($lead)->not->toBeNull()
        ->and($lead->first_name)->toBe('Rohit')
        ->and($lead->last_name)->toBe('Sharma')
        ->and($lead->mobile)->toBe('9876543210')
        ->and($lead->campaign_name)->toBe('South Ex location')
        ->and($lead->city)->toBe('Ahmedabad')
        ->and($lead->description)->toBe('Interested in ground floor shop')
        ->and($lead->business_unit_id)->toBe($this->pangea->id)
        ->and($lead->lead_source_id)->toBe(LeadSource::query()->where('slug', 'website')->value('id'))
        ->and($lead->created_at->toDateString())->toBe('2026-11-27')
        ->and($lead->external_platform)->toBeNull();
});

it('shows the import page to someone who can create leads', function () {
    $admin = csvUser(Roles::ADMIN, $this->pangea->id);

    Livewire::actingAs($admin)
        ->test(Import::class)
        ->assertOk()
        ->assertSee('Import leads')
        ->assertSee('Download sample CSV');
});

it('rotates csv creates among Sales Executives in the row unit', function () {
    enableCsvLeadRoundRobin($this->pangea);
    $admin = csvUser(Roles::ADMIN, $this->pangea->id);
    $execA = csvUser(Roles::SALES_EXECUTIVE, $this->pangea->id);
    $execB = csvUser(Roles::SALES_EXECUTIVE, $this->pangea->id);

    $result = app(LeadCsvImporter::class)->import($admin, csvFile(<<<'CSV'
name,campaign_name,email,mobile,created_date,source,city,description
Csv One,Campaign,csv-one@example.com,9000000001,2026-11-27,Website,Ahmedabad,First
Csv Two,Campaign,csv-two@example.com,9000000002,2026-11-27,Website,Ahmedabad,Second
CSV
    ), $this->pangea->id, $admin->id);

    expect($result['created'])->toBe(2);

    $one = Lead::withoutGlobalScopes()->where('email', 'csv-one@example.com')->first();
    $two = Lead::withoutGlobalScopes()->where('email', 'csv-two@example.com')->first();

    expect($one->owner_id)->toBe($execA->id)
        ->and($two->owner_id)->toBe($execB->id)
        ->and($one->owner_id)->not->toBe($admin->id);
});

it('keeps the existing owner when a csv row updates a lead', function () {
    enableCsvLeadRoundRobin($this->pangea);
    $admin = csvUser(Roles::ADMIN, $this->pangea->id);
    $execA = csvUser(Roles::SALES_EXECUTIVE, $this->pangea->id);
    csvUser(Roles::SALES_EXECUTIVE, $this->pangea->id);

    app(LeadCsvImporter::class)->import($admin, csvFile(<<<'CSV'
id	created_time	campaign_name	platform	email	full_name	phone_number
l:keep	2026-11-27T23:43:13+05:30	south ex location campaign	ig	keep-owner@example.com	Keep Owner	p:+919900000010
CSV
    ), $this->pangea->id);

    $lead = Lead::withoutGlobalScopes()->where('external_id', 'keep')->first();
    expect($lead->owner_id)->toBe($execA->id);

    app(LeadCsvImporter::class)->import($admin, csvFile(<<<'CSV'
id	created_time	campaign_name	platform	email	full_name	phone_number
l:keep	2026-11-27T23:43:13+05:30	updated campaign	ig	keep-owner@example.com	Keep Owner	p:+919900000010
CSV
    ), $this->pangea->id, $admin->id);

    expect($lead->refresh()->owner_id)->toBe($execA->id)
        ->and($lead->campaign_name)->toBe('updated campaign');
});

it('falls back to the csv owner when the unit has no Sales Executive', function () {
    $admin = csvUser(Roles::ADMIN, $this->pangea->id);

    $result = app(LeadCsvImporter::class)->import($admin, csvFile(<<<'CSV'
name,campaign_name,email,mobile,created_date,source,city,description
Fallback Lead,Campaign,csv-fallback@example.com,9000000099,2026-11-27,Website,Ahmedabad,Fallback
CSV
    ), $this->pangea->id, $admin->id);

    expect($result['created'])->toBe(1)
        ->and(Lead::withoutGlobalScopes()->where('email', 'csv-fallback@example.com')->value('owner_id'))->toBe($admin->id);
});

it('assigns csv imports to the Sales Executive who is importing', function () {
    $exec = csvUser(Roles::SALES_EXECUTIVE, $this->pangea->id);
    csvUser(Roles::SALES_EXECUTIVE, $this->pangea->id);

    $result = app(LeadCsvImporter::class)->import($exec, csvFile(<<<'CSV'
name,campaign_name,email,mobile,created_date,source,city,description
Self Lead,Campaign,csv-self@example.com,9000000077,2026-11-27,Website,Ahmedabad,Self
CSV
    ), $this->pangea->id);

    expect($result['created'])->toBe(1)
        ->and(Lead::withoutGlobalScopes()->where('email', 'csv-self@example.com')->value('owner_id'))->toBe($exec->id);
});

it('accepts the csv upload from the import form without a fallback owner', function () {
    enableCsvLeadRoundRobin($this->pangea);
    $admin = csvUser(Roles::ADMIN, $this->pangea->id);
    $exec = csvUser(Roles::SALES_EXECUTIVE, $this->pangea->id);
    $file = UploadedFile::fake()->createWithContent('leads.csv', <<<'CSV'
name,campaign_name,email,mobile,created_date,source,city,description
Form Rr,Campaign,form-rr@example.com,9000000066,2026-11-27,Website,Ahmedabad,Round robin
CSV
    );

    Livewire::actingAs($admin)
        ->test(Import::class)
        ->set('file', $file)
        ->set('ownerId', '')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('result.created', 1);

    expect(Lead::query()->where('email', 'form-rr@example.com')->value('owner_id'))->toBe($exec->id);
});

it('assigns csv creates to the chosen owner when round-robin is off', function () {
    $admin = csvUser(Roles::ADMIN, $this->pangea->id);
    csvUser(Roles::SALES_EXECUTIVE, $this->pangea->id);
    csvUser(Roles::SALES_EXECUTIVE, $this->pangea->id);

    $result = app(LeadCsvImporter::class)->import($admin, csvFile(<<<'CSV'
name,campaign_name,email,mobile,created_date,source,city,description
Manual One,Campaign,csv-manual-one@example.com,9000000301,2026-11-27,Website,Ahmedabad,First
Manual Two,Campaign,csv-manual-two@example.com,9000000302,2026-11-27,Website,Ahmedabad,Second
CSV
    ), $this->pangea->id, $admin->id);

    expect($result['created'])->toBe(2)
        ->and(Lead::withoutGlobalScopes()->where('email', 'csv-manual-one@example.com')->value('owner_id'))->toBe($admin->id)
        ->and(Lead::withoutGlobalScopes()->where('email', 'csv-manual-two@example.com')->value('owner_id'))->toBe($admin->id);
});

it('requires an owner on the import form when round-robin is off', function () {
    $admin = csvUser(Roles::ADMIN, $this->pangea->id);
    $file = UploadedFile::fake()->createWithContent('leads.csv', <<<'CSV'
name,campaign_name,email,mobile,created_date,source,city,description
Need Owner,Campaign,need-owner@example.com,9000000401,2026-11-27,Website,Ahmedabad,Owner required
CSV
    );

    Livewire::actingAs($admin)
        ->test(Import::class)
        ->set('file', $file)
        ->set('ownerId', '')
        ->call('save')
        ->assertHasErrors(['ownerId']);
});

it('accepts the csv upload from the import form', function () {
    $admin = csvUser(Roles::ADMIN, $this->pangea->id);
    $file = UploadedFile::fake()->createWithContent('leads.csv', <<<'CSV'
id	created_time	campaign_name	platform	email	full_name	phone_number
l:555	2026-11-27T23:43:13+05:30	south ex location campaign	ig	form@example.com	Form Lead	p:+919900000777
CSV
    );

    Livewire::actingAs($admin)
        ->test(Import::class)
        ->set('file', $file)
        ->set('ownerId', $admin->id)
        ->call('save')
        ->assertSet('result.created', 1);

    expect(Lead::query()->where('email', 'form@example.com')->exists())->toBeTrue();
});

function enableCsvLeadRoundRobin(BusinessUnit $unit): void
{
    $unit->forceFill(['lead_round_robin_enabled' => true])->save();
}

function csvUser(string $role, ?int $unitId = null): User
{
    $user = User::factory()->create([
        'business_unit_id' => $unitId,
        'is_active' => true,
    ]);
    $user->assignRole($role);

    return $user;
}

function csvFile(string $contents): string
{
    $path = tempnam(sys_get_temp_dir(), 'leads');
    file_put_contents($path, $contents);

    return $path;
}
