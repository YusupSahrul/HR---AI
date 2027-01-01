<?php

namespace Tests\Unit;

use App\Support\AttendanceWindow;
use PHPUnit\Framework\TestCase;

class AttendanceWindowTest extends TestCase
{
    public function test_configured_window_includes_its_start_and_end_times(): void
    {
        $this->assertTrue(AttendanceWindow::isOpen('08:00', '09:00', '08:00:00'));
        $this->assertTrue(AttendanceWindow::isOpen('08:00', '09:00', '09:00:00'));
        $this->assertTrue(AttendanceWindow::isOpen('08:00', '09:00', '08:30:00'));
    }

    public function test_configured_window_rejects_times_outside_its_bounds(): void
    {
        $this->assertFalse(AttendanceWindow::isOpen('08:00', '09:00', '07:59:59'));
        $this->assertFalse(AttendanceWindow::isOpen('08:00', '09:00', '09:00:01'));
    }

    public function test_missing_window_preserves_legacy_access_but_partial_window_is_closed(): void
    {
        $this->assertTrue(AttendanceWindow::isOpen(null, null, '23:59:59'));
        $this->assertFalse(AttendanceWindow::isOpen('08:00', null, '08:30:00'));
        $this->assertFalse(AttendanceWindow::isOpen(null, '09:00', '08:30:00'));
    }
}
