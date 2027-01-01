<?php

use App\Mcp\Servers\MoneyServer;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Mcp\Server\Transport\FakeTransporter;

beforeEach(function () {
    $this->withoutVite();

    config(['app.name' => 'Ledger Test']);
});

test('the pages carry the name set for the app, in either language', function (string $locale) {
    $this->withSession(['locale' => $locale])
        ->get(route('home'))
        ->assertSee('<title data-inertia>Ledger Test</title>', false)
        ->assertSee('<meta name="application-name" content="Ledger Test">', false)
        ->assertInertia(fn (Assert $page) => $page->where('name', 'Ledger Test'));
})->with(['en', 'ar']);

test('an installed copy is named after the app', function () {
    $this->get(route('manifest'))
        ->assertOk()
        ->assertJson(['name' => 'Ledger Test', 'short_name' => 'Ledger Test']);
});

test('ai apps are told the name of the app', function () {
    $context = (new MoneyServer(new FakeTransporter))->createContext();

    expect($context->implementation->name)->toBe('Ledger Test')
        ->and($context->instructions)->toStartWith('Ledger Test is where');
});
