<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('creates an administrator user with provided options', function () {
    $this->artisan('app:create-admin', [
        '--name' => 'Admin User',
        '--email' => 'admin@example.test',
        '--password' => 'password123',
    ])->assertSuccessful();

    $user = User::query()->where('email', 'admin@example.test')->first();

    expect($user)->not->toBeNull();
    expect($user->name)->toBe('Admin User');
    expect(Hash::check('password123', $user->password))->toBeTrue();
});

it('fails when the email is invalid', function () {
    $this->artisan('app:create-admin', [
        '--name' => 'Admin User',
        '--email' => 'not-an-email',
        '--password' => 'password123',
    ])->assertFailed();

    $this->assertDatabaseCount('users', 0);
});

it('fails when the email already exists', function () {
    User::factory()->create(['email' => 'admin@example.test']);

    $this->artisan('app:create-admin', [
        '--name' => 'Admin User',
        '--email' => 'admin@example.test',
        '--password' => 'password123',
    ])->assertFailed();

    $this->assertDatabaseCount('users', 1);
});
