<?php

use App\Livewire\Settings\Index as SettingsIndex;
use App\Livewire\Users\Form as UserForm;
use App\Livewire\Users\Index as UserIndex;
use App\Mail\SmtpTestMail;
use App\Models\BusinessUnit;
use App\Models\MailSetting;
use App\Models\User;
use App\Notifications\AccountCreated;
use App\Notifications\PasswordResetLink;
use App\Services\MailSettingService;
use App\Services\UserAdminService;
use App\Support\Roles;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->pfl = BusinessUnit::query()->create(['name' => 'PFL', 'code' => 'PFL', 'is_active' => true]);
});

function emailFeatureUser(string $role, ?int $unitId = null): User
{
    $user = User::factory()->create([
        'business_unit_id' => $unitId,
        'is_active' => true,
    ]);
    $user->assignRole($role);

    return $user;
}

it('emails an auto-created password when an admin creates a user', function () {
    Notification::fake();
    $admin = emailFeatureUser(Roles::ADMIN, $this->pfl->id);

    Livewire::actingAs($admin)
        ->test(UserForm::class)
        ->set('user.first_name', 'Pat')
        ->set('user.last_name', 'Kumar')
        ->set('user.email', 'pat@example.com')
        ->set('user.role', Roles::SALES_EXECUTIVE)
        ->set('user.business_unit_id', $this->pfl->id)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('users.index'));

    $user = User::query()->where('email', 'pat@example.com')->first();
    expect($user)->not->toBeNull();

    $plain = null;
    Notification::assertSentTo($user, AccountCreated::class, function (AccountCreated $notification) use ($user, &$plain) {
        $plain = $notification->password;
        $mail = $notification->toMail($user);

        return $notification->resent === false
            && $mail->subject === 'Your SalesPangea login'
            && filled($plain);
    });

    expect(Hash::check($plain, $user->fresh()->password))->toBeTrue()
        ->and(auth()->attempt(['email' => $user->email, 'password' => $plain]))->toBeTrue();
});

it('shows first and last name on the edit user form from the stored name', function () {
    $admin = emailFeatureUser(Roles::ADMIN, $this->pfl->id);
    $user = emailFeatureUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $user->forceFill([
        'first_name' => null,
        'last_name' => null,
        'name' => 'Pat Kumar',
    ])->save();

    Livewire::actingAs($admin)
        ->test(UserForm::class, ['record' => $user->id])
        ->assertSet('user.first_name', 'Pat')
        ->assertSet('user.last_name', 'Kumar')
        ->assertSee('First name')
        ->assertSee('Last name');
});

it('lists only admins and sales managers in the manager dropdown', function () {
    $admin = emailFeatureUser(Roles::ADMIN, $this->pfl->id);
    $manager = emailFeatureUser(Roles::SALES_MANAGER, $this->pfl->id);
    $executive = emailFeatureUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $finance = emailFeatureUser(Roles::FINANCE_MANAGER, $this->pfl->id);
    $admin->update(['first_name' => 'Asha', 'last_name' => 'Admin']);
    $manager->update(['first_name' => 'Meera', 'last_name' => 'Manager']);
    $executive->update(['first_name' => 'Ravi', 'last_name' => 'Executive']);
    $finance->update(['first_name' => 'Neha', 'last_name' => 'Finance']);

    Livewire::actingAs($admin)
        ->test(UserForm::class)
        ->assertSee('Meera Manager')
        ->assertSee('Asha Admin')
        ->assertDontSee('Ravi Executive')
        ->assertDontSee('Neha Finance');
});

it('saves extra permissions and shows them after that user logs in', function () {
    $admin = emailFeatureUser(Roles::ADMIN, $this->pfl->id);
    $user = emailFeatureUser(Roles::SALES_EXECUTIVE, $this->pfl->id);

    expect($user->can('leads.assign'))->toBeFalse()
        ->and($user->can('users.view'))->toBeFalse();

    Livewire::actingAs($admin)
        ->test(UserForm::class, ['record' => $user->id])
        ->call('toggleExtraPermission', 'leads.assign')
        ->call('toggleExtraPermission', 'users.view')
        ->call('toggleExtraPermission', 'roles.view')
        ->call('toggleExtraPermission', 'agents.view')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('users.index'));

    $user->refresh();
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    expect($user->can('leads.assign'))->toBeTrue()
        ->and($user->hasDirectPermission('leads.assign'))->toBeTrue()
        ->and($user->can('users.view'))->toBeTrue()
        ->and($user->can('roles.view'))->toBeTrue()
        ->and($user->hasDirectPermission('agents.view'))->toBeTrue();

    $editor = Livewire::actingAs($admin)->test(UserForm::class, ['record' => $user->id]);
    expect($editor->get('extraPermissions'))->toEqualCanonicalizing([
        'leads.assign',
        'users.view',
        'roles.view',
        'agents.view',
    ]);

    $this->actingAs($user->fresh())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Users')
        ->assertSee('Roles')
        ->assertSee('Agent/Owner');

    $this->actingAs($user->fresh())
        ->get(route('users.index'))
        ->assertOk()
        ->assertSee('Users');

    $this->actingAs($user->fresh())
        ->get(route('agents.index'))
        ->assertOk();

    $this->actingAs($user->fresh())
        ->get(route('profile.index'))
        ->assertOk()
        ->assertSee('users.view')
        ->assertSee('roles.view')
        ->assertSee('leads.assign');
});

it('does not email credentials when a user is edited', function () {
    Notification::fake();
    $admin = emailFeatureUser(Roles::ADMIN, $this->pfl->id);
    $user = emailFeatureUser(Roles::SALES_EXECUTIVE, $this->pfl->id);

    Livewire::actingAs($admin)
        ->test(UserForm::class, ['record' => $user->id])
        ->set('user.first_name', 'Updated')
        ->set('user.last_name', 'Name')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('users.index'));

    Notification::assertNothingSent();
    expect($user->fresh()->name)->toBe('Updated Name');
});

it('lets an admin send a password reset email without changing the password', function () {
    Notification::fake();
    $admin = emailFeatureUser(Roles::ADMIN, $this->pfl->id);
    $user = emailFeatureUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $oldHash = $user->password;

    Livewire::actingAs($admin)
        ->test(UserForm::class, ['record' => $user->id])
        ->call('sendPasswordReset')
        ->assertHasNoErrors()
        ->assertSee('Password reset email sent to '.$user->email.'.')
        ->assertSee('Reset password');

    expect($user->fresh()->password)->toBe($oldHash);

    Notification::assertSentTo($user, PasswordResetLink::class, function (PasswordResetLink $notification) use ($user) {
        $mail = $notification->toMail($user);

        return $mail->subject === 'Reset your SalesPangea password'
            && str_contains($notification->resetUrl, '/reset-password/')
            && (int) config('auth.passwords.users.expire') === 30;
    });
});

it('lets an admin send a password reset email from the user list', function () {
    Notification::fake();
    $admin = emailFeatureUser(Roles::ADMIN, $this->pfl->id);
    $user = emailFeatureUser(Roles::SALES_EXECUTIVE, $this->pfl->id);

    Livewire::actingAs($admin)
        ->test(UserIndex::class)
        ->call('sendPasswordReset', $user->id)
        ->assertHasNoErrors()
        ->assertSee('Password reset email sent to '.$user->email.'.')
        ->assertSeeHtml('hover:text-cyan-500');

    Notification::assertSentTo($user, PasswordResetLink::class);
});

it('forbids a sales executive from sending a password reset email', function () {
    $executive = emailFeatureUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $other = emailFeatureUser(Roles::SALES_EXECUTIVE, $this->pfl->id);

    expect(fn () => app(UserAdminService::class)->sendPasswordReset($executive, $other))
        ->toThrow(HttpException::class);
});

it('forbids an admin from sending a password reset email for a super admin', function () {
    $admin = emailFeatureUser(Roles::ADMIN, $this->pfl->id);
    $super = emailFeatureUser(Roles::SUPER_ADMIN, $this->pfl->id);

    Livewire::actingAs($admin)
        ->test(UserIndex::class)
        ->call('sendPasswordReset', $super->id)
        ->assertForbidden();
});

it('lets a user set a new password from the two-field reset page', function () {
    $user = emailFeatureUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $token = Password::broker()->createToken($user);

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertSee('Choose a new password')
        ->assertSee('Confirm password')
        ->assertDontSee('>Email<', false);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NewResetPass1!',
        'password_confirmation' => 'NewResetPass1!',
    ])->assertRedirect();

    expect(Hash::check('NewResetPass1!', $user->fresh()->password))->toBeTrue()
        ->and(auth()->attempt(['email' => $user->email, 'password' => 'NewResetPass1!']))->toBeTrue();
});

it('prefills Brevo SMTP defaults on the email settings tab', function () {
    $admin = emailFeatureUser(Roles::ADMIN, $this->pfl->id);

    Livewire::actingAs($admin)
        ->test(SettingsIndex::class)
        ->set('tab', 'email')
        ->assertSet('mail.host', 'smtp-relay.brevo.com')
        ->assertSet('mail.port', '587')
        ->assertSet('mail.encryption', 'tls')
        ->assertSet('mail.from_address', 'noreply@pflcompany.com')
        ->assertSet('mail.from_name', 'SalesPangea')
        ->assertSee('Brevo SMTP')
        ->assertSee('SMTP login')
        ->assertSee('SMTP key');
});

it('lets super admin and admin save smtp settings without exposing the password', function () {
    $admin = emailFeatureUser(Roles::ADMIN, $this->pfl->id);

    Livewire::actingAs($admin)
        ->test(SettingsIndex::class)
        ->assertSet('tab', 'email')
        ->assertDontSee('Lead stages')
        ->set('mail.is_enabled', true)
        ->set('mail.host', 'smtp.example.com')
        ->set('mail.port', '587')
        ->set('mail.encryption', 'tls')
        ->set('mail.username', 'mailer@example.com')
        ->set('mail.password', 'secret-pass')
        ->set('mail.from_address', 'crm@example.com')
        ->set('mail.from_name', 'SalesPangea')
        ->call('saveMail')
        ->assertHasNoErrors()
        ->assertSet('mail.password', '')
        ->assertSet('mailHasPassword', true)
        ->assertSee('Brevo SMTP settings saved.');

    $setting = MailSetting::current();
    expect($setting)->not->toBeNull()
        ->and($setting->is_enabled)->toBeTrue()
        ->and($setting->host)->toBe('smtp.example.com')
        ->and($setting->password)->toBe('secret-pass');
});

it('sends a test email to the signed-in admin', function () {
    Mail::fake();
    $admin = emailFeatureUser(Roles::ADMIN, $this->pfl->id);

    Livewire::actingAs($admin)
        ->test(SettingsIndex::class)
        ->set('mail.is_enabled', true)
        ->set('mail.host', 'smtp.example.com')
        ->set('mail.port', '587')
        ->set('mail.username', 'mailer@example.com')
        ->set('mail.password', 'secret-pass')
        ->set('mail.from_address', 'crm@example.com')
        ->call('sendTestEmail')
        ->assertHasNoErrors()
        ->assertSee('Test email sent to '.$admin->email);

    Mail::assertSent(SmtpTestMail::class, fn (SmtpTestMail $mail) => $mail->hasTo($admin->email));
});

it('forbids a sales executive from opening smtp settings', function () {
    $executive = emailFeatureUser(Roles::SALES_EXECUTIVE, $this->pfl->id);

    $this->actingAs($executive)->get(route('settings.index'))->assertForbidden();
});

it('applies enabled smtp settings and restores the env mailer when disabled', function () {
    $original = config('mail.default');
    $setting = MailSetting::query()->create([
        'is_enabled' => true,
        'host' => 'smtp.example.com',
        'port' => 587,
        'encryption' => 'tls',
        'username' => 'mailer@example.com',
        'password' => 'secret-pass',
        'from_address' => 'crm@example.com',
        'from_name' => 'SalesPangea',
    ]);

    $service = app(MailSettingService::class);
    $service->apply();
    expect(config('mail.default'))->toBe('smtp')
        ->and(config('mail.mailers.smtp.host'))->toBe('smtp.example.com')
        ->and(config('mail.mailers.smtp.scheme'))->toBe('smtp');

    $setting->update(['encryption' => 'smtps', 'port' => 465]);
    $service->apply();
    expect(config('mail.mailers.smtp.scheme'))->toBe('smtps');

    $setting->update(['is_enabled' => false]);
    $service->apply();
    expect(config('mail.default'))->toBe($original);
});
