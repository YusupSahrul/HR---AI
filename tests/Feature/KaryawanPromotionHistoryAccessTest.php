<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class KaryawanPromotionHistoryAccessTest extends TestCase
{
    public function test_employee_management_routes_require_authentication_and_role_access(): void
    {
        $routes = app('router')->getRoutes();

        foreach ([
            'karyawan.index',
            'karyawan.foto',
            'karyawan.histori-promosi',
        ] as $routeName) {
            $route = $routes->getByName($routeName);
            $this->assertNotNull($route);
            $middleware = $route->gatherMiddleware();
            $this->assertContains('auth', $middleware);
            $this->assertContains('role:Direksi,HR Pusat', $middleware);
        }

        foreach ([
            'karyawan.store',
            'karyawan.edit',
            'karyawan.update',
            'karyawan.destroy',
        ] as $routeName) {
            $route = $routes->getByName($routeName);
            $this->assertNotNull($route);
            $middleware = $route->gatherMiddleware();
            $this->assertContains('auth', $middleware);
            $this->assertContains('role:HR Pusat', $middleware);
        }
    }

    public function test_special_admin_pages_have_role_restrictions(): void
    {
        $routes = app('router')->getRoutes();

        $this->assertRouteHasRole($routes->getByName('admin_cabang.penjualan'), 'role:Admin Penjualan');
        $this->assertRouteHasRole($routes->getByName('admin_pusat.penjualan'), 'role:Direksi');
        $this->assertRouteHasRole($routes->getByName('karyawan.portal.penjualan'), 'role:Karyawan Sales');
        $this->assertRouteHasRole($routes->getByName('admin_pusat.cabang.index'), 'role:Direksi');
        $this->assertRouteHasRole($routes->getByName('admin_pusat.cabang.store'), 'role:Direksi');
        $this->assertRouteHasRole($routes->getByName('admin_pusat.cabang.update'), 'role:Direksi');
        $this->assertRouteHasRole($routes->getByName('admin_pusat.cabang.destroy'), 'role:Direksi');
        $this->assertRouteHasRole($routes->getByName('admin_cabang.dashboard'), 'role:HR Cabang');
        $this->assertRouteHasRole($routes->getByName('absensi.settings.update'), 'role:HR Pusat');
        $this->assertRouteHasRole($routes->getByName('absensi.settings.destroy'), 'role:HR Pusat');
    }

    public function test_roles_are_denied_pages_outside_their_access_matrix(): void
    {
        $this->actingAs($this->userWithRole(User::ROLE_HR_CABANG))
            ->get('/penjualan_cabang')
            ->assertForbidden();

        $this->actingAs($this->userWithRole(User::ROLE_ADMIN_PENJUALAN))
            ->get('/admin_cabang')
            ->assertForbidden();

        $this->actingAs($this->userWithRole(User::ROLE_KARYAWAN_UMUM))
            ->get('/karyawan/penjualan')
            ->assertForbidden();

        $this->actingAs($this->userWithRole(User::ROLE_HR_PUSAT))
            ->get('/cabang_pusat')
            ->assertForbidden();

        $this->actingAs($this->userWithRole(User::ROLE_HR_PUSAT))
            ->post('/cabang_pusat')
            ->assertForbidden();

        $this->actingAs($this->userWithRole(User::ROLE_DIREKSI))
            ->post('/karyawan_pusat')
            ->assertForbidden();
    }

    private function userWithRole(string $role): User
    {
        $user = new User();
        $user->forceFill(['role' => $role]);

        return $user;
    }

    private function assertRouteHasRole($route, string $role): void
    {
        $this->assertNotNull($route);
        $middleware = $route->gatherMiddleware();
        $this->assertContains('auth', $middleware);
        $this->assertContains($role, $middleware);
    }
}
