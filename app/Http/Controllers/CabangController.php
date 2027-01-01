<?php

namespace App\Http\Controllers;

use App\Models\Kantor;
use App\Models\Lokasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CabangController extends Controller
{
    public function index(): View
    {
        $branches = DB::table('kantor as kantor')
            ->join('perusahaan', 'kantor.id_perusahaan', '=', 'perusahaan.id_perusahaan')
            ->join('lokasi', 'kantor.id_lokasi', '=', 'lokasi.id_lokasi')
            ->where('kantor.tipe_kantor', 'Cabang')
            ->select(
                'kantor.*',
                'perusahaan.nama_perusahaan',
                'lokasi.longitude',
                'lokasi.latitude',
                'lokasi.radius'
            )
            ->selectSub(
                DB::table('karyawan')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('karyawan.id_kantor', 'kantor.id_kantor'),
                'total_karyawan'
            )
            ->orderBy('kantor.nama_kantor')
            ->get();

        $companies = DB::table('perusahaan')
            ->select('id_perusahaan', 'nama_perusahaan')
            ->orderBy('nama_perusahaan')
            ->get();

        return view('admin_pusat.pages.cabang', compact('branches', 'companies'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedBranchData($request);

        DB::transaction(function () use ($data): void {
            $location = Lokasi::create([
                'longitude' => $data['longitude'],
                'latitude' => $data['latitude'],
                'radius' => $data['radius'],
            ]);

            Kantor::create([
                'nama_kantor' => $data['nama_kantor'],
                'tipe_kantor' => 'Cabang',
                'id_perusahaan' => $data['id_perusahaan'],
                'id_lokasi' => $location->id_lokasi,
                'status_aktif' => $data['status_aktif'],
                'no_telp_kantor' => $data['no_telp_kantor'],
                'zona_waktu' => $data['zona_waktu'],
                'alamat_kantor' => $data['alamat_kantor'],
                'jam_masuk' => $data['jam_masuk'] ?? null,
                'jam_keluar' => $data['jam_keluar'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin_pusat.cabang.index')
            ->with('success', 'Data cabang berhasil ditambahkan.');
    }

    public function update(Request $request, Kantor $kantor): RedirectResponse
    {
        $this->ensureBranch($kantor);
        $data = $this->validatedBranchData($request);

        DB::transaction(function () use ($kantor, $data): void {
            $location = $kantor->lokasi;
            if (! $location) {
                throw ValidationException::withMessages([
                    'cabang' => 'Data lokasi cabang tidak ditemukan.',
                ]);
            }

            $location->update([
                'longitude' => $data['longitude'],
                'latitude' => $data['latitude'],
                'radius' => $data['radius'],
            ]);

            $kantor->update([
                'nama_kantor' => $data['nama_kantor'],
                'id_perusahaan' => $data['id_perusahaan'],
                'status_aktif' => $data['status_aktif'],
                'no_telp_kantor' => $data['no_telp_kantor'],
                'zona_waktu' => $data['zona_waktu'],
                'alamat_kantor' => $data['alamat_kantor'],
                'jam_masuk' => $data['jam_masuk'] ?? null,
                'jam_keluar' => $data['jam_keluar'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin_pusat.cabang.index')
            ->with('success', 'Data cabang berhasil diperbarui.');
    }

    public function destroy(Kantor $kantor): RedirectResponse
    {
        $this->ensureBranch($kantor);

        $deleted = DB::transaction(function () use ($kantor): bool {
            $branch = Kantor::query()
                ->lockForUpdate()
                ->findOrFail($kantor->getKey());

            if ($branch->karyawans()->exists()) {
                return false;
            }

            $locationId = $branch->id_lokasi;
            $branch->delete();

            if (! Kantor::query()->where('id_lokasi', $locationId)->exists()) {
                Lokasi::query()->whereKey($locationId)->delete();
            }

            return true;
        });

        if (! $deleted) {
            return redirect()
                ->route('admin_pusat.cabang.index')
                ->with('error', 'Cabang masih memiliki data karyawan. Nonaktifkan cabang agar riwayat tetap tersimpan.');
        }

        return redirect()
            ->route('admin_pusat.cabang.index')
            ->with('success', 'Data cabang berhasil dihapus.');
    }

    private function validatedBranchData(Request $request): array
    {
        return $request->validate([
            'nama_kantor' => ['required', 'string', 'max:20'],
            'id_perusahaan' => ['required', 'integer', 'exists:perusahaan,id_perusahaan'],
            'status_aktif' => ['required', 'in:Aktif,Tidak_Aktif'],
            'no_telp_kantor' => ['required', 'string', 'max:13'],
            'zona_waktu' => ['required', 'timezone'],
            'alamat_kantor' => ['required', 'string', 'max:255'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'radius' => ['required', 'integer', 'min:1', 'max:100000'],
            'jam_masuk' => ['nullable', 'date_format:H:i'],
            'jam_keluar' => ['nullable', 'date_format:H:i'],
        ]);
    }

    private function ensureBranch(Kantor $kantor): void
    {
        abort_unless($kantor->tipe_kantor === 'Cabang', 404);
    }
}
