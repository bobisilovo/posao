<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleMapsService
{
    private const string BASE_URL = 'https://maps.googleapis.com/maps/api/geocode/json';

    public function isConfigured(): bool
    {
        return filled(config('services.google_maps.key'));
    }

    public function browserKey(): ?string
    {
        $key = config('services.google_maps.browser_key') ?: config('services.google_maps.key');

        return filled($key) ? (string) $key : null;
    }

    /**
     * Resolve a coordinate into a street address using Google Geocoding API.
     *
     * @return array{address: string, place_id: ?string}|null
     */
    public function reverseGeocode(float $latitude, float $longitude, ?string $locale = null): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $results = $this->request([
            'latlng' => number_format($latitude, 7, '.', '').','.number_format($longitude, 7, '.', ''),
            'language' => $this->languageCode($locale),
        ]);

        $first = $results[0] ?? null;

        if (! is_array($first) || ! is_string($first['formatted_address'] ?? null)) {
            return null;
        }

        return [
            'address' => $first['formatted_address'],
            'place_id' => is_string($first['place_id'] ?? null) ? $first['place_id'] : null,
        ];
    }

    /**
     * Resolve an address into coordinates using Google Geocoding API.
     *
     * @return array{address: string, latitude: float, longitude: float, place_id: ?string}|null
     */
    public function geocodeAddress(
        string $address,
        ?float $nearLatitude = null,
        ?float $nearLongitude = null,
        ?string $locale = null,
    ): ?array {
        if (! $this->isConfigured() || trim($address) === '') {
            return null;
        }

        $params = [
            'address' => trim($address),
            'language' => $this->languageCode($locale),
        ];

        if ($nearLatitude !== null && $nearLongitude !== null) {
            $delta = 0.01;
            $params['bounds'] = implode('|', [
                number_format($nearLatitude - $delta, 7, '.', '').','.number_format($nearLongitude - $delta, 7, '.', ''),
                number_format($nearLatitude + $delta, 7, '.', '').','.number_format($nearLongitude + $delta, 7, '.', ''),
            ]);
        }

        $results = $this->request($params);

        foreach ($results as $result) {
            $location = $result['geometry']['location'] ?? null;

            if (! is_array($location) || ! isset($location['lat'], $location['lng'])) {
                continue;
            }

            if (! is_string($result['formatted_address'] ?? null)) {
                continue;
            }

            return [
                'address' => $result['formatted_address'],
                'latitude' => (float) $location['lat'],
                'longitude' => (float) $location['lng'],
                'place_id' => is_string($result['place_id'] ?? null) ? $result['place_id'] : null,
            ];
        }

        return null;
    }

    /**
     * @param  array<string, string>  $params
     * @return list<array<string, mixed>>
     */
    private function request(array $params): array
    {
        $key = config('services.google_maps.key');

        if (! filled($key)) {
            return [];
        }

        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->get(self::BASE_URL, [...$params, 'key' => (string) $key]);
        } catch (\Throwable $exception) {
            Log::warning('Google Geocoding request failed.', ['message' => $exception->getMessage()]);

            return [];
        }

        if (! $response->successful()) {
            Log::warning('Google Geocoding returned an HTTP error.', ['status' => $response->status()]);

            return [];
        }

        $payload = $response->json();
        $status = is_array($payload) ? ($payload['status'] ?? null) : null;

        if ($status !== 'OK') {
            if (! in_array($status, ['ZERO_RESULTS', null], true)) {
                Log::warning('Google Geocoding returned a non-OK status.', [
                    'status' => $status,
                    'error_message' => is_array($payload) ? ($payload['error_message'] ?? null) : null,
                ]);
            }

            return [];
        }

        $results = $payload['results'] ?? [];

        return is_array($results) ? array_values(array_filter($results, 'is_array')) : [];
    }

    private function languageCode(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return match (true) {
            str_starts_with($locale, 'sr') => 'sr',
            str_starts_with($locale, 'de') => 'de',
            str_starts_with($locale, 'pt') => 'pt',
            str_starts_with($locale, 'fr') => 'fr',
            default => 'en',
        };
    }
}
