<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AiWidgetController;
use App\Http\Controllers\KaryawanController; // Wajib ditambahkan agar tidak error
use App\Http\Controllers\KaryawanMasukanController;
use App\Models\User;
use App\Http\Controllers\PresensiController;
use App\Http\Controllers\KaryawanPresensiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MasukanController;
use App\Http\Controllers\GajiCabangController;
use App\Http\Controllers\PenjualanPusatController;
use App\Http\Controllers\AdminCabangController;
use App\Http\Controllers\CabangController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('landingpage');
});

Route::middleware(['auth', 'role:Direksi,HR Pusat'])->group(function () {
    Route::get('/admin_pusat', [DashboardController::class, 'index'])
        ->name('admin_pusat.dashboard');

    Route::get('/gaji_pusat', function () {
        return view('admin_pusat.pages.gaji');
    });

    Route::get('/masukan_pusat', function () {
        return view('admin_pusat.pages.masukan');
    });

    Route::get('/absensi_pusat', [PresensiController::class, 'index'])
        ->name('absensi.index');

    Route::get('/penilaian_pusat', function () {
        return view('admin_pusat.pages.penilaian');
    });

    Route::get('/karyawan_pusat', [
        KaryawanController::class,
        'index'
    ])->name('karyawan.index');

    Route::get('/karyawan_pusat/{karyawan}/foto', [
        KaryawanController::class,
        'foto'
    ])->name('karyawan.foto');

    Route::get('/karyawan_pusat/{karyawan}/histori-promosi', [
        KaryawanController::class,
        'historiPromosi'
    ])->name('karyawan.histori-promosi');

    Route::get('/penjualan_pusat', [PenjualanPusatController::class, 'index'])
        ->middleware('role:Direksi')
        ->name('admin_pusat.penjualan');
});

Route::middleware(['auth', 'role:Direksi'])
    ->prefix('cabang_pusat')
    ->name('admin_pusat.cabang.')
    ->group(function () {
        Route::get('/', [CabangController::class, 'index'])->name('index');
        Route::post('/', [CabangController::class, 'store'])->name('store');
        Route::put('/{kantor}', [CabangController::class, 'update'])->name('update');
        Route::delete('/{kantor}', [CabangController::class, 'destroy'])->name('destroy');
    });

Route::middleware(['auth', 'role:HR Pusat'])->group(function () {
    Route::put('/absensi_pusat/pengaturan-waktu', [PresensiController::class, 'updatePengaturan'])
        ->name('absensi.settings.update');
    Route::delete('/absensi_pusat/pengaturan-waktu', [PresensiController::class, 'destroyPengaturan'])
        ->name('absensi.settings.destroy');

    Route::post('/karyawan_pusat', [
        KaryawanController::class,
        'store'
    ])->name('karyawan.store');

    Route::get('/karyawan_pusat/{karyawan}/edit', [
        KaryawanController::class,
        'edit'
    ])->name('karyawan.edit');

    Route::put('/karyawan_pusat/{karyawan}', [
        KaryawanController::class,
        'update'
    ])->name('karyawan.update');

    Route::delete('/karyawan_pusat/{karyawan}', [
        KaryawanController::class,
        'destroy'
    ])->name('karyawan.destroy');
});

Route::middleware(['auth', 'role:HR Cabang'])->group(function () {
    Route::get('/masukan_cabang', [MasukanController::class, 'index'])
        ->name('admin_cabang.masukan');

    Route::post('/masukan_cabang', [MasukanController::class, 'store'])
        ->name('admin_cabang.masukan.store');

    Route::patch('/masukan_cabang/{id}/selesai', [MasukanController::class, 'markAsSelesai'])
        ->name('masukan.selesai');

    Route::get('/admin_cabang', [AdminCabangController::class, 'index'])
        ->name('admin_cabang.dashboard');

    Route::get('/karyawan_cabang', function () {
        return view('admin_cabang.pages.karyawan-cabang');
    })->name('admin_cabang.karyawan');

    Route::get('/gaji_cabang', [GajiCabangController::class, 'index'])
        ->name('admin_cabang.gaji');

    Route::post('/gaji_cabang', [GajiCabangController::class, 'store'])
        ->name('admin_cabang.gaji.store');

    Route::put('/gaji_cabang/{idGaji}', [GajiCabangController::class, 'update'])
        ->name('admin_cabang.gaji.update');

    Route::delete('/gaji_cabang/{idGaji}', [GajiCabangController::class, 'destroy'])
        ->name('admin_cabang.gaji.destroy');

    Route::get('/absensi_cabang', function () {
        return view('admin_cabang.pages.absensi-cabang');
    })->name('admin_cabang.absensi');

    Route::get('/penilaian_cabang', function () {
        return view('admin_cabang.pages.penilaian-cabang');
    })->name('admin_cabang.penilaian');
});

Route::middleware(['auth', 'role:Admin Penjualan'])
    ->get('/penjualan_cabang', function () {
        return view('admin_cabang.pages.penjualan-cabang');
    })->name('admin_cabang.penjualan');

Route::middleware(['auth', 'role:Karyawan Sales,Karyawan Umum,HR Pusat,HR Cabang,Admin Penjualan'])
    ->prefix('karyawan')
    ->name('karyawan.portal.')
    ->group(function () {
        Route::get('/', function () {
            return view('karyawan.pages.dashboard');
        })->name('dashboard');

        Route::get('/gaji', function () {
            return view('karyawan.pages.gaji');
        })->name('gaji');

        Route::get('/presensi', [KaryawanPresensiController::class, 'index'])
            ->name('presensi');
        Route::post('/presensi/wajah', [KaryawanPresensiController::class, 'enrollFace'])
            ->middleware('throttle:10,1')
            ->name('presensi.face.store');
        Route::post('/presensi', [KaryawanPresensiController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('presensi.store');

        Route::get('/penjualan', function () {
            return view('karyawan.pages.penjualan');
        })->middleware('role:Karyawan Sales')->name('penjualan');

        Route::get('/penilaian-kinerja', function () {
            return view('karyawan.pages.penilaian-kinerja');
        })->name('penilaian-kinerja');

        Route::get('/masukan', [KaryawanMasukanController::class, 'index'])
            ->name('masukan');
        Route::post('/masukan', [KaryawanMasukanController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('masukan.store');
    });

Route::post('/logout', function (Request $request) {
    Auth::logout();

    // Menghapus session agar aman
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    // Arahkan kembali ke halaman login
    return redirect('/login');
})->middleware('auth')->name('logout');

// 1. Untuk menampilkan halaman/form login (menggunakan GET)
Route::get('/login', function () {
    return view('auth.login');
})->name('login');

// 2. Untuk memproses data ketika form login disubmit (menggunakan POST)
Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'username' => ['required', 'string'],
        'password' => ['required'],
    ]);

    if (Auth::attempt($credentials, $request->boolean('remember'))) {
        $user = Auth::user();

        if ($user instanceof User && $user->isResignedEmployee()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'username' => 'Akun tidak dapat digunakan karena status karyawan sudah resign.',
            ])->onlyInput('username');
        }

        $request->session()->regenerate();
        $route = match ($user instanceof User ? $user->role : null) {
            User::ROLE_DIREKSI, User::ROLE_HR_PUSAT => 'admin_pusat.dashboard',
            User::ROLE_HR_CABANG => 'admin_cabang.dashboard',
            User::ROLE_ADMIN_PENJUALAN => 'admin_cabang.penjualan',
            User::ROLE_KARYAWAN_SALES, User::ROLE_KARYAWAN_UMUM => 'karyawan.portal.dashboard',
            default => null,
        };

        if ($route === null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'username' => 'Role akun belum ditetapkan. Hubungi administrator.',
            ])->onlyInput('username');
        }

        return redirect()->route($route);
    }

    return back()->withErrors([
        'username' => 'Username atau password salah.',
    ])->onlyInput('username');
});

Route::get('ambilfile', [AiWidgetController::class, 'ambilFile']);
Route::post('kirim-pesan', [AiWidgetController::class, 'kirimPesan']);
