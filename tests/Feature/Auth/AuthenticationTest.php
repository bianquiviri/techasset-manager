<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('renders the login screen for guests', function () {
    $response = $this->get('/login');

    $response->assertOk()
        ->assertSee('Sign in')
        ->assertSee('Email address')
        ->assertSee('Password');
});

it('redirects guests from the dashboard to login', function () {
    $response = $this->get('/dashboard');

    $response->assertRedirect(route('login'));
});

it('authenticates users with valid credentials', function () {
    $password = Str::random(32);
    $user = User::factory()->create([
        'password' => $password,
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => $password,
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard'));
});

it('does not authenticate users with an invalid password', function () {
    $password = Str::random(32);
    $user = User::factory()->create([
        'password' => $password,
    ]);

    $response = $this->from('/login')->post('/login', [
        'email' => $user->email,
        'password' => Str::random(32),
    ]);

    $this->assertGuest();
    $response->assertRedirect('/login');
    $response->assertSessionHasErrors('email');
});

it('does not authenticate users with an unknown email', function () {
    $response = $this->from('/login')->post('/login', [
        'email' => Str::lower(Str::random(12)).'@localhost',
        'password' => Str::random(32),
    ]);

    $this->assertGuest();
    $response->assertRedirect('/login');
    $response->assertSessionHasErrors('email');
});

it('requires email and password', function () {
    $response = $this->from('/login')->post('/login', []);

    $this->assertGuest();
    $response->assertRedirect('/login');
    $response->assertSessionHasErrors(['email', 'password']);
});

it('logs users out and invalidates the session', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect(route('home'));
});

it('redirects authenticated users away from the login screen', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/login');

    $response->assertRedirect(route('dashboard'));
});

it('rate limits repeated failed login attempts', function () {
    $password = Str::random(32);
    $user = User::factory()->create([
        'password' => $password,
    ]);

    foreach (range(1, 5) as $attempt) {
        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => Str::random(32),
        ]);
    }

    $response = $this->from('/login')->post('/login', [
        'email' => $user->email,
        'password' => Str::random(32),
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('email');

    $error = session('errors')->get('email')[0] ?? '';
    expect($error)->toContain('Too many login attempts.');
});
