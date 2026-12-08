<?php

use App\Models\User;

it('does not offer a registration page', function () {
    $this->get('/register')->assertNotFound();
});

it('refuses to create an account from a registration post', function () {
    $this->post('/register', [
        'name' => 'Visitor',
        'email' => 'visitor@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertGuest();
    expect(User::query()->where('email', 'visitor@example.com')->exists())->toBeFalse();
});

it('keeps an unverified account out of the app until its email is verified', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('verification.notice'));
});

it('lets a verified account into the app', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk();
});
