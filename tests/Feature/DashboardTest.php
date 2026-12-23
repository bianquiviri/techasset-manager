<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('shows the application shell to authenticated users', function () {
    $email = Str::lower(Str::random(12)).'@localhost';
    $name = 'user-'.Str::lower(Str::random(10));
    $user = User::factory()->create([
        'name' => $name,
        'email' => $email,
    ]);

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertOk()
        ->assertSee('Dashboard')
        ->assertSee('Operational dashboard')
        ->assertSee($name)
        ->assertSee($email)
        ->assertSee('Log out')
        ->assertSee('Planned')
        ->assertDontSee('Sign up')
        ->assertDontSee('/register');
});

it('links to the dashboard route from the application shell', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertOk()
        ->assertSee(route('dashboard'), false);
});
