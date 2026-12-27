<?php

test('landing page shows the cyrillic greeting by default', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Евиденција долазака на посао')
        ->assertSee('Пријава');
});

test('switching locale stores it in the session', function () {
    $this->from('/')
        ->get(route('locale.switch', 'en'))
        ->assertRedirect('/')
        ->assertSessionHas('locale', 'en');
});

test('landing page translates according to the session locale', function () {
    $this->withSession(['locale' => 'en'])
        ->get('/')
        ->assertOk()
        ->assertSee('Employee arrival tracking');

    $this->withSession(['locale' => 'sr_Latn'])
        ->get('/')
        ->assertOk()
        ->assertSee('Evidencija dolazaka na posao');
});

test('landing page language switcher is a dropdown with flags for every supported locale', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('data-language-switcher', false)
        ->assertSee('data-language-flag="rs"', false)
        ->assertSee('data-language-flag="gb"', false)
        ->assertSee('data-language-flag="fr"', false)
        ->assertSee(route('locale.switch', 'sr_Cyrl'), false)
        ->assertSee(route('locale.switch', 'sr_Latn'), false)
        ->assertSee(route('locale.switch', 'en'), false)
        ->assertSee(route('locale.switch', 'fr'), false)
        ->assertSee('Français');
});

test('french translations are available', function () {
    $this->withSession(['locale' => 'fr'])
        ->get('/')
        ->assertOk()
        ->assertSee('Suivi des arrivées au travail')
        ->assertSee('Connexion')
        ->assertSee('Langue');
});

test('unknown locale returns 404', function () {
    $this->get(route('locale.switch', 'de'))->assertNotFound();
});
