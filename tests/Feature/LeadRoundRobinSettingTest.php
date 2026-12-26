<?php

use App\Livewire\Settings\Index as SettingsIndex;
use App\Models\BusinessUnit;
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

it('lets a super admin toggle round-robin for PFL and Pangea on Settings', function () {
    $super = User::factory()->create(['is_active' => true]);
    $super->assignRole(Roles::SUPER_ADMIN);

    expect($this->pfl->assignsLeadsRoundRobin())->toBeFalse()
        ->and($this->pangea->assignsLeadsRoundRobin())->toBeFalse();

    Livewire::actingAs($super)
        ->test(SettingsIndex::class)
        ->set('tab', 'assignment')
        ->assertSee('Lead assignment')
        ->assertSee('PFL')
        ->assertSee('Pangea')
        ->set('roundRobin.'.$this->pangea->id, true)
        ->set('roundRobin.'.$this->pfl->id, false)
        ->call('saveLeadAssignment')
        ->assertSet('assignmentResult', 'Lead assignment settings saved.');

    expect($this->pangea->fresh()->assignsLeadsRoundRobin())->toBeTrue()
        ->and($this->pfl->fresh()->assignsLeadsRoundRobin())->toBeFalse();

    Livewire::actingAs($super)
        ->test(SettingsIndex::class)
        ->set('tab', 'assignment')
        ->set('roundRobin.'.$this->pangea->id, false)
        ->set('roundRobin.'.$this->pfl->id, true)
        ->call('saveLeadAssignment');

    expect($this->pangea->fresh()->assignsLeadsRoundRobin())->toBeFalse()
        ->and($this->pfl->fresh()->assignsLeadsRoundRobin())->toBeTrue();
});

it('hides lead assignment from an admin', function () {
    $admin = User::factory()->create([
        'business_unit_id' => $this->pfl->id,
        'is_active' => true,
    ]);
    $admin->assignRole(Roles::ADMIN);

    Livewire::actingAs($admin)
        ->test(SettingsIndex::class)
        ->assertDontSee('Lead assignment')
        ->call('saveLeadAssignment')
        ->assertForbidden();
});
