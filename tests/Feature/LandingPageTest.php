<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the public landing page to guests', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('TechAsset Manager')
        ->assertSee('Sign in')
        ->assertSee('Asset lifecycle')
        ->assertSee('Custody tracking')
        ->assertDontSee('fake');
});

it('shows a dashboard link to authenticated users on the landing page', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/');

    $response->assertOk()
        ->assertSee('Go to dashboard')
        ->assertSee(route('dashboard'), false);
});

it('does not expose public registration on the landing page', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertDontSee('Register')
        ->assertDontSee('Sign up');
});
