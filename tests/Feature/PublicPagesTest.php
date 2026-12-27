<?php

use App\Models\Institution;
use App\Models\User;
use App\Support\Transliteration;

test('landing page footer links to information pages and omits developer boilerplate', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee(route('legal.about'), false)
        ->assertSee(route('legal.terms'), false)
        ->assertSee(route('legal.privacy'), false)
        ->assertSee(route('legal.cookies'), false)
        ->assertSee(__('messages.footer.about'))
        ->assertSee(__('messages.footer.terms'))
        ->assertSee(__('messages.footer.privacy'))
        ->assertSee(__('messages.footer.cookies'))
        ->assertDontSee('Laravel · Filament · Tailwind CSS');
});

test('legal pages render localized content for all supported locales', function () {
    $pages = [
        'about' => 'legal.about',
        'terms' => 'legal.terms',
        'privacy' => 'legal.privacy',
        'cookies' => 'legal.cookies',
    ];

    foreach (array_keys(config('app.available_locales')) as $locale) {
        foreach ($pages as $page => $routeName) {
            $sections = trans("legal.pages.{$page}.sections", [], $locale);

            $this->withSession(['locale' => $locale])
                ->get(route($routeName))
                ->assertOk()
                ->assertSee(trans("legal.pages.{$page}.title", [], $locale))
                ->assertSee($sections[0]['paragraphs'][0]);
        }
    }
});

test('public pages do not offer self registration', function () {
    $this->get('/')
        ->assertOk()
        ->assertDontSee('/register')
        ->assertDontSee(__('messages.nav.register'));

    $this->get('/login')
        ->assertOk()
        ->assertSee(__('messages.auth.no_account'))
        ->assertDontSee('/register');
});

test('admin topbar shows a home link between language switcher and full user name', function () {
    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create([
        'first_name' => 'Ana',
        'last_name' => 'Admin',
    ]);

    $response = $this->actingAs($admin)
        ->withSession(['locale' => 'sr_Latn'])
        ->get('/admin')
        ->assertOk()
        ->assertSee(route('home'), false)
        ->assertSee(__('messages.nav.home'));

    $html = $response->getContent();
    $languagePos = strpos($html, 'data-language-switcher');
    $homePos = strpos($html, 'data-admin-home-link');
    $menuPos = strpos($html, 'fi-user-menu-trigger');

    expect($languagePos)->not->toBeFalse()
        ->and($homePos)->not->toBeFalse()
        ->and($menuPos)->not->toBeFalse()
        ->and($languagePos)->toBeLessThan($homePos)
        ->and($homePos)->toBeLessThan($menuPos);

    $triggerHtml = substr($html, $menuPos, strpos($html, '</button>', $menuPos) - $menuPos);

    expect($triggerHtml)->toContain(Transliteration::forLocale('Ana Admin'))
        ->and($triggerHtml)->not->toContain('fi-user-avatar');
});
