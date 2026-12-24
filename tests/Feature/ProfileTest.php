<?php

use App\Livewire\Profile\Index as ProfileIndex;
use App\Livewire\Users\Form as UserForm;
use App\Models\BusinessUnit;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->pfl = BusinessUnit::query()->create(['name' => 'PFL', 'code' => 'PFL', 'is_active' => true]);
});

function profileUser(?string $phone = null): User
{
    $user = User::factory()->create([
        'first_name' => 'Priya',
        'last_name' => 'Shah',
        'phone' => $phone,
        'is_active' => true,
        'business_unit_id' => null,
    ]);
    $user->forceFill(['password' => 'password'])->save();

    return $user->refresh();
}

it('shows the logged-in user profile from the header route', function () {
    $user = profileUser('9845011111');

    $this->actingAs($user)
        ->get(route('profile.index'))
        ->assertOk()
        ->assertSee('My profile')
        ->assertSee('Priya')
        ->assertSee($user->email)
        ->assertSee('Change password')
        ->assertSee('Extra permissions');
});

it('lets a user update first name, last name, phone, and photo', function () {
    Storage::fake('public');
    $user = profileUser();
    $email = $user->email;

    Livewire::actingAs($user)
        ->test(ProfileIndex::class)
        ->assertSet('email', $email)
        ->set('first_name', 'Anita')
        ->set('last_name', 'Mehta')
        ->set('phone', '9845099999')
        ->set('photo', UploadedFile::fake()->create('avatar.jpg', 40, 'image/jpeg'))
        ->call('saveProfile')
        ->assertHasNoErrors()
        ->assertRedirect(route('profile.index'));

    $user->refresh();
    expect($user->first_name)->toBe('Anita')
        ->and($user->last_name)->toBe('Mehta')
        ->and($user->name)->toBe('Anita Mehta')
        ->and($user->phone)->toBe('9845099999')
        ->and($user->email)->toBe($email)
        ->and($user->profile_photo_path)->not->toBeNull();

    Storage::disk('public')->assertExists($user->profile_photo_path);
});

it('does not let the profile form change the registered email', function () {
    $user = profileUser();
    $email = $user->email;

    Livewire::actingAs($user)
        ->test(ProfileIndex::class)
        ->set('email', 'other@example.com')
        ->set('first_name', 'Anita')
        ->call('saveProfile')
        ->assertHasNoErrors();

    expect($user->fresh()->email)->toBe($email);
});

it('lets the logged-in user change only their own password', function () {
    $user = profileUser();

    Livewire::actingAs($user)
        ->test(ProfileIndex::class)
        ->set('current_password', 'password')
        ->set('password', 'NewProfilePass1!')
        ->set('password_confirmation', 'NewProfilePass1!')
        ->call('updatePassword')
        ->assertHasNoErrors()
        ->assertSee('Password updated.');

    expect(Hash::check('NewProfilePass1!', $user->fresh()->password))->toBeTrue()
        ->and(auth()->attempt(['email' => $user->email, 'password' => 'NewProfilePass1!']))->toBeTrue();
});

it('rejects creating a user with a duplicate email or phone', function () {
    $admin = User::factory()->create(['business_unit_id' => $this->pfl->id, 'is_active' => true]);
    $admin->assignRole(Roles::ADMIN);

    User::factory()->create([
        'email' => 'taken@example.com',
        'phone' => '9000011111',
        'business_unit_id' => $this->pfl->id,
        'is_active' => true,
    ]);

    Livewire::actingAs($admin)
        ->test(UserForm::class)
        ->set('user.first_name', 'Dup')
        ->set('user.last_name', 'Email')
        ->set('user.email', 'taken@example.com')
        ->set('user.role', Roles::SALES_EXECUTIVE)
        ->set('user.business_unit_id', $this->pfl->id)
        ->call('save')
        ->assertHasErrors(['user.email']);

    Livewire::actingAs($admin)
        ->test(UserForm::class)
        ->set('user.first_name', 'Dup')
        ->set('user.last_name', 'Phone')
        ->set('user.email', 'fresh@example.com')
        ->set('user.phone', '9000011111')
        ->set('user.role', Roles::SALES_EXECUTIVE)
        ->set('user.business_unit_id', $this->pfl->id)
        ->call('save')
        ->assertHasErrors(['user.phone']);
});
