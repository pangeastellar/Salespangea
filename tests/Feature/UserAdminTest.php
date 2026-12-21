<?php

use App\Livewire\Settings\Index as SettingsIndex;
use App\Livewire\Users\Form as UserForm;
use App\Livewire\Users\Index as UserIndex;
use App\Mail\SmtpTestMail;
use App\Models\BusinessUnit;
use App\Models\MailSetting;
use App\Models\User;
use App\Notifications\AccountCreated;
use App\Services\MailSettingService;
use App\Services\UserAdminService;
use App\Support\Roles;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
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
        ->set('user.name', 'Pat Kumar')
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

it('does not email credentials when a user is edited', function () {
    Notification::fake();
    $admin = emailFeatureUser(Roles::ADMIN, $this->pfl->id);
    $user = emailFeatureUser(Roles::SALES_EXECUTIVE, $this->pfl->id);

    Livewire::actingAs($admin)
        ->test(UserForm::class, ['record' => $user->id])
        ->set('user.name', 'Updated Name')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('users.index'));

    Notification::assertNothingSent();
    expect($user->fresh()->name)->toBe('Updated Name');
});

it('lets an admin resend login details and rotates the password', function () {
    Notification::fake();
    $admin = emailFeatureUser(Roles::ADMIN, $this->pfl->id);
    $user = emailFeatureUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $oldHash = $user->password;

    Livewire::actingAs($admin)
        ->test(UserIndex::class)
        ->call('resendCredentials', $user->id)
        ->assertHasNoErrors();

    $plain = null;
    Notification::assertSentTo($user, AccountCreated::class, function (AccountCreated $notification) use (&$plain) {
        $plain = $notification->password;

        return $notification->resent === true;
    });

    expect($user->fresh()->password)->not->toBe($oldHash)
        ->and(Hash::check($plain, $user->fresh()->password))->toBeTrue();
});

it('forbids a sales executive from resending login details', function () {
    $executive = emailFeatureUser(Roles::SALES_EXECUTIVE, $this->pfl->id);
    $other = emailFeatureUser(Roles::SALES_EXECUTIVE, $this->pfl->id);

    expect(fn () => app(UserAdminService::class)->resendCredentials($executive, $other))
        ->toThrow(HttpException::class);
});

it('forbids an admin from resending login details for a super admin', function () {
    $admin = emailFeatureUser(Roles::ADMIN, $this->pfl->id);
    $super = emailFeatureUser(Roles::SUPER_ADMIN, $this->pfl->id);

    Livewire::actingAs($admin)
        ->test(UserIndex::class)
        ->call('resendCredentials', $super->id)
        ->assertForbidden();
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
        ->assertSee('SMTP settings saved.');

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
        ->and(config('mail.mailers.smtp.host'))->toBe('smtp.example.com');

    $setting->update(['is_enabled' => false]);
    $service->apply();
    expect(config('mail.default'))->toBe($original);
});
