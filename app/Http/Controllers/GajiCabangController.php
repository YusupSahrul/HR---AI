<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GajiCabangController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'kantor' => ['nullable', 'integer', 'exists:kantor,id_kantor'],
            'golongan' => ['nullable', 'integer', 'exists:golongan,id_golongan'],
            'jabatan' => ['nullable', 'integer', 'exists:jabatan,id_jabatan'],
        ]);

        $isLocalGuest = Auth::guest();

        if ($isLocalGuest && ! app()->environment('local')) {
            return redirect()->route('login');
        }

        if ($isLocalGuest) {
            $kantors = DB::table('kantor')
                ->select('id_kantor', 'nama_kantor')
                ->orderBy('nama_kantor')
                ->get();
            $firstKantor = $kantors->first();
            $idKantor = ! empty($filters['kantor'])
                ? (int) $filters['kantor']
                : ($firstKantor ? $firstKantor->id_kantor : null);
        } else {
            $kantors = collect();
            $idKantor = Auth::id()
                ? DB::table('user')
                    ->join('karyawan', 'user.id_karyawan', '=', 'karyawan.id_karyawan')
                    ->where('user.id_user', Auth::id())
                    ->value('karyawan.id_kantor')
                : null;
        }

        $gajiQuery = DB::table('gaji')
            ->join('karyawan', 'gaji.id_karyawan', '=', 'karyawan.id_karyawan')
            ->leftJoin('jabatan', 'karyawan.id_jabatan', '=', 'jabatan.id_jabatan')
            ->leftJoin('golongan', 'karyawan.id_golongan', '=', 'golongan.id_golongan')
            ->select(
                'gaji.id_gaji',
                'gaji.id_karyawan',
                'gaji.gaji_pokok',
                'gaji.priode_bulan',
                'gaji.priode_tahun',
                'gaji.potongan_pajak',
                'gaji.potongan_absen',
                'gaji.kasbon',
                'gaji.tunjab_terhitung',
                'gaji._kinerja',
                'gaji.BPJS_kesehatan',
                'gaji.BPJS_ketenagakerjaan',
                'gaji._lainnya',
                'gaji.status_gaji',
                'karyawan.nama_karyawan',
                'karyawan.id_jabatan',
                'karyawan.id_golongan',
                'jabatan.nama_jabatan',
                'golongan.nama_level',
                DB::raw('COALESCE(gaji._kinerja, 0) as bonus_penjualan'),
                DB::raw('COALESCE(gaji.tunjab_terhitung, 0) + COALESCE(gaji._lainnya, 0) as total_tunjangan'),
                DB::raw('COALESCE(gaji.potongan_pajak, 0) + COALESCE(gaji.potongan_absen, 0) + COALESCE(gaji.kasbon, 0) + COALESCE(gaji.BPJS_kesehatan, 0) + COALESCE(gaji.BPJS_ketenagakerjaan, 0) as total_potongan'),
                DB::raw('gaji.gaji_pokok + COALESCE(gaji._kinerja, 0) + COALESCE(gaji.tunjab_terhitung, 0) + COALESCE(gaji._lainnya, 0) - COALESCE(gaji.potongan_pajak, 0) - COALESCE(gaji.potongan_absen, 0) - COALESCE(gaji.kasbon, 0) - COALESCE(gaji.BPJS_kesehatan, 0) - COALESCE(gaji.BPJS_ketenagakerjaan, 0) as gaji_diterima')
            )
            ->where('karyawan.id_kantor', $idKantor)
            ->where('karyawan.is_hidden', false)
            ->where('gaji.priode_bulan', now()->month)
            ->whereYear('gaji.priode_tahun', now()->year);

        if ($idKantor === null) {
            $gajiQuery->whereRaw('1 = 0');
        }

        if (! empty($filters['golongan'])) {
            $gajiQuery->where('karyawan.id_golongan', $filters['golongan']);
        }

        if (! empty($filters['jabatan'])) {
            $gajiQuery->where('karyawan.id_jabatan', $filters['jabatan']);
        }

        $gajiKaryawan = $gajiQuery
            ->orderBy('karyawan.nama_karyawan')
            ->paginate(5)
            ->appends($filters);

        $employees = DB::table('karyawan')
            ->leftJoin('jabatan', 'karyawan.id_jabatan', '=', 'jabatan.id_jabatan')
            ->leftJoin('golongan', 'karyawan.id_golongan', '=', 'golongan.id_golongan')
            ->where('karyawan.id_kantor', $idKantor)
            ->where('karyawan.is_hidden', false)
            ->where('karyawan.status_kerja', '!=', 'Resign')
            ->select(
                'karyawan.id_karyawan',
                'karyawan.nama_karyawan',
                'karyawan.id_jabatan',
                'karyawan.id_golongan',
                'jabatan.nama_jabatan',
                'golongan.nama_level'
            )
            ->orderBy('karyawan.nama_karyawan')
            ->get();

        $jabatans = DB::table('jabatan')
            ->join('karyawan', 'jabatan.id_jabatan', '=', 'karyawan.id_jabatan')
            ->where('karyawan.id_kantor', $idKantor)
            ->where('karyawan.is_hidden', false)
            ->where('karyawan.status_kerja', '!=', 'Resign')
            ->select('jabatan.id_jabatan', 'jabatan.nama_jabatan')
            ->distinct()
            ->orderBy('jabatan.nama_jabatan')
            ->get();

        $golongans = DB::table('golongan')
            ->join('karyawan', 'golongan.id_golongan', '=', 'karyawan.id_golongan')
            ->where('karyawan.id_kantor', $idKantor)
            ->where('karyawan.is_hidden', false)
            ->where('karyawan.status_kerja', '!=', 'Resign')
            ->select('golongan.id_golongan', 'golongan.nama_level')
            ->distinct()
            ->orderBy('golongan.nama_level')
            ->get();

        if ($idKantor === null) {
            $employees = collect();
            $jabatans = collect();
            $golongans = collect();
        }

        return view('admin_cabang.pages.gaji-cabang', compact(
            'gajiKaryawan',
            'employees',
            'jabatans',
            'golongans',
            'idKantor',
            'isLocalGuest',
            'kantors'
        ));
    }

    public function store(Request $request)
    {
        $idKantor = $this->resolveBranchId($request);
        $data = $request->validate([
            'id_karyawan' => ['required', 'integer', 'exists:karyawan,id_karyawan'],
            'gaji_pokok' => ['required', 'numeric', 'min:0'],
            'bonus_penjualan' => ['nullable', 'numeric', 'min:0'],
            'tunjab_terhitung' => ['nullable', 'numeric', 'min:0'],
            'lainnya' => ['nullable', 'numeric', 'min:0'],
            'potongan_pajak' => ['nullable', 'numeric', 'min:0'],
            'potongan_absen' => ['nullable', 'numeric', 'min:0'],
            'kasbon' => ['nullable', 'numeric', 'min:0'],
            'BPJS_kesehatan' => ['nullable', 'numeric', 'min:0'],
            'BPJS_ketenagakerjaan' => ['nullable', 'numeric', 'min:0'],
            'status_gaji' => ['nullable', 'in:Draft,Pending,Paid,Cancelled'],
        ]);

        $employee = $this->employeeInBranch((int) $data['id_karyawan'], $idKantor);
        if (! $employee) {
            throw ValidationException::withMessages([
                'id_karyawan' => 'Karyawan tidak ditemukan di cabang yang dipilih.',
            ]);
        }

        $tunjanganJabatan = DB::table('jabatan')
            ->where('id_jabatan', data_get($employee, 'id_jabatan'))
            ->value('nominal_tunjangan');

        DB::table('gaji')->insert([
            'id_karyawan' => data_get($employee, 'id_karyawan'),
            'gaji_pokok' => $data['gaji_pokok'],
            'priode_bulan' => now()->month,
            'potongan_pajak' => $data['potongan_pajak'] ?? 0,
            'potongan_absen' => $data['potongan_absen'] ?? 0,
            'kasbon' => $data['kasbon'] ?? 0,
            'tunjab_terhitung' => $data['tunjab_terhitung'] ?? $tunjanganJabatan ?? 0,
            '_kinerja' => $data['bonus_penjualan'] ?? 0,
            'priode_tahun' => now()->startOfYear()->toDateString(),
            'id_ter' => null,
            'status_gaji' => $data['status_gaji'] ?? 'Draft',
            'BPJS_kesehatan' => $data['BPJS_kesehatan'] ?? 0,
            'BPJS_ketenagakerjaan' => $data['BPJS_ketenagakerjaan'] ?? 0,
            '_lainnya' => $data['lainnya'] ?? 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('admin_cabang.gaji', $this->branchQuery($idKantor))
            ->with('success', 'Data gaji berhasil ditambahkan.');
    }

    public function update(Request $request, int $idGaji)
    {
        $idKantor = $this->resolveBranchId($request);
        $gaji = $this->payrollInBranch($idGaji, $idKantor);

        $data = $request->validate([
            'id_karyawan' => ['required', 'integer', 'exists:karyawan,id_karyawan'],
            'gaji_pokok' => ['required', 'numeric', 'min:0'],
            'bonus_penjualan' => ['nullable', 'numeric', 'min:0'],
            'tunjab_terhitung' => ['nullable', 'numeric', 'min:0'],
            'lainnya' => ['nullable', 'numeric', 'min:0'],
            'potongan_pajak' => ['nullable', 'numeric', 'min:0'],
            'potongan_absen' => ['nullable', 'numeric', 'min:0'],
            'kasbon' => ['nullable', 'numeric', 'min:0'],
            'BPJS_kesehatan' => ['nullable', 'numeric', 'min:0'],
            'BPJS_ketenagakerjaan' => ['nullable', 'numeric', 'min:0'],
            'status_gaji' => ['required', 'in:Draft,Pending,Paid,Cancelled'],
        ]);

        if (! $this->employeeInBranch((int) $data['id_karyawan'], $idKantor, false)) {
            throw ValidationException::withMessages([
                'id_karyawan' => 'Karyawan tidak ditemukan di cabang yang dipilih.',
            ]);
        }

        DB::table('gaji')
            ->where('id_gaji', data_get($gaji, 'id_gaji'))
            ->update([
                'id_karyawan' => $data['id_karyawan'],
                'gaji_pokok' => $data['gaji_pokok'],
                'potongan_pajak' => $data['potongan_pajak'] ?? 0,
                'potongan_absen' => $data['potongan_absen'] ?? 0,
                'kasbon' => $data['kasbon'] ?? 0,
                'tunjab_terhitung' => $data['tunjab_terhitung'] ?? 0,
                '_kinerja' => $data['bonus_penjualan'] ?? 0,
                'status_gaji' => $data['status_gaji'],
                'BPJS_kesehatan' => $data['BPJS_kesehatan'] ?? 0,
                'BPJS_ketenagakerjaan' => $data['BPJS_ketenagakerjaan'] ?? 0,
                '_lainnya' => $data['lainnya'] ?? 0,
                'updated_at' => now(),
            ]);

        return redirect()
            ->route('admin_cabang.gaji', $this->branchQuery($idKantor))
            ->with('success', 'Data gaji berhasil diperbarui.');
    }

    public function destroy(Request $request, int $idGaji)
    {
        $idKantor = $this->resolveBranchId($request);
        $gaji = $this->payrollInBranch($idGaji, $idKantor);

        DB::table('gaji')->where('id_gaji', data_get($gaji, 'id_gaji'))->delete();

        return redirect()
            ->route('admin_cabang.gaji', $this->branchQuery($idKantor))
            ->with('success', 'Data gaji berhasil dihapus.');
    }

    private function resolveBranchId(Request $request): int
    {
        if (Auth::guest()) {
            abort_unless(app()->environment('local'), 403);

            $branch = $request->validate([
                'kantor' => ['required', 'integer', 'exists:kantor,id_kantor'],
            ]);

            return (int) $branch['kantor'];
        }

        $idKantor = DB::table('user')
            ->join('karyawan', 'user.id_karyawan', '=', 'karyawan.id_karyawan')
            ->where('user.id_user', Auth::id())
            ->value('karyawan.id_kantor');

        abort_if($idKantor === null, 403, 'Akun pengguna belum terhubung ke cabang.');

        return (int) $idKantor;
    }

    private function employeeInBranch(int $idKaryawan, int $idKantor, bool $activeOnly = true)
    {
        $query = DB::table('karyawan')
            ->select('id_karyawan', 'id_jabatan')
            ->where('id_karyawan', $idKaryawan)
            ->where('id_kantor', $idKantor);

        if ($activeOnly) {
            $query->where('is_hidden', false)
                ->where('status_kerja', '!=', 'Resign');
        }

        return $query->first();
    }

    private function payrollInBranch(int $idGaji, int $idKantor)
    {
        $gaji = DB::table('gaji')
            ->join('karyawan', 'gaji.id_karyawan', '=', 'karyawan.id_karyawan')
            ->where('gaji.id_gaji', $idGaji)
            ->where('karyawan.id_kantor', $idKantor)
            ->select('gaji.id_gaji')
            ->first();

        if ($gaji === null) {
            abort(404);
        }

        return $gaji;
    }

    private function branchQuery(int $idKantor): array
    {
        return Auth::guest() ? ['kantor' => $idKantor] : [];
    }
}
