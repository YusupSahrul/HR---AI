<?php

namespace Tests\Unit;

use App\Support\Geofence;
use PHPUnit\Framework\TestCase;

class GeofenceTest extends TestCase
{
    public function test_it_accepts_a_location_inside_the_accuracy_tolerance(): void
    {
        $this->assertTrue(Geofence::contains(0, 0, 0.001, 0, 50, 70));
    }

    public function test_it_caps_the_gps_tolerance_for_locations_outside_the_area(): void
    {
        $this->assertFalse(Geofence::contains(0, 0, 0.002, 0, 50, 1000));
    }
}
