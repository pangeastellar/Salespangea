<?php

use App\Livewire\Agents\Form as AgentForm;
use App\Livewire\Agents\Index as AgentIndex;
use App\Models\Agent;
use App\Models\BusinessUnit;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->pfl = BusinessUnit::query()->create(['name' => 'PFL', 'code' => 'PFL', 'is_active' => true]);
    $this->pangea = BusinessUnit::query()->create(['name' => 'Pangea', 'code' => 'PANGEA', 'is_active' => true]);

    Http::fake([
        'https://countriesnow.space/api/v0.1/countries/states/q*' => Http::response([
            'error' => false,
            'data' => ['states' => [['name' => 'Gujarat'], ['name' => 'Maharashtra']]],
        ]),
        'https://countriesnow.space/api/v0.1/countries/state/cities' => Http::response([
            'error' => false,
            'data' => ['Ahmedabad', 'Surat'],
        ]),
    ]);
});

function agentUser(string $role, ?int $unitId = null): User
{
    $user = User::factory()->create([
        'business_unit_id' => $unitId,
        'is_active' => true,
    ]);
    $user->assignRole($role);

    return $user;
}

function makeAgent(int $unitId, int $ownerId, array $extra = []): Agent
{
    return Agent::query()->create(array_merge([
        'business_unit_id' => $unitId,
        'owner_id' => $ownerId,
        'first_name' => 'Asha',
        'last_name' => 'Partner',
        'phone' => '9876543210',
        'state' => 'Gujarat',
        'city' => 'Ahmedabad',
        'city_is_other' => false,
        'country' => 'India',
        'work_location' => 'West Ahmedabad',
    ], $extra));
}

it('saves a custom city when Other is chosen', function () {
    $admin = agentUser(Roles::ADMIN, $this->pfl->id);

    Livewire::actingAs($admin)
        ->test(AgentForm::class)
        ->set('agent.state', 'Gujarat')
        ->assertSet('agent.city', '')
        ->set('agent.city', 'Other')
        ->assertSee('City name')
        ->set('agent.type', 'agent')
        ->set('agent.first_name', 'Asha')
        ->set('agent.last_name', 'Patel')
        ->set('agent.phone', '9876543210')
        ->set('agent.city_other', 'GIFT City')
        ->set('agent.work_location', 'GIFT City')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $this->actingAs($admin);
    $agent = Agent::query()->first();

    expect($agent)->not->toBeNull()
        ->and($agent->type)->toBe('agent')
        ->and($agent->city)->toBe('GIFT City')
        ->and($agent->city_is_other)->toBeTrue()
        ->and($agent->reference)->toStartWith('AG-PFL-');
});

it('requires a type and can save an owner', function () {
    $admin = agentUser(Roles::ADMIN, $this->pfl->id);

    Livewire::actingAs($admin)
        ->test(AgentForm::class)
        ->assertSee('Type')
        ->set('agent.first_name', 'Asha')
        ->set('agent.last_name', 'Patel')
        ->set('agent.phone', '9876543210')
        ->set('agent.state', 'Gujarat')
        ->set('agent.city', 'Ahmedabad')
        ->call('save')
        ->assertHasErrors(['agent.type']);

    Livewire::actingAs($admin)
        ->test(AgentForm::class)
        ->set('agent.type', 'owner')
        ->set('agent.first_name', 'Ravi')
        ->set('agent.last_name', 'Shah')
        ->set('agent.phone', '9876543211')
        ->set('agent.state', 'Gujarat')
        ->set('agent.city', 'Ahmedabad')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    expect(Agent::query()->where('first_name', 'Ravi')->value('type'))->toBe('owner');
});

it('blocks pfl executives and sales managers from agent lists', function () {
    $pflExec = agentUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $manager = agentUser(Roles::SALES_MANAGER, $this->pangea->id);
    $partner = makeAgent($this->pangea->id, $manager->id, ['first_name' => 'Hidden', 'last_name' => 'Partner']);

    $this->actingAs($pflExec)->get(route('agents.index'))->assertForbidden();
    $this->actingAs($pflExec)->get(route('agents.create'))->assertForbidden();
    $this->actingAs($manager)->get(route('agents.index'))->assertForbidden();
    $this->actingAs($manager)->get(route('agents.show', $partner))->assertForbidden();
});

it('lets pangea executives see all pangea agents but not pfl agents', function () {
    $owner = agentUser(Roles::ADMIN, $this->pangea->id);
    $exec = agentUser(Roles::SALES_EXECUTIVE, $this->pangea->id);
    $pflAdmin = agentUser(Roles::ADMIN, $this->pfl->id);
    makeAgent($this->pangea->id, $owner->id, ['first_name' => 'Teammate', 'last_name' => 'Partner']);
    $pflAgent = makeAgent($this->pfl->id, $pflAdmin->id, ['first_name' => 'Pfl', 'last_name' => 'Only']);

    $this->actingAs($exec)->get(route('agents.index'))
        ->assertOk()
        ->assertSee('Teammate Partner')
        ->assertDontSee('Pfl Only');
    $this->actingAs($exec)->get(route('agents.show', $pflAgent))->assertNotFound();
});

it('lets pfl admins and super admins see agents from both units', function () {
    $pflAdmin = agentUser(Roles::ADMIN, $this->pfl->id);
    $pangeaAdmin = agentUser(Roles::ADMIN, $this->pangea->id);
    $super = agentUser(Roles::SUPER_ADMIN);
    makeAgent($this->pfl->id, $pflAdmin->id, ['first_name' => 'Pfl', 'last_name' => 'Agent']);
    makeAgent($this->pangea->id, $pangeaAdmin->id, ['first_name' => 'Pangea', 'last_name' => 'Agent']);

    $this->actingAs($pflAdmin)->get(route('agents.index'))
        ->assertOk()
        ->assertSee('Pfl Agent')
        ->assertSee('Pangea Agent');
    $this->actingAs($super)->get(route('agents.index'))
        ->assertOk()
        ->assertSee('Pfl Agent')
        ->assertSee('Pangea Agent');
    $this->actingAs($pangeaAdmin)->get(route('agents.index'))
        ->assertOk()
        ->assertSee('Pangea Agent')
        ->assertDontSee('Pfl Agent');
});

it('filters the list by state, city, and work location', function () {
    $admin = agentUser(Roles::ADMIN, $this->pfl->id);
    makeAgent($this->pfl->id, $admin->id, [
        'first_name' => 'West',
        'last_name' => 'Agent',
        'city' => 'Ahmedabad',
        'work_location' => 'Satellite',
    ]);
    makeAgent($this->pfl->id, $admin->id, [
        'first_name' => 'South',
        'last_name' => 'Agent',
        'phone' => '9123456780',
        'city' => 'Surat',
        'work_location' => 'Ring Road',
    ]);

    Livewire::actingAs($admin)
        ->test(AgentIndex::class)
        ->set('state', 'Gujarat')
        ->set('city', 'Ahmedabad')
        ->assertSee('West Agent')
        ->assertDontSee('South Agent')
        ->set('city', '')
        ->set('workLocation', 'Ring Road')
        ->assertSee('South Agent')
        ->assertDontSee('West Agent');
});
