<?php

namespace App\Http\Controllers;

use App\Models\Golongan;
use App\Models\Jabatan;
use App\Models\Kantor;
use App\Models\Karyawan;
use App\Models\Lokasi;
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
        $kantors = Kantor::with('lokasi')
            ->orderBy('nama_kantor')
            ->get();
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
            'sudahHadir'
        ));
    }

    public function storePengaturan(Request $request, Kantor $kantor)
    {
        if ($kantor->jam_masuk !== null || $kantor->jam_keluar !== null) {
            return back()
                ->withInput()
                ->withErrors(['jadwal' => 'Pengaturan jadwal presensi kantor ini sudah tersedia.']);
        }

        $jadwal = $this->validateJadwal($request, $kantor);
        $kantor->update($jadwal);

        return redirect()
            ->route('absensi.index')
            ->with('success', 'Jadwal presensi '.$kantor->nama_kantor.' berhasil dibuat.');
    }

    public function updatePengaturan(Request $request, Kantor $kantor)
    {
        $jadwal = $this->validateJadwal($request, $kantor);
        $kantor->update($jadwal);

        return redirect()
            ->route('absensi.index')
            ->with('success', 'Jadwal presensi '.$kantor->nama_kantor.' berhasil diperbarui.');
    }

    public function destroyPengaturan(Kantor $kantor)
    {
        $kantor->update([
            'jam_masuk' => null,
            'jam_keluar' => null,
        ]);

        return redirect()
            ->route('absensi.index')
            ->with('success', 'Jadwal presensi dihapus. Lokasi dan radius tetap tersimpan.');
    }

    public function updateLokasi(Request $request, Kantor $kantor)
    {
        $field = 'pengaturan.'.$kantor->id_kantor;
        $validated = $request->validate([
            $field.'.latitude' => ['required', 'numeric', 'between:-90,90'],
            $field.'.longitude' => ['required', 'numeric', 'between:-180,180'],
            $field.'.radius' => ['required', 'integer', 'min:1', 'max:5000'],
        ], [
            $field.'.latitude.required' => 'Latitude wajib diisi.',
            $field.'.longitude.required' => 'Longitude wajib diisi.',
            $field.'.radius.required' => 'Radius presensi wajib diisi.',
        ]);

        $dataLokasi = $validated['pengaturan'][$kantor->id_kantor];

        DB::transaction(function () use ($kantor, $dataLokasi) {
            $lokasi = $kantor->lokasi;

            if (! $lokasi) {
                $this->buatLokasiUntukKantor($kantor, $dataLokasi);

                return;
            }

            $lokasiDipakaiKantorLain = Kantor::where('id_lokasi', $lokasi->id_lokasi)
                ->where('id_kantor', '!=', $kantor->id_kantor)
                ->exists();

            if ($lokasiDipakaiKantorLain) {
                $this->buatLokasiUntukKantor($kantor, $dataLokasi);

                return;
            }

            $lokasi->update($dataLokasi);
        });

        return redirect()
            ->route('absensi.index')
            ->with('success', 'Lokasi presensi '.$kantor->nama_kantor.' berhasil diperbarui.');
    }

    private function validateJadwal(Request $request, Kantor $kantor): array
    {
        $field = 'pengaturan.'.$kantor->id_kantor;
        $validated = $request->validate([
            $field.'.jam_masuk' => ['required', 'date_format:H:i'],
            $field.'.jam_keluar' => ['required', 'date_format:H:i'],
        ], [
            $field.'.jam_masuk.required' => 'Jam masuk wajib diisi.',
            $field.'.jam_keluar.required' => 'Jam keluar wajib diisi.',
        ]);

        return $validated['pengaturan'][$kantor->id_kantor];
    }

    private function buatLokasiUntukKantor(Kantor $kantor, array $dataLokasi): void
    {
        $lokasiBaru = Lokasi::create($dataLokasi);
        DB::table('kantor')
            ->where('id_kantor', $kantor->id_kantor)
            ->update(['id_lokasi' => $lokasiBaru->id_lokasi]);
    }
}
