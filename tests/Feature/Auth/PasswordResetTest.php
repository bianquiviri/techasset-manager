<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('renders the forgot password screen', function () {
    $response = $this->get('/forgot-password');

    $response->assertOk()
        ->assertSee('Forgot your password?')
        ->assertSee('Email address');
});

it('sends a reset link when the account exists and always returns a generic status', function () {
    Notification::fake();

    $user = User::factory()->create();

    $response = $this->from('/forgot-password')->post('/forgot-password', [
        'email' => $user->email,
    ]);

    Notification::assertSentTo($user, ResetPassword::class);
    $response->assertRedirect('/forgot-password');
    $response->assertSessionHas('status');
});

it('returns a generic status even when the email does not exist', function () {
    $response = $this->from('/forgot-password')->post('/forgot-password', [
        'email' => Str::lower(Str::random(12)).'@localhost',
    ]);

    $response->assertRedirect('/forgot-password');
    $response->assertSessionHas('status');
    $response->assertSessionHasNoErrors();
});

it('renders the reset password screen with a valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $response = $this->get('/reset-password/'.$notification->token.'?email='.urlencode($user->email));

        $response->assertOk()
            ->assertSee('Choose a new password');

        return true;
    });
});

it('resets the password with a valid token', function () {
    Notification::fake();

    $user = User::factory()->create();
    $newPassword = Str::random(32);

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user, $newPassword) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');

        return true;
    });

    expect(Hash::check($newPassword, $user->fresh()->password))->toBeTrue();
});

it('rejects an invalid reset token', function () {
    $user = User::factory()->create();
    $newPassword = Str::random(32);

    $response = $this->from('/reset-password/invalid-token')->post('/reset-password', [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => $newPassword,
        'password_confirmation' => $newPassword,
    ]);

    $response->assertRedirect('/reset-password/invalid-token');
    $response->assertSessionHasErrors('email');
});
