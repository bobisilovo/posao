<?php

use App\Enums\WorkSessionStatus;
use App\Models\Institution;
use App\Models\User;
use App\Models\WorkSession;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function fakeGoogleGeocoding(?array $reverse = null, ?array $geocode = null): void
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

function workplaceInstitution(array $overrides = []): Institution
{
    return Institution::factory()->create([
        'latitude' => 44.8123456,
        'longitude' => 20.4612345,
        'radius_meters' => 15,
        ...$overrides,
    ]);
}

test('location check returns distance, allowed radius and detected address inside radius', function () {
    fakeGoogleGeocoding(reverse: ['address' => 'Knez Mihailova 12, Beograd']);
    $institution = workplaceInstitution();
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
            'detected_address' => 'Knez Mihailova 12, Beograd',
            'radius_meters' => 15,
        ])
        ->assertJsonPath('distance_meters', 0)
        ->assertJsonPath('allowed_meters', 25);
});

test('location check blocks coordinates outside the radius', function () {
    fakeGoogleGeocoding(reverse: ['address' => 'Nova 5, Beograd']);
    $institution = workplaceInstitution();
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
        ]);

    expect(__('messages.work.location.outside_radius', ['distance' => '0', 'allowed' => '0']))->not->toBe('');
});

test('location check reports unconfigured institution as an error', function () {
    $institution = Institution::factory()->create(['latitude' => null, 'longitude' => null]);
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)
        ->postJson(route('work.location.check'), [
            'latitude' => 44.8123456,
            'longitude' => 20.4612345,
        ])
        ->assertStatus(422)
        ->assertJson([
            'configured' => false,
            'within_radius' => false,
        ]);
});

test('location check works without google maps configured', function () {
    config()->set('services.google_maps.key', null);
    $institution = workplaceInstitution();
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)
        ->postJson(route('work.location.check'), [
            'latitude' => 44.8123456,
            'longitude' => 20.4612345,
            'accuracy' => 8,
        ])
        ->assertOk()
        ->assertJson([
            'configured' => true,
            'within_radius' => true,
            'detected_address' => null,
            'allowed_meters' => 23,
        ]);
});

test('address verification accepts nearby addresses', function () {
    fakeGoogleGeocoding(geocode: [
        'address' => 'Knez Mihailova 12, Beograd',
        'latitude' => 44.8124000,
        'longitude' => 20.4613000,
    ]);
    $institution = workplaceInstitution();
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)
        ->postJson(route('work.location.address'), [
            'address' => 'Knez Mihailova 12',
            'accuracy' => 10,
        ])
        ->assertOk()
        ->assertJson([
            'verified' => true,
            'within_radius' => true,
            'address' => 'Knez Mihailova 12, Beograd',
            'latitude' => 44.8124,
            'longitude' => 20.4613,
        ]);
});

test('address verification rejects addresses outside the workplace radius', function () {
    fakeGoogleGeocoding(geocode: [
        'address' => 'Daleka 99, Novi Sad',
        'latitude' => 45.2671,
        'longitude' => 19.8335,
    ]);
    $institution = workplaceInstitution();
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)
        ->postJson(route('work.location.address'), [
            'address' => 'Daleka 99',
            'accuracy' => 10,
        ])
        ->assertOk()
        ->assertJson([
            'verified' => true,
            'within_radius' => false,
            'reason' => 'outside_radius',
        ]);
});

test('address verification reports not_configured when google maps is unavailable', function () {
    config()->set('services.google_maps.key', null);
    $institution = workplaceInstitution();
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)
        ->postJson(route('work.location.address'), [
            'address' => 'Knez Mihailova 12',
        ])
        ->assertOk()
        ->assertJson([
            'verified' => false,
            'reason' => 'not_configured',
        ]);
});

test('arrival stores detected and corrected address with both distances', function () {
    fakeGoogleGeocoding(
        reverse: ['address' => 'Knez Mihailova 10, Beograd'],
        geocode: [
            'address' => 'Knez Mihailova 12, Beograd',
            'latitude' => 44.8124000,
            'longitude' => 20.4613000,
        ],
    );
    $institution = workplaceInstitution();
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)->post(route('work.store'), [
        'arrived_alone' => '1',
        'detected_latitude' => 44.8123456,
        'detected_longitude' => 20.4612345,
        'location_accuracy' => 10,
        'selected_address' => 'Knez Mihailova 12',
        'location_confirmed' => '1',
    ])->assertRedirect(route('home'))
        ->assertSessionHas('status', __('messages.work.flash.arrived'));

    $session = WorkSession::query()->sole();

    expect($session->approval_status)->toBe(WorkSessionStatus::Pending)
        ->and($session->detected_address)->toBe('Knez Mihailova 10, Beograd')
        ->and($session->selected_address)->toBe('Knez Mihailova 12, Beograd')
        ->and((float) $session->selected_latitude)->toBe(44.8124)
        ->and((float) $session->selected_longitude)->toBe(20.4613)
        ->and((float) $session->latitude)->toBe(44.8124)
        ->and((float) $session->longitude)->toBe(20.4613)
        ->and($session->location_adjusted)->toBeTrue()
        ->and((float) $session->distance_meters)->toBe(0.0)
        ->and($session->selected_distance_meters)->not->toBeNull()
        ->and($session->workplace_radius_meters)->toBe(15);

    $this->actingAs($employee)
        ->withSession(['locale' => 'en'])
        ->get(route('home'))
        ->assertSee('Knez Mihailova 12, Beograd')
        ->assertSee('Knez Mihailova 10, Beograd');
});

test('arrival with a corrected address outside the radius is rejected server side', function () {
    fakeGoogleGeocoding(
        reverse: ['address' => 'Knez Mihailova 10, Beograd'],
        geocode: [
            'address' => 'Daleka 99, Novi Sad',
            'latitude' => 45.2671,
            'longitude' => 19.8335,
        ],
    );
    $institution = workplaceInstitution();
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)
        ->from(route('home', ['start' => 1]))
        ->post(route('work.store'), [
            'arrived_alone' => '1',
            'detected_latitude' => 44.8123456,
            'detected_longitude' => 20.4612345,
            'location_accuracy' => 10,
            'selected_address' => 'Daleka 99',
            'location_confirmed' => '1',
        ])
        ->assertSessionHasErrors(['selected_address']);

    expect(WorkSession::query()->count())->toBe(0);
});

test('arrival falls back to manually entered address when google returns no address', function () {
    config()->set('services.google_maps.key', null);
    $institution = workplaceInstitution();
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)->post(route('work.store'), [
        'arrived_alone' => '1',
        'detected_latitude' => 44.8123456,
        'detected_longitude' => 20.4612345,
        'location_accuracy' => 8,
        'selected_address' => 'Knez Mihailova 12',
        'location_confirmed' => '1',
    ])->assertRedirect(route('home'));

    $session = WorkSession::query()->sole();

    expect($session->detected_address)->toBeNull()
        ->and($session->selected_address)->toBe('Knez Mihailova 12')
        ->and($session->selected_latitude)->toBeNull()
        ->and($session->location_adjusted)->toBeTrue()
        ->and((float) $session->latitude)->toBe(44.8123456);
});

test('location endpoints are forbidden for non-employees', function () {
    $institution = workplaceInstitution();
    $admin = User::factory()->admin($institution)->create();

    $this->actingAs($admin)
        ->postJson(route('work.location.check'), [
            'latitude' => 44.8123456,
            'longitude' => 20.4612345,
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->postJson(route('work.location.address'), ['address' => 'Knez Mihailova 12'])
        ->assertForbidden();
});

test('address endpoint allows manual recording when google geocoding is denied or unavailable', function () {
    config()->set('services.google_maps.key', 'test-key');

    Http::fake(fn (Request $request) => Http::response([
        'status' => 'REQUEST_DENIED',
        'error_message' => 'You must enable Billing.',
    ], 200));

    $institution = workplaceInstitution();
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)
        ->postJson(route('work.location.address'), [
            'address' => 'Knez Mihailova 12',
            'accuracy' => 10,
        ])
        ->assertOk()
        ->assertJson([
            'verified' => false,
            'reason' => 'geocode_unavailable',
            'manual_allowed' => true,
        ]);
});

test('arrival stores a manually typed address as pending when google geocoding is unavailable', function () {
    config()->set('services.google_maps.key', 'test-key');

    Http::fake(fn (Request $request) => Http::response([
        'status' => 'REQUEST_DENIED',
        'error_message' => 'You must enable Billing.',
    ], 200));

    $institution = workplaceInstitution();
    $employee = User::factory()->employee($institution)->create();

    $this->actingAs($employee)->post(route('work.store'), [
        'arrived_alone' => '1',
        'detected_latitude' => 44.8123456,
        'detected_longitude' => 20.4612345,
        'location_accuracy' => 10,
        'selected_address' => 'Knez Mihailova 12',
        'location_confirmed' => '1',
    ])->assertRedirect(route('home'))
        ->assertSessionHasNoErrors();

    $session = WorkSession::query()->sole();

    expect($session->approval_status)->toBe(WorkSessionStatus::Pending)
        ->and($session->selected_address)->toBe('Knez Mihailova 12')
        ->and($session->selected_latitude)->toBeNull()
        ->and($session->location_adjusted)->toBeTrue()
        ->and((float) $session->detected_latitude)->toBe(44.8123456);
});
