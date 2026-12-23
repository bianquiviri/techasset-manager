<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('does not expose a registration route', function () {
    $this->get('/register')->assertNotFound();
});

it('does not accept registration submissions', function () {
    $password = Str::random(32);

    $this->post('/register', [
        'name' => 'user-'.Str::lower(Str::random(10)),
        'email' => Str::lower(Str::random(12)).'@localhost',
        'password' => $password,
        'password_confirmation' => $password,
    ])->assertNotFound();

    $this->assertDatabaseCount('users', 0);
});
