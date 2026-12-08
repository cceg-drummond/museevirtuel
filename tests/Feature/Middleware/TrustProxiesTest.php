<?php

use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::get('/_test/schema', fn () => [
        'secure' => request()->isSecure(),
        'url' => url('/build/app.js'),
    ]);
});

test('les en-têtes X-Forwarded du proxy sont pris en compte pour générer des URL https', function () {
    $this->get('/_test/schema', [
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Host' => 'musee.exemple.test',
        'X-Forwarded-Port' => '443',
    ])->assertExactJson([
        'secure' => true,
        'url' => 'https://musee.exemple.test/build/app.js',
    ]);
});

test('sans proxy, la requête reste en http', function () {
    $this->get('/_test/schema')->assertJson(['secure' => false]);
});
