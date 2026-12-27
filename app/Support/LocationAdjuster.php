<?php

namespace App\Support;

class LocationAdjuster
{
    public const int METERS_PER_STREET = 80;

    public const int METERS_PER_NUMBER = 8;

    public const int MAX_STREET_OFFSET = 2;

    public const int MAX_NUMBER_OFFSET = 10;

    /**
     * Shift a detected coordinate by approximate street and house-number offsets.
     *
     * Street offsets move along the latitude axis and house-number offsets move
     * along the longitude axis. The values are approximations intended to help
     * an employee correct an indoor GPS reading by a street or a few numbers.
     *
     * @return array{latitude: float, longitude: float}
     */
    public static function adjust(float $latitude, float $longitude, int $streetOffset, int $numberOffset): array
    {
        $metersPerDegreeLatitude = 111_320;
        $longitudeScale = max(cos(deg2rad($latitude)), 0.000001);

        $adjustedLatitude = $latitude + (($streetOffset * self::METERS_PER_STREET) / $metersPerDegreeLatitude);
        $adjustedLongitude = $longitude + (($numberOffset * self::METERS_PER_NUMBER) / ($metersPerDegreeLatitude * $longitudeScale));

        return [
            'latitude' => round(min(90, max(-90, $adjustedLatitude)), 7),
            'longitude' => round($adjustedLongitude, 7),
        ];
    }
}
