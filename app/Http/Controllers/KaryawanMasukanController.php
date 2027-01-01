<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KaryawanMasukanController extends Controller
{
    public function index(): View
    {
        $employee = $this->currentEmployee();
        $masukanList = DB::table('komentar')
            ->where('id_karyawan', $employee->id_karyawan)
            ->orderByDesc('created_at')
            ->orderByDesc('id_komentar')
            ->paginate(5);

        return view('karyawan.pages.masukan', [
            'masukanList' => $masukanList,
            'todayLabel' => now()->locale('id')->translatedFormat('d F Y'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $employee = $this->currentEmployee();
        $data = $request->validate([
            'masalah' => ['nullable', 'string', 'max:255', 'required_without_all:kritik,saran'],
            'kritik' => ['nullable', 'string', 'max:255', 'required_without_all:masalah,saran'],
            'saran' => ['nullable', 'string', 'max:255', 'required_without_all:masalah,kritik'],
        ], [
            'masalah.required_without_all' => 'Isi setidaknya satu bagian masukan.',
            'kritik.required_without_all' => 'Isi setidaknya satu bagian masukan.',
            'saran.required_without_all' => 'Isi setidaknya satu bagian masukan.',
        ]);

        DB::table('komentar')->insert([
            'id_karyawan' => $employee->id_karyawan,
            'masalah' => $data['masalah'] ?? '',
            'kritik' => $data['kritik'] ?? '',
            'saran' => $data['saran'] ?? '',
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('karyawan.portal.masukan')
            ->with('success', 'Masukan berhasil dikirim.');
    }

    private function currentEmployee(): Karyawan
    {
        $user = Auth::user();
        abort_unless(
            $user instanceof User && $user->id_karyawan,
            403,
            'Akun ini belum terhubung dengan data karyawan.'
        );

        $employee = Karyawan::query()->find($user->id_karyawan);
        abort_unless($employee !== null, 403, 'Data karyawan tidak ditemukan.');

        return $employee;
    }
}
