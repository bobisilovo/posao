<?php

namespace App\Services;

use App\Models\Institution;
use App\Support\GeoDistance;

class WorkArrivalLocationService
{
    public const float MAX_ACCURACY_TOLERANCE_METERS = 25.0;

    public function __construct(private GoogleMapsService $maps) {}

    /**
     * Check whether a detected GPS position is inside the nearest workplace site radius.
     *
     * @return array{
     *     configured: bool,
     *     within_radius: bool,
     *     distance_meters: ?float,
     *     allowed_meters: ?float,
     *     radius_meters: ?int,
     *     accuracy: ?float,
     *     detected_address: ?string,
     *     message: ?string,
     *     work_site_id: ?int,
     *     work_site_name: ?string,
     *     nearest_site_id: ?int,
     *     nearest_site_name: ?string,
     *     manual_allowed: bool
     * }
     */
    public function assess(Institution $institution, float $latitude, float $longitude, ?float $accuracy, ?string $locale = null): array
    {
        $candidates = $this->candidateSites($institution);
        $address = $this->maps->reverseGeocode($latitude, $longitude, $locale)['address'] ?? null;

        if ($candidates === []) {
            return [
                'configured' => false,
                'within_radius' => false,
                'distance_meters' => null,
                'allowed_meters' => null,
                'radius_meters' => null,
                'accuracy' => $accuracy,
                'detected_address' => $address,
                'message' => __('messages.work.location.institution_not_configured'),
                'work_site_id' => null,
                'work_site_name' => null,
                'nearest_site_id' => null,
                'nearest_site_name' => null,
                'manual_allowed' => true,
            ];
        }

        $resolved = $this->resolvePosition($candidates, $latitude, $longitude, $accuracy);
        $matched = $resolved['matched'];
        $nearest = $resolved['nearest'];
        $chosen = $matched ?? $nearest;

        return [
            'configured' => true,
            'within_radius' => $matched !== null,
            'distance_meters' => round($chosen['distance'], 1),
            'allowed_meters' => round($chosen['allowed'], 1),
            'radius_meters' => $chosen['radius'],
            'accuracy' => $accuracy,
            'detected_address' => $address,
            'message' => $matched !== null
                ? null
                : __('messages.work.location.outside_radius', [
                    'distance' => number_format($chosen['distance'], 1, '.', ''),
                    'allowed' => number_format($chosen['allowed'], 1, '.', ''),
                ]),
            'work_site_id' => $matched['id'] ?? null,
            'work_site_name' => $matched['name'] ?? null,
            'nearest_site_id' => $nearest['id'] ?? null,
            'nearest_site_name' => $nearest['name'] ?? null,
            'manual_allowed' => $matched === null,
        ];
    }

    /**
     * Verify that a manually chosen address resolves near a workplace site.
     *
     * Manual addresses are still accepted when no site is configured or the
     * address is outside every site radius; the response marks that status so
     * the arrival can be stored as pending for staff review.
     *
     * @return array{
     *     verified: bool,
     *     reason: ?string,
     *     within_radius: bool,
     *     manual_allowed: bool,
     *     distance_meters: ?float,
     *     allowed_meters: ?float,
     *     address: ?string,
     *     latitude: ?float,
     *     longitude: ?float,
     *     message: ?string,
     *     work_site_id: ?int,
     *     work_site_name: ?string,
     *     nearest_site_id: ?int,
     *     nearest_site_name: ?string
     * }
     */
    public function verifyAddress(
        Institution $institution,
        string $address,
        ?float $accuracy,
        ?string $locale = null,
    ): array {
        $base = [
            'verified' => false,
            'reason' => null,
            'within_radius' => false,
            'manual_allowed' => true,
            'distance_meters' => null,
            'allowed_meters' => null,
            'radius_meters' => null,
            'address' => null,
            'latitude' => null,
            'longitude' => null,
            'message' => null,
            'work_site_id' => null,
            'work_site_name' => null,
            'nearest_site_id' => null,
            'nearest_site_name' => null,
        ];

        if (! $this->maps->isConfigured()) {
            return [...$base, 'reason' => 'not_configured', 'verified' => false];
        }

        $geocoded = $this->maps->geocodeAddress($address, locale: $locale);

        if ($geocoded === null) {
            // The provider can be unavailable (missing billing, network or
            // quota) or the address may simply be unknown. The typed address
            // is still recorded and staff review the pending arrival.
            return [
                ...$base,
                'reason' => 'geocode_unavailable',
                'manual_allowed' => true,
                'message' => __('messages.work.location.address_unavailable_manual'),
            ];
        }

        $candidates = $this->candidateSites($institution);

        if ($candidates === []) {
            return [
                ...$base,
                'verified' => true,
                'reason' => 'no_site_configured',
                'manual_allowed' => true,
                'address' => $geocoded['address'],
                'latitude' => $geocoded['latitude'],
                'longitude' => $geocoded['longitude'],
                'message' => __('messages.work.location.manual_address_recorded'),
            ];
        }

        $resolved = $this->resolvePosition($candidates, $geocoded['latitude'], $geocoded['longitude'], $accuracy);
        $matched = $resolved['matched'];
        $nearest = $resolved['nearest'];
        $chosen = $matched ?? $nearest;
        $within = $matched !== null;

        return [
            'verified' => true,
            'reason' => $within ? null : 'outside_radius',
            'within_radius' => $within,
            'manual_allowed' => ! $within,
            'distance_meters' => round($chosen['distance'], 1),
            'allowed_meters' => round($chosen['allowed'], 1),
            'radius_meters' => $chosen['radius'],
            'address' => $geocoded['address'],
            'latitude' => $geocoded['latitude'],
            'longitude' => $geocoded['longitude'],
            'message' => $within
                ? null
                : __('messages.work.location.address_outside_radius', [
                    'distance' => number_format($chosen['distance'], 1, '.', ''),
                    'allowed' => number_format($chosen['allowed'], 1, '.', ''),
                ]),
            'work_site_id' => $matched['id'] ?? null,
            'work_site_name' => $matched['name'] ?? null,
            'nearest_site_id' => $nearest['id'] ?? null,
            'nearest_site_name' => $nearest['name'] ?? null,
        ];
    }

    public function allowedMeters(Institution $institution, ?float $accuracy): float
    {
        return $this->allowedForRadius((int) ($institution->radius_meters ?? 0), $accuracy);
    }

    public function allowedForRadius(int $radiusMeters, ?float $accuracy): float
    {
        $tolerance = min(max($accuracy ?? 0.0, 0.0), self::MAX_ACCURACY_TOLERANCE_METERS);

        return (float) $radiusMeters + $tolerance;
    }

    /**
     * @return list<array{id: ?int, name: ?string, latitude: float, longitude: float, radius: int}>
     */
    private function candidateSites(Institution $institution): array
    {
        $hasConfiguredSites = $institution->workSites()->exists();

        if ($hasConfiguredSites) {
            return $institution->activeWorkSites()
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->orderBy('id')
                ->get()
                ->map(fn ($site): array => [
                    'id' => (int) $site->getKey(),
                    'name' => (string) $site->name,
                    'latitude' => (float) $site->latitude,
                    'longitude' => (float) $site->longitude,
                    'radius' => (int) ($site->radius_meters ?? 15),
                ])
                ->values()
                ->all();
        }

        if (! $institution->hasLocation()) {
            return [];
        }

        return [[
            'id' => null,
            'name' => null,
            'latitude' => (float) $institution->latitude,
            'longitude' => (float) $institution->longitude,
            'radius' => (int) ($institution->radius_meters ?? 15),
        ]];
    }

    /**
     * @param  list<array{id: ?int, name: ?string, latitude: float, longitude: float, radius: int}>  $candidates
     * @return array{
     *     matched: ?array{id: ?int, name: ?string, distance: float, allowed: float, radius: int},
     *     nearest: array{id: ?int, name: ?string, distance: float, allowed: float, radius: int}
     * }
     */
    private function resolvePosition(array $candidates, float $latitude, float $longitude, ?float $accuracy): array
    {
        $nearest = null;
        $matched = null;

        foreach ($candidates as $candidate) {
            $distance = (float) GeoDistance::meters(
                $candidate['latitude'],
                $candidate['longitude'],
                $latitude,
                $longitude,
            );
            $allowed = $this->allowedForRadius($candidate['radius'], $accuracy);
            $entry = [
                'id' => $candidate['id'],
                'name' => $candidate['name'],
                'distance' => $distance,
                'allowed' => $allowed,
                'radius' => $candidate['radius'],
            ];

            if ($nearest === null || $distance < $nearest['distance']) {
                $nearest = $entry;
            }

            if ($distance <= $allowed && ($matched === null || $distance < $matched['distance'])) {
                $matched = $entry;
            }
        }

        return [
            'matched' => $matched,
            'nearest' => $nearest,
        ];
    }
}
