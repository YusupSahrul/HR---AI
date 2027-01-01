<?php

namespace App\Http\Controllers;

use App\Models\Golongan;
use App\Models\Jabatan;
use App\Models\Kantor;
use App\Models\Karyawan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PresensiController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'kantor' => ['nullable', 'integer', 'exists:kantor,id_kantor'],
            'jabatan' => ['nullable', 'integer', 'exists:jabatan,id_jabatan'],
            'golongan' => ['nullable', 'integer', 'exists:golongan,id_golongan'],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        $tanggal = $filters['tanggal'] ?? now()->toDateString();
        $karyawanQuery = Karyawan::query()
            ->with([
                'kantor',
                'jabatan',
                'golongan',
                'presensis' => function ($query) use ($tanggal) {
                    $query->whereDate('tanggal_presensi', $tanggal)
                        ->orderByDesc('id_presensi');
                },
            ]);

        if (! empty($filters['kantor'])) {
            $karyawanQuery->where('id_kantor', $filters['kantor']);
        }

        if (! empty($filters['jabatan'])) {
            $karyawanQuery->where('id_jabatan', $filters['jabatan']);
        }

        if (! empty($filters['golongan'])) {
            $karyawanQuery->where('id_golongan', $filters['golongan']);
        }

        if (! empty($filters['cari'])) {
            $cari = $filters['cari'];
            $karyawanQuery->where(function (Builder $query) use ($cari) {
                $query->where('nama_karyawan', 'like', '%'.$cari.'%')
                    ->orWhere('NIK', 'like', '%'.$cari.'%');
            });
        }

        $totalKaryawan = (clone $karyawanQuery)->count();
        $karyawanTercatat = (clone $karyawanQuery)
            ->whereHas('presensis', function (Builder $query) use ($tanggal) {
                $query->whereDate('tanggal_presensi', $tanggal);
            })
            ->count();
        $sudahHadir = (clone $karyawanQuery)
            ->whereHas('presensis', function (Builder $query) use ($tanggal) {
                $query->whereDate('tanggal_presensi', $tanggal)
                    ->whereIn('status_presensi', ['Hadir', 'Terlambat']);
            })
            ->count();

        $karyawans = $karyawanQuery
            ->orderBy('nama_karyawan')
            ->paginate(10)
            ->withQueryString();
        $kantors = Kantor::query()
            ->orderBy('nama_kantor')
            ->get();
        $jadwalSeragam = $kantors
            ->map(fn (Kantor $kantor) => implode('|', [
                (string) $kantor->presensi_masuk_mulai,
                (string) $kantor->presensi_masuk_selesai,
                (string) $kantor->presensi_pulang_mulai,
                (string) $kantor->presensi_pulang_selesai,
            ]))
            ->unique()
            ->count() <= 1;
        $jadwalKantor = $jadwalSeragam ? $kantors->first() : null;
        $presensiMasukMulai = data_get($jadwalKantor, 'presensi_masuk_mulai');
        $presensiMasukSelesai = data_get($jadwalKantor, 'presensi_masuk_selesai');
        $presensiPulangMulai = data_get($jadwalKantor, 'presensi_pulang_mulai');
        $presensiPulangSelesai = data_get($jadwalKantor, 'presensi_pulang_selesai');
        $jadwalAda = filled($presensiMasukMulai)
            && filled($presensiMasukSelesai)
            && filled($presensiPulangMulai)
            && filled($presensiPulangSelesai);
        $jabatans = Jabatan::orderBy('nama_jabatan')->get();
        $golongans = Golongan::orderBy('min_bulan')->get();

        return view('admin_pusat.pages.absensi', compact(
            'karyawans',
            'kantors',
            'jabatans',
            'golongans',
            'tanggal',
            'totalKaryawan',
            'karyawanTercatat',
            'sudahHadir',
            'jadwalSeragam',
            'jadwalAda',
            'presensiMasukMulai',
            'presensiMasukSelesai',
            'presensiPulangMulai',
            'presensiPulangSelesai'
        ));
    }

    public function updatePengaturan(Request $request)
    {
        abort_if(! Kantor::query()->exists(), 422, 'Belum ada kantor untuk menerapkan pengaturan waktu presensi.');

        $jadwal = $this->validateJadwal($request);

        DB::transaction(function () use ($jadwal) {
            Kantor::query()->update($jadwal);
        });

        return redirect()
            ->route('absensi.index')
            ->with('success', 'Pengaturan waktu presensi berhasil diterapkan untuk semua kantor.');
    }

    public function destroyPengaturan()
    {
        abort_if(! Kantor::query()->exists(), 422, 'Belum ada kantor untuk menghapus pengaturan waktu presensi.');

        DB::transaction(function () {
            Kantor::query()->update([
                'presensi_masuk_mulai' => null,
                'presensi_masuk_selesai' => null,
                'presensi_pulang_mulai' => null,
                'presensi_pulang_selesai' => null,
            ]);
        });

        return redirect()
            ->route('absensi.index')
            ->with('success', 'Pengaturan waktu presensi untuk semua kantor berhasil dihapus.');
    }

    private function validateJadwal(Request $request): array
    {
        return $request->validate([
            'presensi_masuk_mulai' => ['required', 'date_format:H:i'],
            'presensi_masuk_selesai' => ['required', 'date_format:H:i', 'after:presensi_masuk_mulai'],
            'presensi_pulang_mulai' => ['required', 'date_format:H:i'],
            'presensi_pulang_selesai' => ['required', 'date_format:H:i', 'after:presensi_pulang_mulai'],
        ], [
            'presensi_masuk_mulai.required' => 'Waktu mulai presensi masuk wajib diisi.',
            'presensi_masuk_selesai.required' => 'Waktu selesai presensi masuk wajib diisi.',
            'presensi_masuk_selesai.after' => 'Waktu selesai presensi masuk harus setelah waktu mulai.',
            'presensi_pulang_mulai.required' => 'Waktu mulai presensi pulang wajib diisi.',
            'presensi_pulang_selesai.required' => 'Waktu selesai presensi pulang wajib diisi.',
            'presensi_pulang_selesai.after' => 'Waktu selesai presensi pulang harus setelah waktu mulai.',
        ]);
    }
}
