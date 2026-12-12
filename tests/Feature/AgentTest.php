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
        ->and($agent->city)->toBe('GIFT City')
        ->and($agent->city_is_other)->toBeTrue()
        ->and($agent->reference)->toStartWith('AG-PFL-');
});

it('hides a partner from another business unit', function () {
    $pfl = agentUser(Roles::SALES_MANAGER, $this->pfl->id);
    $pangea = agentUser(Roles::SALES_MANAGER, $this->pangea->id);
    $partner = makeAgent($this->pangea->id, $pangea->id, ['first_name' => 'Hidden', 'last_name' => 'Partner']);

    $this->actingAs($pfl)->get(route('agents.show', $partner))->assertNotFound();
    $this->actingAs($pfl)->get(route('agents.index'))->assertDontSee('Hidden Partner');
    $this->actingAs($pangea)->get(route('agents.show', $partner))->assertRedirect(route('agents.edit', $partner));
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
