<?php

it('loads styles from the site the visitor opened', function () {
    config(['app.asset_url' => 'http://localhost/SalesPangea/public']);

    $response = $this->get('https://crm.pflcompany.com/login');

    $response->assertOk();
    $response->assertDontSee('http://localhost/SalesPangea/public', false);
    $response->assertSee('https://crm.pflcompany.com/build/assets/', false);
    $response->assertSee('href="https://crm.pflcompany.com/build/assets/app-', false);
});
