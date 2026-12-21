<?php

namespace App\Services;

use App\Models\Complaint;

class DuplicateComplaintService
{
    public const RADIUS_METERS = 100.0;
    public const WINDOW_HOURS = 48;

    /**
     * Find an active (unresolved) complaint of the same category lodged within
     * the last 48 hours and within 100 meters of the given coordinates.
     *
     * @return array{master: Complaint, distance_meters: float}|null
     */
    public function findNearbyDuplicate(
        float $latitude,
        float $longitude,
        int $categoryId,
        ?int $excludeComplaintId = null
    ): ?array {
        $cutoff = now()->subHours(self::WINDOW_HOURS);

        // Bounding box (~220m margin) to narrow SQL candidates before exact Haversine check
        $latDelta = 0.002;
        $lngDelta = 0.0025;

        $candidates = Complaint::with(['category', 'authority', 'parentComplaint.category', 'parentComplaint.authority'])
            ->where('category_id', $categoryId)
            ->where('status', '!=', Complaint::STATUS_RESOLVED)
            ->where('created_at', '>=', $cutoff)
            ->whereBetween('latitude', [$latitude - $latDelta, $latitude + $latDelta])
            ->whereBetween('longitude', [$longitude - $lngDelta, $longitude + $lngDelta])
            ->when($excludeComplaintId, fn ($q) => $q->where('id', '!=', $excludeComplaintId))
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $closestMatch = null;
        $closestDistance = null;

        foreach ($candidates as $candidate) {
            $distance = $this->haversineMeters(
                $latitude,
                $longitude,
                (float) $candidate->latitude,
                (float) $candidate->longitude
            );

            if ($distance <= self::RADIUS_METERS && ($closestDistance === null || $distance < $closestDistance)) {
                $master = ($candidate->parentComplaint && $candidate->parentComplaint->status !== Complaint::STATUS_RESOLVED)
                    ? $candidate->parentComplaint
                    : $candidate;

                $closestMatch = $master;
                $closestDistance = round($distance, 1);
            }
        }

        if (! $closestMatch) {
            return null;
        }

        return [
            'master' => $closestMatch,
            'distance_meters' => $closestDistance,
        ];
    }

    /**
     * Calculate exact surface distance in meters between two WGS84 coordinates.
     */
    public function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusMeters = 6371000.0;

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a)));

        return $earthRadiusMeters * $c;
    }
}
