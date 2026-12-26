<?php

use App\Http\Controllers\ActivityRedirectController;
use App\Http\Controllers\DocumentDownloadController;
use App\Http\Controllers\LeadImportSampleController;
use App\Http\Controllers\MetaWebhookController;
use App\Http\Controllers\PropertyImportSampleController;
use App\Livewire\Accounts\Form as AccountForm;
use App\Livewire\Accounts\Index as AccountIndex;
use App\Livewire\Agents\Form as AgentForm;
use App\Livewire\Agents\Index as AgentIndex;
use App\Livewire\Dashboard;
use App\Livewire\Leads\Convert;
use App\Livewire\Leads\Form as LeadForm;
use App\Livewire\Leads\Import as LeadImport;
use App\Livewire\Leads\Index as LeadIndex;
use App\Livewire\Opportunities\Form as OpportunityForm;
use App\Livewire\Opportunities\Index as OpportunityIndex;
use App\Livewire\Pipeline\Index as PipelineIndex;
use App\Livewire\Profile\Index as ProfileIndex;
use App\Livewire\Properties\Form as PropertyForm;
use App\Livewire\Properties\Import as PropertyImport;
use App\Livewire\Properties\Index as PropertyIndex;
use App\Livewire\Roles\Matrix;
use App\Livewire\Settings\Index as SettingsIndex;
use App\Livewire\Settings\Meta as MetaSettings;
use App\Livewire\Users\Form as UserForm;
use App\Livewire\Users\Index as UserIndex;
use App\Models\Account;
use App\Models\Agent;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\Property;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/profile', ProfileIndex::class)->name('profile.index');
    Route::redirect('/profile/password', '/profile')->name('profile.password');
});

Route::match(['get', 'post'], '/webhooks/meta', MetaWebhookController::class)
    ->middleware('throttle:60,1')
    ->name('webhooks.meta');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');

    Route::get('/leads', LeadIndex::class)->middleware('can:leads.view')->name('leads.index');
    Route::get('/leads/create', LeadForm::class)->middleware('can:leads.create')->name('leads.create');
    Route::get('/leads/import', LeadImport::class)->middleware('can:leads.create')->name('leads.import');
    Route::get('/leads/import/sample', LeadImportSampleController::class)->middleware('can:leads.create')->name('leads.import.sample');
    Route::get('/leads/{record}/edit', LeadForm::class)->middleware('can:leads.view')->name('leads.edit');
    Route::get('/leads/{lead}/convert', Convert::class)->middleware('can:opportunities.create')->name('leads.convert');
    Route::get('/leads/{lead}', function (Lead $lead) {
        return redirect()->route('leads.edit', ['record' => $lead] + request()->only('tab'));
    })->middleware('can:leads.view')->name('leads.show');

    Route::get('/accounts', AccountIndex::class)->middleware('can:accounts.view')->name('accounts.index');
    Route::get('/accounts/create', AccountForm::class)->middleware('can:accounts.create')->name('accounts.create');
    Route::get('/accounts/{record}/edit', AccountForm::class)->middleware('can:accounts.view')->name('accounts.edit');
    Route::get('/accounts/{account}', function (Account $account) {
        return redirect()->route('accounts.edit', $account);
    })->middleware('can:accounts.view')->name('accounts.show');

    Route::get('/agents', AgentIndex::class)->middleware('can:viewAny,App\Models\Agent')->name('agents.index');
    Route::get('/agents/create', AgentForm::class)->middleware('can:create,App\Models\Agent')->name('agents.create');
    Route::get('/agents/{record}/edit', AgentForm::class)->middleware('can:viewAny,App\Models\Agent')->name('agents.edit');
    Route::get('/agents/{agent}', function (Agent $agent) {
        return redirect()->route('agents.edit', $agent);
    })->middleware('can:view,agent')->name('agents.show');

    Route::get('/properties', PropertyIndex::class)->middleware('can:viewAny,App\Models\Property')->name('properties.index');
    Route::get('/properties/import', PropertyImport::class)->middleware('can:create,App\Models\Property')->name('properties.import');
    Route::get('/properties/import/sample/{format}', PropertyImportSampleController::class)->middleware('can:create,App\Models\Property')->name('properties.import.sample');
    Route::get('/properties/create', PropertyForm::class)->middleware('can:create,App\Models\Property')->name('properties.create');
    Route::get('/properties/{record}/edit', PropertyForm::class)->middleware('can:viewAny,App\Models\Property')->name('properties.edit');
    Route::get('/properties/{property}', function (Property $property) {
        return redirect()->route('properties.edit', $property);
    })->middleware('can:view,property')->name('properties.show');

    Route::get('/opportunities', OpportunityIndex::class)->middleware('can:opportunities.view')->name('opportunities.index');
    Route::get('/opportunities/create', OpportunityForm::class)->middleware('can:opportunities.create')->name('opportunities.create');
    Route::get('/opportunities/{record}/edit', OpportunityForm::class)->middleware('can:opportunities.view')->name('opportunities.edit');
    Route::get('/opportunities/{opportunity}', function (Opportunity $opportunity) {
        return redirect()->route('opportunities.edit', $opportunity);
    })->middleware('can:opportunities.view')->name('opportunities.show');

    Route::get('/pipeline', PipelineIndex::class)->name('pipeline');
    Route::get('/activities/{activity}', ActivityRedirectController::class)->middleware('can:activities.view')->name('activities.show');
    Route::get('/documents/{document}', DocumentDownloadController::class)->name('documents.download');
    Route::get('/documents/{document}/preview', [DocumentDownloadController::class, 'preview'])->name('documents.preview');

    Route::get('/users', UserIndex::class)->middleware('can:users.view')->name('users.index');
    Route::get('/users/create', UserForm::class)->middleware('can:users.create')->name('users.create');
    Route::get('/users/{record}/edit', UserForm::class)->middleware('can:users.edit')->name('users.edit');

    Route::get('/roles', Matrix::class)->middleware('can:roles.view')->name('roles.index');
    Route::get('/settings', SettingsIndex::class)->name('settings.index');
    Route::get('/settings/meta', MetaSettings::class)->middleware('can:access-meta')->name('settings.meta');
});
