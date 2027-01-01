<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class EmployeePortalRolesTest extends TestCase
{
    public function test_hr_and_sales_admin_roles_can_open_the_employee_portal(): void
    {
        foreach ([
            User::ROLE_HR_PUSAT,
            User::ROLE_HR_CABANG,
            User::ROLE_ADMIN_PENJUALAN,
            User::ROLE_KARYAWAN_SALES,
            User::ROLE_KARYAWAN_UMUM,
        ] as $role) {
            $user = new User();
            $user->forceFill(['role' => $role]);

            $this->actingAs($user)
                ->get(route('karyawan.portal.dashboard'))
                ->assertOk();
        }
    }

    public function test_directors_do_not_receive_employee_portal_access(): void
    {
        $user = new User();
        $user->forceFill(['role' => User::ROLE_DIREKSI]);

        $this->actingAs($user)
            ->get(route('karyawan.portal.dashboard'))
            ->assertForbidden();
    }

    public function test_employee_portal_link_is_rendered_in_the_matching_admin_sidebars(): void
    {
        $hrPusat = new User();
        $hrPusat->forceFill(['role' => User::ROLE_HR_PUSAT]);
        $this->actingAs($hrPusat);
        $centralSidebar = view('admin_pusat.include.sidebar')->render();
        $this->assertStringContainsString('Masuk Sebagai Karyawan', $centralSidebar);

        $direksi = new User();
        $direksi->forceFill(['role' => User::ROLE_DIREKSI]);
        $this->actingAs($direksi);
        $centralSidebar = view('admin_pusat.include.sidebar')->render();
        $this->assertStringNotContainsString('Masuk Sebagai Karyawan', $centralSidebar);

        foreach ([User::ROLE_HR_CABANG, User::ROLE_ADMIN_PENJUALAN] as $role) {
            $user = new User();
            $user->forceFill(['role' => $role]);
            $this->actingAs($user);

            $sidebar = view('admin_cabang.include.sidebar')->render();
            $this->assertStringContainsString('Masuk Sebagai Karyawan', $sidebar);
        }
    }
}
