<?php

namespace Tests\Unit;

use App\Models\Lokasi;
use PHPUnit\Framework\TestCase;

class LokasiTest extends TestCase
{
    public function test_it_reads_swapped_coordinates_in_the_correct_order(): void
    {
        $lokasi = new Lokasi([
            'latitude' => 108.22708837,
            'longitude' => -7.32781317,
        ]);

        $this->assertEquals(-7.32781317, $lokasi->presensi_latitude);
        $this->assertEquals(108.22708837, $lokasi->presensi_longitude);
    }

    public function test_it_keeps_coordinates_that_are_already_in_the_correct_order(): void
    {
        $lokasi = new Lokasi([
            'latitude' => -6.2,
            'longitude' => 106.8,
        ]);

        $this->assertEquals(-6.2, $lokasi->presensi_latitude);
        $this->assertEquals(106.8, $lokasi->presensi_longitude);
    }
}
