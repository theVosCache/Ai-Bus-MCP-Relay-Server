<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

it('sends a reset link and sets a new password with it', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->get('/forgot-password')->assertOk();
    $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $this->get('/reset-password/'.$notification->token.'?email='.urlencode($user->email))->assertOk();

        $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'a-new-long-password-1',
            'password_confirmation' => 'a-new-long-password-1',
        ])->assertSessionHasNoErrors();

        return true;
    });

    $this->post('/login', ['email' => $user->email, 'password' => 'a-new-long-password-1'])->assertRedirect('/dashboard');
});
