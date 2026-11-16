<?php

namespace Tests\Unit;

use App\Models\Karyawan;
use Carbon\Carbon;
use Tests\TestCase;

class KaryawanTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_hide_action_is_disabled_before_january_first(): void
    {
        Carbon::setTestNow('2026-12-31 23:59:59');
        $karyawan = new Karyawan();

        $this->assertFalse($karyawan->canBeHiddenFromEmployeeList());
    }

    public function test_hide_action_is_enabled_on_january_first_regardless_of_hire_year(): void
    {
        Carbon::setTestNow('2027-01-01 00:00:00');
        $karyawan = new Karyawan(['tanggal_gabung' => '2026-12-31']);

        $this->assertTrue($karyawan->canBeHiddenFromEmployeeList());

        Carbon::setTestNow('2027-01-02 00:00:00');
        $this->assertFalse($karyawan->canBeHiddenFromEmployeeList());
    }
}
