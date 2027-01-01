<?php

namespace App\Support;

final class Geofence
{
    public const MAX_GPS_TOLERANCE_METERS = 100;

    public static function contains(
        float $officeLatitude,
        float $officeLongitude,
        float $latitude,
        float $longitude,
        float $radius,
        float $accuracy
    ): bool {
        $distance = self::distanceInMeters(
            $officeLatitude,
            $officeLongitude,
            $latitude,
            $longitude
        );

        return $distance <= $radius + min($accuracy, self::MAX_GPS_TOLERANCE_METERS);
    }

    private static function distanceInMeters(
        float $latitudeA,
        float $longitudeA,
        float $latitudeB,
        float $longitudeB
    ): float {
        $earthRadius = 6371000;
        $latitudeDelta = deg2rad($latitudeB - $latitudeA);
        $longitudeDelta = deg2rad($longitudeB - $longitudeA);
        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitudeA)) * cos(deg2rad($latitudeB))
            * sin($longitudeDelta / 2) ** 2;

        return 2 * $earthRadius * atan2(sqrt($a), sqrt(max(0, 1 - $a)));
    }
}
