<?php

namespace App\Support;

use App\Models\Location;

class GeofenceService
{
    const EARTH_RADIUS_METERS = 6371000;

    /**
     * Cek apakah titik (lat,lng) berada dalam radius ATAU polygon salah satu
     * lokasi yang diberikan. PRD §8.3 poin 4.
     *
     * @param  iterable<Location>  $allowedLocations
     */
    public function isWithinAnyLocation(float $lat, float $lng, iterable $allowedLocations): array
    {
        foreach ($allowedLocations as $location) {
            if ($this->isWithinRadius($lat, $lng, $location) || $this->isWithinPolygon($lat, $lng, $location)) {
                return ['valid' => true, 'location_id' => $location->id];
            }
        }

        return ['valid' => false, 'location_id' => null];
    }

    private function isWithinRadius(float $lat, float $lng, Location $location): bool
    {
        $distance = $this->haversineDistance($lat, $lng, (float) $location->latitude, (float) $location->longitude);

        return $distance <= $location->radius_meters;
    }

    private function haversineDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $latDelta = deg2rad($lat2 - $lat1);
        $lngDelta = deg2rad($lng2 - $lng1);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lngDelta / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return self::EARTH_RADIUS_METERS * $c;
    }

    private function isWithinPolygon(float $lat, float $lng, Location $location): bool
    {
        $polygon = $location->polygon_geojson;

        if (empty($polygon) || ! isset($polygon['coordinates'][0])) {
            return false;
        }

        $vertices = $polygon['coordinates'][0]; // [[lng, lat], [lng, lat], ...] format GeoJSON
        $inside = false;
        $count = count($vertices);

        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            $xi = $vertices[$i][0];
            $yi = $vertices[$i][1];
            $xj = $vertices[$j][0];
            $yj = $vertices[$j][1];

            $intersect = (($yi > $lat) !== ($yj > $lat))
                && ($lng < ($xj - $xi) * ($lat - $yi) / ($yj - $yi) + $xi);

            if ($intersect) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }
}