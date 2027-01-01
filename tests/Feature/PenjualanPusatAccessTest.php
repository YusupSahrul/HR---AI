<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PenjualanPusatAccessTest extends TestCase
{
    public function test_sales_page_requires_the_direksi_role(): void
    {
        $middleware = Route::getRoutes()
            ->getByName('admin_pusat.penjualan')
            ->gatherMiddleware();

        $this->assertContains('auth', $middleware);
        $this->assertContains('role:Direksi,HR Pusat', $middleware);
        $this->assertContains('role:Direksi', $middleware);
    }

    public function test_sales_page_has_no_mutation_routes(): void
    {
        $methods = Route::getRoutes()
            ->getByName('admin_pusat.penjualan')
            ->methods();

        $this->assertSame(['GET', 'HEAD'], $methods);
    }
}
