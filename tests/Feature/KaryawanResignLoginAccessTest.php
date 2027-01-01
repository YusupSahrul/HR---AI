<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class KaryawanResignLoginAccessTest extends TestCase
{
    public function test_resigned_employee_is_rejected_during_login(): void
    {
        $user = $this->resignedEmployeeUser();

        Auth::shouldReceive('attempt')
            ->once()
            ->andReturnTrue();
        Auth::shouldReceive('user')
            ->once()
            ->andReturn($user);
        Auth::shouldReceive('logout')
            ->once();

        $this->from(route('login'))
            ->post('/login', [
                'username' => 'resigned-user',
                'password' => 'valid-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');
    }

    public function test_resigned_employee_with_an_existing_session_is_logged_out(): void
    {
        $this->actingAs($this->resignedEmployeeUser())
            ->get('/karyawan')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');
    }

    private function resignedEmployeeUser(): User
    {
        $user = new User();
        $user->forceFill([
            'id_karyawan' => 999,
            'role' => User::ROLE_KARYAWAN_UMUM,
        ]);
        $user->setRelation('karyawan', new Karyawan(['status_kerja' => 'Resign']));

        return $user;
    }
}
