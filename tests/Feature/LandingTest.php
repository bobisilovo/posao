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
        ->assertSee('data-language-flag="de"', false)
        ->assertSee('data-language-flag="pt"', false)
        ->assertSee(route('locale.switch', 'sr_Cyrl'), false)
        ->assertSee(route('locale.switch', 'sr_Latn'), false)
        ->assertSee(route('locale.switch', 'en'), false)
        ->assertSee(route('locale.switch', 'fr'), false)
        ->assertSee(route('locale.switch', 'de'), false)
        ->assertSee(route('locale.switch', 'pt'), false)
        ->assertSee('Français')
        ->assertSee('Deutsch')
        ->assertSee('Português');
});

test('german and portuguese translations are available', function () {
    $this->withSession(['locale' => 'de'])
        ->get('/')
        ->assertOk()
        ->assertSee('Erfassung der Ankunft der Mitarbeiter');

    $this->withSession(['locale' => 'pt'])
        ->get('/')
        ->assertOk()
        ->assertSee('Registo de chegada dos funcionários');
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
    $this->get(route('locale.switch', 'xx'))->assertNotFound();
});
