<?php

namespace Tests\Feature;

use Tests\TestCase;

class KaryawanPresensiAccessTest extends TestCase
{
    public function test_guest_is_redirected_from_the_attendance_page(): void
    {
        $this->get(route('karyawan.portal.presensi'))
            ->assertRedirect(route('login'));
    }

    public function test_guest_cannot_enroll_a_face_or_record_attendance(): void
    {
        $this->postJson(route('karyawan.portal.presensi.face.store'), ['descriptor' => []])
            ->assertUnauthorized();

        $this->postJson(route('karyawan.portal.presensi.store'), ['aksi' => 'masuk'])
            ->assertUnauthorized();
    }
}
