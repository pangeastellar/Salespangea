<?php

use App\Livewire\Properties\Form as PropertyForm;
use App\Livewire\Properties\Index as PropertyIndex;
use App\Models\Agent;
use App\Models\BusinessUnit;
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
        ->test(PropertyForm::class, ['record' => $property->id])
        ->set('note', 'Owner will call Friday')
        ->call('addNote')
        ->assertSee('Owner will call Friday');

    Livewire::actingAs($admin)
        ->test(PropertyIndex::class)
        ->set('type', 'shop_showroom')
        ->assertSee('River Mall Shop')
        ->assertSee('Owner will call Friday');
});

it('blocks pfl executives and sales managers from property lists', function () {
    $pflExec = propertyUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $manager = propertyUser(Roles::SALES_MANAGER, $this->pangea->id);
    $agent = propertyAgent($this->pangea->id, $manager->id);
    $property = Property::query()->create([
        'business_unit_id' => $this->pangea->id,
        'owner_id' => $manager->id,
        'agent_id' => $agent->id,
        'name' => 'Hidden Shop',
        'location' => 'CG Road',
        'type' => 'commercial',
        'floor' => 'Ground',
        'area_sqft' => 500,
        'rent_asking' => 40000,
        'status' => 'available',
    ]);

    $this->actingAs($pflExec)->get(route('properties.index'))->assertForbidden();
    $this->actingAs($pflExec)->get(route('properties.create'))->assertForbidden();
    $this->actingAs($manager)->get(route('properties.index'))->assertForbidden();
    $this->actingAs($manager)->get(route('properties.show', $property))->assertForbidden();
});

it('lets pangea executives see all pangea properties but not pfl properties', function () {
    $owner = propertyUser(Roles::ADMIN, $this->pangea->id);
    $exec = propertyUser(Roles::SALES_EXECUTIVE, $this->pangea->id);
    $pflAdmin = propertyUser(Roles::ADMIN, $this->pfl->id);
    $pangeaAgent = propertyAgent($this->pangea->id, $owner->id);
    $pflAgent = propertyAgent($this->pfl->id, $pflAdmin->id);
    Property::query()->create([
        'business_unit_id' => $this->pangea->id,
        'owner_id' => $owner->id,
        'agent_id' => $pangeaAgent->id,
        'name' => 'Pangea Shop',
        'location' => 'CG Road',
        'type' => 'commercial',
        'floor' => 'Ground',
        'area_sqft' => 500,
        'rent_asking' => 40000,
        'status' => 'available',
    ]);
    $pflProperty = Property::query()->create([
        'business_unit_id' => $this->pfl->id,
        'owner_id' => $pflAdmin->id,
        'agent_id' => $pflAgent->id,
        'name' => 'Pfl Shop',
        'location' => 'SG Highway',
        'type' => 'commercial',
        'floor' => 'Ground',
        'area_sqft' => 600,
        'rent_asking' => 50000,
        'status' => 'available',
    ]);

    $this->actingAs($exec)->get(route('properties.index'))
        ->assertOk()
        ->assertSee('Pangea Shop')
        ->assertDontSee('Pfl Shop');
    $this->actingAs($exec)->get(route('properties.show', $pflProperty))->assertNotFound();
});

it('lets pfl admins and super admins see properties from both units', function () {
    $pflAdmin = propertyUser(Roles::ADMIN, $this->pfl->id);
    $pangeaAdmin = propertyUser(Roles::ADMIN, $this->pangea->id);
    $super = propertyUser(Roles::SUPER_ADMIN);
    $pflAgent = propertyAgent($this->pfl->id, $pflAdmin->id);
    $pangeaAgent = propertyAgent($this->pangea->id, $pangeaAdmin->id);
    Property::query()->create([
        'business_unit_id' => $this->pfl->id,
        'owner_id' => $pflAdmin->id,
        'agent_id' => $pflAgent->id,
        'name' => 'Pfl Shop',
        'location' => 'CG Road',
        'type' => 'commercial',
        'floor' => 'Ground',
        'area_sqft' => 500,
        'rent_asking' => 40000,
        'status' => 'available',
    ]);
    Property::query()->create([
        'business_unit_id' => $this->pangea->id,
        'owner_id' => $pangeaAdmin->id,
        'agent_id' => $pangeaAgent->id,
        'name' => 'Pangea Shop',
        'location' => 'SG Highway',
        'type' => 'commercial',
        'floor' => 'Ground',
        'area_sqft' => 600,
        'rent_asking' => 50000,
        'status' => 'available',
    ]);

    $this->actingAs($pflAdmin)->get(route('properties.index'))
        ->assertOk()
        ->assertSee('Pfl Shop')
        ->assertSee('Pangea Shop');
    $this->actingAs($super)->get(route('properties.index'))
        ->assertOk()
        ->assertSee('Pfl Shop')
        ->assertSee('Pangea Shop');
    $this->actingAs($pangeaAdmin)->get(route('properties.index'))
        ->assertOk()
        ->assertSee('Pangea Shop')
        ->assertDontSee('Pfl Shop');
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

it('lets a pangea executive create a property with agents loaded in the dropdown', function () {
    $owner = propertyUser(Roles::ADMIN, $this->pangea->id);
    $exec = propertyUser(Roles::SALES_EXECUTIVE, $this->pangea->id);
    $agent = propertyAgent($this->pangea->id, $owner->id, [
        'first_name' => 'Fetched',
        'last_name' => 'Partner',
        'phone' => '9000011111',
    ]);

    Livewire::actingAs($exec)
        ->test(PropertyForm::class)
        ->assertSee('Fetched Partner : Agent : 9000011111')
        ->assertSee('Search name, type, or mobile')
        ->assertSet('property.agent_id', $agent->id)
        ->set('property.name', 'Exec Shop')
        ->set('property.location', 'SG Highway')
        ->set('property.type', 'shop_showroom')
        ->set('property.floor', 'Ground')
        ->set('property.area_sqft', '500')
        ->set('property.rent_asking', '40000')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $this->actingAs($exec);
    expect(Property::query()->where('name', 'Exec Shop')->value('agent_id'))->toBe($agent->id);
});

it('lets the owner preview an uploaded property video', function () {
    $admin = propertyUser(Roles::ADMIN, $this->pfl->id);
    $agent = propertyAgent($this->pfl->id, $admin->id);

    Livewire::actingAs($admin)
        ->test(PropertyForm::class)
        ->set('property.agent_id', $agent->id)
        ->set('property.name', 'Video Shop')
        ->set('property.location', 'SG Highway')
        ->set('property.type', 'shop_showroom')
        ->set('property.floor', 'Ground')
        ->set('property.area_sqft', '500')
        ->set('property.rent_asking', '40000')
        ->set('video', UploadedFile::fake()->create('site.mp4', 200, 'video/mp4'))
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $this->actingAs($admin);
    $document = Property::query()->where('name', 'Video Shop')->first()->documents->first();

    $this->get(route('documents.preview', $document))
        ->assertOk()
        ->assertHeader('content-disposition');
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
