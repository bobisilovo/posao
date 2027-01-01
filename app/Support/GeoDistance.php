<?php

namespace App\Support;

class GeoDistance
{
    public const float EARTH_RADIUS_METERS = 6371000.0;

    /**
     * Distance in meters between two WGS84 coordinates using the haversine formula.
     */
    public static function meters(float $latitudeA, float $longitudeA, float $latitudeB, float $longitudeB): float
    {
        $latitudeDelta = deg2rad($latitudeB - $latitudeA);
        $longitudeDelta = deg2rad($longitudeB - $longitudeA);

        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitudeA)) * cos(deg2rad($latitudeB)) * sin($longitudeDelta / 2) ** 2;

        return self::EARTH_RADIUS_METERS * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Format a distance for display rounded to one decimal place.
     */
    public static function format(float $meters): string
    {
        return number_format($meters, 1, '.', '').' m';
    }
}
