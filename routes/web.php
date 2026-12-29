<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AiWidgetController;
use App\Http\Controllers\KaryawanController; // Wajib ditambahkan agar tidak error
use App\Http\Controllers\PresensiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MasukanController;
use App\Http\Controllers\AdminCabangController;
use App\Http\Controllers\PenjualanPusatController;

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

Route::get('/admin_pusat', [DashboardController::class, 'index'])
    ->name('admin_pusat.dashboard');

Route::prefix('karyawan')->name('karyawan.portal.')->group(function () {
    Route::get('/', function () {
        return view('karyawan.pages.dashboard');
    })->name('dashboard');

    Route::get('/gaji', function () {
        return view('karyawan.pages.gaji');
    })->name('gaji');

    Route::get('/presensi', function () {
        return view('karyawan.pages.presensi');
    })->name('presensi');

    Route::get('/penjualan', function () {
        return view('karyawan.pages.penjualan');
    })->name('penjualan');

    Route::get('/penilaian-kinerja', function () {
        return view('karyawan.pages.penilaian-kinerja');
    })->name('penilaian-kinerja');

    Route::get('/masukan', function () {
        return view('karyawan.pages.masukan');
    })->name('masukan');
});

Route::get('/masukan_cabang', [MasukanController::class, 'index'])
    ->name('admin_cabang.masukan');

Route::post('/masukan_cabang', [MasukanController::class, 'store'])
    ->name('admin_cabang.masukan.store');

Route::patch('/masukan_cabang/{id}/selesai', [MasukanController::class, 'markAsSelesai'])
    ->name('masukan.selesai');

Route::get('/admin_cabang', [AdminCabangController::class, 'index'])
    ->name('admin-cabang.dashboard');

Route::get('/gaji_pusat', function () {
    return view('admin_pusat.pages.gaji');
});

Route::get('/masukan_pusat', function () {
    return view('admin_pusat.pages.masukan');
});

Route::get('/cabang_pusat', function () {
    return view('admin_pusat.pages.cabang');
});

Route::get('/absensi_pusat', [PresensiController::class, 'index'])
    ->name('absensi.index');

Route::post('/absensi_pusat/pengaturan/{kantor}', [PresensiController::class, 'storePengaturan'])
    ->name('absensi.settings.store');

Route::put('/absensi_pusat/pengaturan/{kantor}', [PresensiController::class, 'updatePengaturan'])
    ->name('absensi.settings.update');

Route::delete('/absensi_pusat/pengaturan/{kantor}', [PresensiController::class, 'destroyPengaturan'])
    ->name('absensi.settings.destroy');

Route::put('/absensi_pusat/lokasi/{kantor}', [PresensiController::class, 'updateLokasi'])
    ->name('absensi.location.update');

Route::get('/penjualan_pusat', [PenjualanPusatController::class, 'index'])
    ->name('admin_pusat.penjualan');

Route::get('/penilaian_pusat', function () {
    return view('admin_pusat.pages.penilaian');
});

Route::post('/logout', function (Request $request) {
    Auth::logout();

    // Menghapus session agar aman
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    // Arahkan kembali ke halaman login
    return redirect('/login');
})->name('logout');

// 1. Untuk menampilkan halaman/form login (menggunakan GET)
Route::get('/login', function () {
    return view('auth.login');
})->name('login');

// 2. Untuk memproses data ketika form login disubmit (menggunakan POST)
Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (Auth::attempt($credentials)) {
        $request->session()->regenerate();
        return redirect()->intended('/admin_pusat');
    }

    return back()->withErrors([
        'email' => 'Email atau password salah.',
    ]);
});

Route::get('ambilfile', [AiWidgetController::class, 'ambilFile']);
Route::post('kirim-pesan', [AiWidgetController::class, 'kirimPesan']);

// Route untuk CRUD karyawan pada admin pusat
Route::get('/karyawan_pusat', [
    KaryawanController::class,
    'index'
])->name('karyawan.index');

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

Route::get('/admin_cabang', function () {
    return view('admin_cabang.pages.dashboard-cabang');
})->name('admin_cabang.dashboard');

Route::get('/karyawan_cabang', function () {
    return view('admin_cabang.pages.karyawan-cabang');
})->name('admin_cabang.karyawan');

Route::get('/gaji_cabang', function () {
    return view('admin_cabang.pages.gaji-cabang');
})->name('admin_cabang.gaji');

Route::get('/absensi_cabang', function () {
    return view('admin_cabang.pages.absensi-cabang');
})->name('admin_cabang.absensi');

Route::get('/penjualan_cabang', function () {
    return view('admin_cabang.pages.penjualan-cabang');
})->name('admin_cabang.penjualan');

Route::get('/penilaian_cabang', function () {
    return view('admin_cabang.pages.penilaian-cabang');
})->name('admin_cabang.penilaian');