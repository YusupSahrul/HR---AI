<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PenjualanPusatAccessTest extends TestCase
{
    public function test_sales_page_has_no_route_access_control_middleware(): void
    {
        $middleware = Route::getRoutes()
            ->getByName('admin_pusat.penjualan')
            ->middleware();

        $this->assertSame(['web'], $middleware);
    }

    public function test_sales_page_has_no_mutation_routes(): void
    {
        $methods = Route::getRoutes()
            ->getByName('admin_pusat.penjualan')
            ->methods();

        $this->assertSame(['GET', 'HEAD'], $methods);
    }
}
