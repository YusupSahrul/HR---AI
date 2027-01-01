<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class KaryawanMasukanAccessTest extends TestCase
{
    public function test_guests_cannot_read_or_submit_employee_feedback(): void
    {
        $this->getJson(route('karyawan.portal.masukan'))
            ->assertUnauthorized();

        $this->postJson(route('karyawan.portal.masukan.store'), [])
            ->assertUnauthorized();
    }

    public function test_employee_feedback_requires_a_linked_employee_record(): void
    {
        $user = new User();
        $user->forceFill(['role' => User::ROLE_KARYAWAN_UMUM]);

        $this->actingAs($user)
            ->get(route('karyawan.portal.masukan'))
            ->assertForbidden();
    }
}
