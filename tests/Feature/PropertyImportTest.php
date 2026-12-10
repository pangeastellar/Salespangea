<?php

use App\Livewire\Properties\Import;
use App\Models\Agent;
use App\Models\BusinessUnit;
use App\Models\Property;
use App\Models\User;
use App\Services\PropertyImporter;
use App\Support\Roles;
use App\Support\SimpleSpreadsheet;
use Carbon\Carbon;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->pfl = BusinessUnit::query()->create(['name' => 'PFL', 'code' => 'PFL', 'is_active' => true]);
    $this->pangea = BusinessUnit::query()->create(['name' => 'Pangea', 'code' => 'PANGEA', 'is_active' => true]);
});

it('imports a csv and an excel file and skips an invalid row', function () {
    $admin = propertyImportUser(Roles::ADMIN, $this->pfl->id);
    $agent = propertyImportAgent($this->pfl->id, $admin->id);
    $other = propertyImportAgent($this->pangea->id, propertyImportUser(Roles::ADMIN, $this->pangea->id)->id);
    $serial = 46000;

    $this->actingAs($admin);
    $csv = app(PropertyImporter::class)->import($admin, propertyImportFile(<<<CSV
agent_id,name,location,type,floor,area_sqft,rent_asking,status,available_from,capex,capex_details,negotiable
{$agent->id},Imported Shop,"CG Road, Ahmedabad",shop_showroom,ground,"1,200",85000,available,{$serial},yes,New lighting,yes
{$agent->id},Broken Shop,CG Road,mall,Ground,100,1000,available,,,,
{$other->id},Hidden Import,CG Road,shop_showroom,Ground,100,1000,available,,,,
CSV
    ), 'csv');

    expect($csv['created'])->toBe(1)
        ->and($csv['skipped'])->toHaveCount(2);

    $property = Property::query()->where('name', 'Imported Shop')->first();
    expect($property)->not->toBeNull()
        ->and($property->reference)->toStartWith('PR-PFL-')
        ->and($property->business_unit_id)->toBe($this->pfl->id)
        ->and($property->owner_id)->toBe($admin->id)
        ->and($property->agent_id)->toBe($agent->id)
        ->and($property->created_by)->toBe($admin->id)
        ->and($property->location)->toBe('CG Road, Ahmedabad')
        ->and((float) $property->area_sqft)->toBe(1200.0)
        ->and($property->negotiable)->toBeTrue()
        ->and($property->capex)->toBe('yes')
        ->and($property->capex_details)->toBe('New lighting')
        ->and($property->available_from->toDateString())->toBe(Carbon::create(1899, 12, 30, 0, 0, 0, 'UTC')->addDays($serial)->toDateString());

    $rows = [
        array_keys(PropertyImporter::fields()),
        [
            (string) $agent->id, 'Excel Shop', 'SG Highway', '', 'Shop / Showroom', '', '1st', '800', 'Sq FT', '60000',
            '3 Months', '', 'no', 'no', 'no', 'Lease', '2026-12-01', 'Yes', '', '', '', '', '1-3 years', 'no', '', 'Semi Furnished', '',
        ],
    ];
    $xlsx = tempnam(sys_get_temp_dir(), 'property');
    file_put_contents($xlsx, SimpleSpreadsheet::xlsx($rows, true));

    $excel = app(PropertyImporter::class)->import($admin, $xlsx, 'xlsx');
    $saved = Property::query()->where('name', 'Excel Shop')->first();

    expect($excel['created'])->toBe(1)
        ->and($excel['skipped'])->toBe([])
        ->and($saved->type)->toBe('shop_showroom')
        ->and($saved->floor)->toBe('1st')
        ->and($saved->area_unit)->toBe('sq_ft')
        ->and($saved->security_deposit)->toBe('3')
        ->and($saved->status)->toBe('lease')
        ->and($saved->parking_spaces)->toBe('yes')
        ->and($saved->property_age)->toBe('1_3')
        ->and($saved->property_stage)->toBe('semi_furnished')
        ->and($saved->available_from->toDateString())->toBe('2026-12-01');
});

it('downloads a sample whose first row is the database field names', function () {
    $admin = propertyImportUser(Roles::ADMIN, $this->pfl->id);
    $fields = array_keys(PropertyImporter::fields());

    $csv = $this->actingAs($admin)->get(route('properties.import.sample', 'csv'));
    $csv->assertOk();
    $csv->assertHeader('content-disposition', 'attachment; filename="property-import-sample.csv"');
    expect($csv->getContent())->toContain(implode(',', $fields));

    $xlsx = $this->actingAs($admin)->get(route('properties.import.sample', 'xlsx'));
    $xlsx->assertOk();
    $path = tempnam(sys_get_temp_dir(), 'sample');
    file_put_contents($path, $xlsx->getContent());
    $rows = SimpleSpreadsheet::read($path, 'xlsx');

    expect($rows[0])->toBe($fields)
        ->and($rows[1][1])->toBe('Sample Shop');

    $this->actingAs(propertyImportUser(Roles::MANAGEMENT))->get(route('properties.import.sample', 'csv'))->assertForbidden();
});

it('imports from the upload form and rejects a file without the required columns', function () {
    $admin = propertyImportUser(Roles::ADMIN, $this->pfl->id);
    $agent = propertyImportAgent($this->pfl->id, $admin->id);
    $file = UploadedFile::fake()->createWithContent('properties.csv', "agent_id,name,location,type,floor,area_sqft,rent_asking,status\n{$agent->id},Form Shop,CG Road,office_space,Ground,500,40000,available\n");

    Livewire::actingAs($admin)
        ->test(Import::class)
        ->assertSee('Download sample CSV')
        ->set('file', $file)
        ->call('save')
        ->assertSet('result.created', 1);

    expect(Property::query()->where('name', 'Form Shop')->exists())->toBeTrue();

    Livewire::actingAs($admin)
        ->test(Import::class)
        ->set('file', UploadedFile::fake()->createWithContent('properties.csv', "name\nOnly a name\n"))
        ->call('save')
        ->assertHasErrors('file');

    Livewire::actingAs(propertyImportUser(Roles::MANAGEMENT))
        ->test(Import::class)
        ->assertForbidden();
});

function propertyImportUser(string $role, ?int $unitId = null): User
{
    $user = User::factory()->create([
        'business_unit_id' => $unitId,
        'is_active' => true,
    ]);
    $user->assignRole($role);

    return $user;
}

function propertyImportAgent(int $unitId, int $ownerId): Agent
{
    return Agent::query()->create([
        'business_unit_id' => $unitId,
        'owner_id' => $ownerId,
        'first_name' => 'Asha',
        'last_name' => 'Partner',
        'phone' => '9876543210',
        'state' => 'Gujarat',
        'city' => 'Ahmedabad',
        'country' => 'India',
    ]);
}

function propertyImportFile(string $contents): string
{
    $path = tempnam(sys_get_temp_dir(), 'properties');
    file_put_contents($path, $contents);

    return $path;
}
