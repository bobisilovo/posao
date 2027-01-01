<?php

use App\Enums\WorkSessionStatus;
use App\Filament\Resources\WorkSites\Pages\CreateWorkSite;
use App\Filament\Resources\WorkSites\Pages\ListWorkSites;
use App\Models\Institution;
use App\Models\User;
use App\Models\WorkSession;
use App\Models\WorkSite;
use App\Support\Transliteration;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeSiteGeocoding(?array $reverse = null, ?array $geocode = null): void
{
    config()->set('services.google_maps.key', 'test-key');

    Http::fake(function (Request $request) use ($reverse, $geocode) {
        $data = $request->data();

        if (array_key_exists('latlng', $data)) {
            return Http::response([
                'status' => $reverse === null ? 'ZERO_RESULTS' : 'OK',
                'results' => $reverse === null ? [] : [[
                    'formatted_address' => $reverse['address'],
                    'place_id' => 'place-reverse',
                ]],
            ]);
        }

        return Http::response([
            'status' => $geocode === null ? 'ZERO_RESULTS' : 'OK',
            'results' => $geocode === null ? [] : [[
                'formatted_address' => $geocode['address'],
                'place_id' => 'place-geocode',
                'geometry' => [
                    'location' => [
                        'lat' => $geocode['latitude'],
                        'lng' => $geocode['longitude'],
                    ],
                ],
            ]],
        ]);
    });
}

test('location check matches the nearest active work site', function () {
    config()->set('services.google_maps.key', null);
    $institution = Institution::factory()->create(['latitude' => null, 'longitude' => null]);
    $siteA = WorkSite::factory()->forInstitution($institution)->coordinates(44.8123456, 20.4612345, 15)->create([
        'name' => 'Site A',
    ]);
    $siteB = WorkSite::factory()->forInstitution($institution)->coordinates(44.8150000, 20.4612345, 15)->create([
        'name' => 'Site B',
    ]);
    WorkSite::factory()->forInstitution($institution)->inactive()->coordinates(44.8123456, 20.4612345, 15)->create([
        'name' => 'Inactive Site',
    ]);
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)
        ->postJson(route('work.location.check'), [
            'latitude' => 44.8123456,
            'longitude' => 20.4612345,
            'accuracy' => 10,
        ])
        ->assertOk()
        ->assertJson([
            'configured' => true,
            'within_radius' => true,
            'work_site_id' => $siteA->id,
            'work_site_name' => 'Site A',
            'nearest_site_id' => $siteA->id,
            'nearest_site_name' => 'Site A',
            'radius_meters' => 15,
            'manual_allowed' => false,
        ])
        ->assertJsonPath('allowed_meters', 25);

    expect($siteB->id)->not->toBe($siteA->id);
});

test('location outside every work site offers manual fallback with nearest site name', function () {
    config()->set('services.google_maps.key', null);
    $institution = Institution::factory()->create(['latitude' => null, 'longitude' => null]);
    $site = WorkSite::factory()->forInstitution($institution)->coordinates(44.8123456, 20.4612345, 15)->create([
        'name' => 'Site A',
    ]);
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)
        ->postJson(route('work.location.check'), [
            'latitude' => 44.82,
            'longitude' => 20.47,
            'accuracy' => 5,
        ])
        ->assertOk()
        ->assertJson([
            'configured' => true,
            'within_radius' => false,
            'manual_allowed' => true,
            'work_site_id' => null,
            'nearest_site_id' => $site->id,
            'nearest_site_name' => 'Site A',
        ]);
});

test('manual address outside every site is recorded as pending for staff review', function () {
    fakeSiteGeocoding(
        reverse: ['address' => 'Nova 5, Beograd'],
        geocode: [
            'address' => 'Daleka 99, Novi Sad',
            'latitude' => 45.2671,
            'longitude' => 19.8335,
        ],
    );
    $institution = Institution::factory()->create(['latitude' => null, 'longitude' => null]);
    WorkSite::factory()->forInstitution($institution)->coordinates(44.8123456, 20.4612345, 15)->create([
        'name' => 'Site A',
    ]);
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)->post(route('work.store'), [
        'arrived_alone' => '1',
        'detected_latitude' => 44.82,
        'detected_longitude' => 20.47,
        'location_accuracy' => 5,
        'selected_address' => 'Daleka 99',
        'location_confirmed' => '1',
    ])->assertRedirect(route('home'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('messages.work.flash.arrived'));

    $session = WorkSession::query()->sole();

    expect($session->approval_status)->toBe(WorkSessionStatus::Pending)
        ->and($session->work_site_id)->toBeNull()
        ->and($session->selected_address)->toBe('Daleka 99, Novi Sad')
        ->and($session->detected_address)->toBe('Nova 5, Beograd')
        ->and((float) $session->latitude)->toBe(45.2671)
        ->and((float) $session->longitude)->toBe(19.8335)
        ->and($session->location_adjusted)->toBeTrue();
});

test('manual address is allowed when the institution has no work site configured', function () {
    config()->set('services.google_maps.key', null);
    $institution = Institution::factory()->create(['latitude' => null, 'longitude' => null]);
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)->post(route('work.store'), [
        'arrived_alone' => '1',
        'detected_latitude' => 44.8123456,
        'detected_longitude' => 20.4612345,
        'location_accuracy' => 8,
        'selected_address' => 'Knez Mihailova 12',
        'location_confirmed' => '1',
    ])->assertRedirect(route('home'))
        ->assertSessionHasNoErrors();

    $session = WorkSession::query()->sole();

    expect($session->approval_status)->toBe(WorkSessionStatus::Pending)
        ->and($session->work_site_id)->toBeNull()
        ->and($session->selected_address)->toBe('Knez Mihailova 12')
        ->and($session->location_adjusted)->toBeTrue();
});

test('arrival inside a work site stores that site and its radius', function () {
    config()->set('services.google_maps.key', null);
    $institution = Institution::factory()->create(['latitude' => null, 'longitude' => null]);
    $site = WorkSite::factory()->forInstitution($institution)->coordinates(44.8123456, 20.4612345, 20)->create([
        'name' => 'Site A',
    ]);
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)->post(route('work.store'), [
        'arrived_alone' => '1',
        'detected_latitude' => 44.8123456,
        'detected_longitude' => 20.4612345,
        'location_accuracy' => 10,
        'location_confirmed' => '1',
    ])->assertRedirect(route('home'));

    $session = WorkSession::query()->sole();
    $siteLabel = Transliteration::forLocale('Site A');

    expect($session->work_site_id)->toBe($site->id)
        ->and($session->work_site_name)->toBe('Site A')
        ->and($session->workplace_radius_meters)->toBe(20)
        ->and($session->workSiteNameLabel())->toBe($siteLabel);

    $this->actingAs($employee)
        ->get(route('home'))
        ->assertSee(__('messages.work.location.site_label'))
        ->assertSee($siteLabel);
});

test('work sites are scoped to staff institutions and super admins see all', function () {
    $institutionA = Institution::factory()->create();
    $institutionB = Institution::factory()->create();
    $siteA = WorkSite::factory()->forInstitution($institutionA)->create(['name' => 'Site A']);
    $siteB = WorkSite::factory()->forInstitution($institutionB)->create(['name' => 'Site B']);
    $adminA = User::factory()->admin($institutionA)->create();
    $directorA = User::factory()->director($institutionA)->create();
    $superAdmin = User::factory()->superAdmin()->create();
    $employee = User::factory()->employee($institutionA)->create();

    foreach ([$adminA, $directorA] as $actor) {
        $this->actingAs($actor);

        Livewire::test(ListWorkSites::class)
            ->assertCanSeeTableRecords([$siteA])
            ->assertCanNotSeeTableRecords([$siteB]);

        $this->get("/admin/work-sites/{$siteA->id}/edit")->assertOk();
        $this->get("/admin/work-sites/{$siteB->id}/edit")->assertNotFound();
    }

    $this->actingAs($superAdmin);

    Livewire::test(ListWorkSites::class)
        ->assertCanSeeTableRecords([$siteA, $siteB]);

    $this->actingAs($employee)->get('/admin/work-sites')->assertForbidden();
});

test('admin creates a work site for their own institution through the filament form', function () {
    $institution = Institution::factory()->create();
    $admin = User::factory()->admin($institution)->create();

    $this->actingAs($admin);

    Livewire::test(CreateWorkSite::class)
        ->fillForm([
            'name' => 'Novo gradilište',
            'address' => 'Bulevar 10',
            'latitude' => 44.8123456,
            'longitude' => 20.4612345,
            'radius_meters' => 15,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('work_sites', [
        'institution_id' => $institution->id,
        'name' => 'Novo gradilište',
        'radius_meters' => 15,
        'is_active' => true,
    ]);
});
