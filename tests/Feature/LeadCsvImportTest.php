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
        ->and($rohit->lead_source_id)->toBe(LeadSource::query()->where('slug', 'meta-ads')->value('id'))
        ->and($rohit->created_at->equalTo(Carbon::parse('2026-11-27T23:43:13+05:30')))->toBeTrue()
        ->and($rohit->description)->toContain('Are you the property owner or a broker/agent?: real_estate_agent')
        ->and($rohit->description)->toContain('Exact property location / market / sector: South Delhi')
        ->and($rohit->description)->toContain('Available floor and carpet area: 3500-4500 sq.ft.');

    $ankush = Lead::withoutGlobalScopes()->where('email', 'ankush@example.com')->first();
    expect($ankush->first_name)->toBe('ANKUSH')
        ->and($ankush->last_name)->toBe('KAPOOR')
        ->and($ankush->duplicate_of_id)->toBe($existing->id)
        ->and($ankush->external_platform)->toBe('facebook');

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

it('shows the import page to someone who can create leads', function () {
    $admin = csvUser(Roles::ADMIN, $this->pangea->id);

    Livewire::actingAs($admin)
        ->test(Import::class)
        ->assertOk()
        ->assertSee('Import leads');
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
