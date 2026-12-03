<?php

use App\Livewire\Properties\Form as PropertyForm;
use App\Livewire\Properties\Index as PropertyIndex;
use App\Livewire\Properties\Show as PropertyShow;
use App\Models\Agent;
use App\Models\BusinessUnit;
use App\Models\Document;
use App\Models\Property;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->pfl = BusinessUnit::query()->create(['name' => 'PFL', 'code' => 'PFL', 'is_active' => true]);
    $this->pangea = BusinessUnit::query()->create(['name' => 'Pangea', 'code' => 'PANGEA', 'is_active' => true]);
    Storage::fake('local');
});

it('saves a property with a picture and shows the latest discussion', function () {
    $admin = propertyUser(Roles::ADMIN, $this->pfl->id);
    $agent = propertyAgent($this->pfl->id, $admin->id, ['first_name' => 'Asha', 'last_name' => 'Partner']);

    Livewire::actingAs($admin)
        ->test(PropertyForm::class)
        ->set('property.agent_id', $agent->id)
        ->set('property.name', 'River Mall Shop')
        ->set('property.location', 'SG Highway')
        ->set('property.type', 'shop_showroom')
        ->set('property.floor', '1st')
        ->set('property.area_sqft', '1200')
        ->set('property.area_unit', 'sq_ft')
        ->set('property.rent_asking', '85000')
        ->set('property.security_deposit', '3')
        ->set('property.fitment_period', '2')
        ->set('property.parking_spaces', 'yes')
        ->set('property.capex', 'yes')
        ->set('property.capex_details', '15 lakh for interiors')
        ->set('property.property_stage', 'bare_shell')
        ->set('property.fire_exit', true)
        ->set('property.ownership_clear', true)
        ->set('pictures', [UploadedFile::fake()->createWithContent('lobby.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='))])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $this->actingAs($admin);
    $property = Property::query()->first();

    expect($property)->not->toBeNull()
        ->and($property->reference)->toStartWith('PR-PFL-')
        ->and($property->agent_id)->toBe($agent->id)
        ->and($property->fire_exit)->toBeTrue()
        ->and($property->type)->toBe('shop_showroom')
        ->and($property->security_deposit)->toBe('3')
        ->and($property->capex)->toBe('yes')
        ->and($property->capex_details)->toBe('15 lakh for interiors')
        ->and($property->documents)->toHaveCount(1)
        ->and($property->documents->first()->mime)->toStartWith('image/');

    Storage::disk('local')->assertExists($property->documents->first()->path);

    Livewire::actingAs($admin)
        ->test(PropertyShow::class, ['property' => $property])
        ->set('note', 'Owner will call Friday')
        ->call('addNote')
        ->assertSee('Owner will call Friday');

    Livewire::actingAs($admin)
        ->test(PropertyIndex::class)
        ->set('type', 'shop_showroom')
        ->assertSee('River Mall Shop')
        ->assertSee('Owner will call Friday');
});

it('hides a property from another business unit', function () {
    $pfl = propertyUser(Roles::SALES_MANAGER, $this->pfl->id);
    $pangea = propertyUser(Roles::SALES_MANAGER, $this->pangea->id);
    $agent = propertyAgent($this->pangea->id, $pangea->id);
    $property = Property::query()->create([
        'business_unit_id' => $this->pangea->id,
        'owner_id' => $pangea->id,
        'agent_id' => $agent->id,
        'name' => 'Hidden Shop',
        'location' => 'CG Road',
        'type' => 'commercial',
        'floor' => 'Ground',
        'area_sqft' => 500,
        'rent_asking' => 40000,
        'status' => 'available',
    ]);

    $this->actingAs($pfl)->get(route('properties.show', $property))->assertNotFound();
    $this->actingAs($pfl)->get(route('properties.index'))->assertDontSee('Hidden Shop');
    $this->actingAs($pangea)->get(route('properties.show', $property))->assertOk();
    expect(Document::query()->count())->toBe(0);
});

it('lets only a super admin delete a property from the list and the edit form', function () {
    $admin = propertyUser(Roles::ADMIN, $this->pfl->id);
    $super = propertyUser(Roles::SUPER_ADMIN);
    $agent = propertyAgent($this->pfl->id, $admin->id);
    $listed = Property::query()->create([
        'business_unit_id' => $this->pfl->id,
        'owner_id' => $admin->id,
        'agent_id' => $agent->id,
        'name' => 'Listed Shop',
        'location' => 'CG Road',
        'type' => 'shop_showroom',
        'floor' => 'Ground',
        'area_sqft' => 500,
        'rent_asking' => 40000,
        'status' => 'available',
    ]);
    $edited = Property::query()->create([
        'business_unit_id' => $this->pfl->id,
        'owner_id' => $admin->id,
        'agent_id' => $agent->id,
        'name' => 'Edited Shop',
        'location' => 'SG Highway',
        'type' => 'office_space',
        'floor' => '1st',
        'area_sqft' => 800,
        'rent_asking' => 60000,
        'status' => 'available',
    ]);

    Livewire::actingAs($admin)->test(PropertyIndex::class)->assertDontSee('>Delete<', false)->call('deleteEntry', $listed->id)->assertForbidden();
    Livewire::actingAs($super)->test(PropertyIndex::class)->assertSee('Delete')->call('deleteEntry', $listed->id);
    Livewire::actingAs($admin)->test(PropertyForm::class, ['record' => $edited])->call('deleteEntry')->assertForbidden();
    Livewire::actingAs($super)->test(PropertyForm::class, ['record' => $edited])->assertSee('Delete')->call('deleteEntry')->assertRedirect(route('properties.index'));

    expect(Property::query()->whereKey($listed->id)->exists())->toBeFalse()
        ->and(Property::query()->whereKey($edited->id)->exists())->toBeFalse();
});

function propertyUser(string $role, ?int $unitId = null): User
{
    $user = User::factory()->create([
        'business_unit_id' => $unitId,
        'is_active' => true,
    ]);
    $user->assignRole($role);

    return $user;
}

function propertyAgent(int $unitId, int $ownerId, array $extra = []): Agent
{
    return Agent::query()->create(array_merge([
        'business_unit_id' => $unitId,
        'owner_id' => $ownerId,
        'first_name' => 'Asha',
        'last_name' => 'Partner',
        'phone' => '9876543210',
        'state' => 'Gujarat',
        'city' => 'Ahmedabad',
        'country' => 'India',
    ], $extra));
}
