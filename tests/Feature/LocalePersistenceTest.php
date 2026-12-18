<?php

use App\Models\User;

test('switching locale stores it in a long-lived cookie and on the user account', function () {
    $user = User::factory()->create(['locale' => 'sr_Cyrl']);

    $this->actingAs($user)
        ->from('/')
        ->get(route('locale.switch', 'en'))
        ->assertRedirect('/')
        ->assertSessionHas('locale', 'en')
        ->assertCookie('locale', 'en');

    expect($user->fresh()->locale)->toBe('en');
});

test('saved user locale is used when the session has no locale', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $this->actingAs($user)
        ->withSession(['locale' => null])
        ->get('/')
        ->assertOk()
        ->assertSee('Hello world');
});
