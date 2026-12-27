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

test('switching to french persists it for the user and translates public and admin pages', function () {
    $superAdmin = User::factory()->superAdmin()->create(['locale' => 'sr_Cyrl']);

    $this->actingAs($superAdmin)
        ->from('/')
        ->get(route('locale.switch', 'fr'))
        ->assertRedirect('/')
        ->assertSessionHas('locale', 'fr')
        ->assertCookie('locale', 'fr');

    expect($superAdmin->fresh()->locale)->toBe('fr');

    $this->withSession(['locale' => 'fr'])
        ->get('/')
        ->assertOk()
        ->assertSee('Suivi des arrivées au travail');

    $this->withSession(['locale' => 'fr'])
        ->get('/admin/users')
        ->assertOk()
        ->assertSee('Utilisateurs')
        ->assertSee('Ajouter un utilisateur');
});

test('saved user locale is used when the session has no locale', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $this->actingAs($user)
        ->withSession(['locale' => null])
        ->get('/')
        ->assertOk()
        ->assertSee('Employee arrival tracking');
});

test('signing in does not persist the default locale over the account preference', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('home'))
        ->assertSessionMissing('locale');
});
