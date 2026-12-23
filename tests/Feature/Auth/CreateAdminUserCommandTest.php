<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('creates an administrator user with provided options and hidden password prompts', function () {
    $email = Str::lower(Str::random(12)).'@localhost';
    $password = Str::random(32);
    $name = 'user-'.Str::lower(Str::random(10));

    $this->artisan('app:create-admin', [
        '--name' => $name,
        '--email' => $email,
    ])
        ->expectsQuestion('Administrator password (input hidden)', $password)
        ->expectsQuestion('Confirm administrator password', $password)
        ->expectsOutput('Administrator user created.')
        ->assertSuccessful();

    $user = User::query()->where('email', $email)->first();

    expect($user)->not->toBeNull();
    expect($user->name)->toBe($name);
    expect(Hash::check($password, $user->password))->toBeTrue();
});

it('fails when the email is invalid', function () {
    $password = Str::random(32);
    $name = 'user-'.Str::lower(Str::random(10));

    $this->artisan('app:create-admin', [
        '--name' => $name,
        '--email' => 'not-an-email',
    ])
        ->expectsQuestion('Administrator password (input hidden)', $password)
        ->expectsQuestion('Confirm administrator password', $password)
        ->assertFailed();

    $this->assertDatabaseCount('users', 0);
});

it('fails when the email already exists', function () {
    $email = Str::lower(Str::random(12)).'@localhost';
    $password = Str::random(32);
    $name = 'user-'.Str::lower(Str::random(10));
    User::factory()->create(['email' => $email]);

    $this->artisan('app:create-admin', [
        '--name' => $name,
        '--email' => $email,
    ])
        ->expectsQuestion('Administrator password (input hidden)', $password)
        ->expectsQuestion('Confirm administrator password', $password)
        ->assertFailed();

    $this->assertDatabaseCount('users', 1);
});
