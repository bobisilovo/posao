<?php

test('landing page shows the cyrillic greeting by default', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Здраво свете')
        ->assertSee('Пријава')
        ->assertSee('Регистрација');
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
        ->assertSee('Hello world');

    $this->withSession(['locale' => 'sr_Latn'])
        ->get('/')
        ->assertOk()
        ->assertSee('Zdravo svete');
});

test('unknown locale returns 404', function () {
    $this->get(route('locale.switch', 'de'))->assertNotFound();
});
