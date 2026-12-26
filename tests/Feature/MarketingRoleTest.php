<?php

use App\Livewire\Settings\Meta as MetaSettings;
use App\Models\BusinessUnit;
use App\Models\MetaConnection;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RoleAndPermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->pfl = BusinessUnit::query()->create(['name' => 'PFL', 'code' => 'PFL', 'is_active' => true]);
});

function marketingUser(?int $unitId = null): User
{
    $user = User::factory()->create([
        'business_unit_id' => $unitId,
        'is_active' => true,
    ]);
    $user->assignRole(Roles::MARKETING);

    return $user;
}

it('gives marketing meta add and edit, lead view, and user view only', function () {
    $user = marketingUser($this->pfl->id);

    expect($user->can('meta.view'))->toBeTrue()
        ->and($user->can('meta.create'))->toBeTrue()
        ->and($user->can('meta.edit'))->toBeTrue()
        ->and($user->can('meta.manage'))->toBeFalse()
        ->and($user->can('leads.view'))->toBeTrue()
        ->and($user->can('leads.create'))->toBeFalse()
        ->and($user->can('leads.edit'))->toBeFalse()
        ->and($user->can('users.view'))->toBeTrue()
        ->and($user->can('users.create'))->toBeFalse()
        ->and($user->can('users.edit'))->toBeFalse();

    $this->actingAs($user)->get(route('settings.meta'))->assertOk()->assertSee('Meta');
    $this->actingAs($user)->get(route('leads.index'))->assertOk()->assertSee('Leads')->assertDontSee('New lead');
    $this->actingAs($user)->get(route('leads.create'))->assertForbidden();
    $this->actingAs($user)->get(route('users.index'))->assertOk()->assertSee('Users')->assertDontSee('New user');
    $this->actingAs($user)->get(route('users.create'))->assertForbidden();
    $this->actingAs($user)->get(route('dashboard'))->assertOk();
});

it('lets marketing save a new meta connection', function () {
    $user = marketingUser($this->pfl->id);
    $owner = User::factory()->create(['business_unit_id' => $this->pfl->id, 'is_active' => true]);
    $owner->assignRole(Roles::SALES_EXECUTIVE);

    Livewire::actingAs($user)
        ->test(MetaSettings::class)
        ->set('forms.'.$this->pfl->id.'.app_id', 'app-9')
        ->set('forms.'.$this->pfl->id.'.page_id', 'page-9')
        ->set('forms.'.$this->pfl->id.'.ad_account_id', 'act_9')
        ->set('forms.'.$this->pfl->id.'.app_secret', 'secret-9')
        ->set('forms.'.$this->pfl->id.'.access_token', 'token-9')
        ->set('forms.'.$this->pfl->id.'.default_owner_id', $owner->id)
        ->call('save', $this->pfl->id)
        ->assertHasNoErrors();

    expect(MetaConnection::query()->where('business_unit_id', $this->pfl->id)->value('app_id'))->toBe('app-9');
});
