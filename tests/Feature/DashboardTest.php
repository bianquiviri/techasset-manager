<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the application shell to authenticated users', function () {
    $user = User::factory()->create([
        'name' => 'Alex Admin',
        'email' => 'alex@example.test',
    ]);

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertOk()
        ->assertSee('Dashboard')
        ->assertSee('Operational dashboard')
        ->assertSee('Alex Admin')
        ->assertSee('alex@example.test')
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
