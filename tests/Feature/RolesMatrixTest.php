<?php

use App\Livewire\Roles\Matrix;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RoleAndPermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

it('shows a success message after saving role permissions', function () {
    $super = User::factory()->create(['is_active' => true]);
    $super->assignRole(Roles::SUPER_ADMIN);

    Livewire::actingAs($super)
        ->test(Matrix::class)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('statusMessage', 'Role permissions saved successfully.')
        ->assertSee('Role permissions saved successfully.');
});
