<?php

use App\Http\Middleware\AlignRequestPathWithScript;
use Illuminate\Http\Request;

it('rewrites a mismatched public folder case so login can be found', function () {
    $request = Request::create('http://127.0.0.1/SalesPangea/public/login', 'GET', server: [
        'SCRIPT_NAME' => '/Salespangea/public/index.php',
        'PHP_SELF' => '/Salespangea/public/index.php',
        'SCRIPT_FILENAME' => base_path('public/index.php'),
        'REQUEST_URI' => '/SalesPangea/public/login',
    ]);

    $passed = null;
    (new AlignRequestPathWithScript)->handle($request, function (Request $next) use (&$passed) {
        $passed = $next;

        return response('ok');
    });

    expect($passed)->not->toBeNull()
        ->and($passed->server->get('REQUEST_URI'))->toBe('/Salespangea/public/login')
        ->and($passed->getPathInfo())->toBe('/login');
});

it('opens the login page', function () {
    $this->get('/login')->assertOk()->assertSee('Sign in', false);
});
