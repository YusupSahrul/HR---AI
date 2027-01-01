<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\HistoriPromoi;
use App\Models\Kantor;
use App\Models\Jabatan;
use App\Models\Golongan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class KaryawanController extends Controller
{
    /**
     * Menampilkan daftar karyawan (Maksimal 10 baris per halaman)
     */
    public function index(Request $request)
    {
        $request->validate([
            'kantor' => ['nullable', 'integer', 'exists:kantor,id_kantor'],
        ]);

        $canManageEmployees = Auth::user()->role === User::ROLE_HR_PUSAT;
        if ($canManageEmployees) {
            $this->sinkronisasiGolonganSemuaKaryawan();
        }

        $query = Karyawan::with([
            'kantor',
            'jabatan',
            'golongan',
            'user',
        ])->where('is_hidden', false);

        if ($request->filled('kantor')) {
            $query->where('id_kantor', $request->kantor);
        }

        if ($request->filled('jabatan')) {
            $query->where('id_jabatan', $request->jabatan);
        }

        if ($request->filled('golongan')) {
            $query->where('id_golongan', $request->golongan);
        }

        // Diubah dari paginate(5) menjadi paginate(10)
        $karyawans = $query
            ->orderBy('nama_karyawan')
            ->paginate(10)
            ->withQueryString();

        $jabatans = Jabatan::orderBy('nama_jabatan')->get();
        $golongans = Golongan::orderBy('min_bulan', 'asc')->get();
        $kantors = Kantor::orderBy('nama_kantor')->get();
        $roles = User::ROLES;

        return view(
            'admin_pusat.pages.karyawan',
            compact('karyawans', 'jabatans', 'golongans', 'kantors', 'roles', 'canManageEmployees')
        );
    }

    public function foto(Karyawan $karyawan)
    {
        $path = $karyawan->foto_ref_wajah;
        abort_unless(
            \is_string($path)
                && preg_match('#\Akaryawan/wajah/[^/\\\\]+\.(?:jpe?g|png|webp)\z#i', $path) === 1,
            404
        );
        $absolutePath = storage_path('app/' . $path);
        abort_unless(\is_file($absolutePath), 404);

        return response()->file($absolutePath, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Helper Private: Memastikan id_golongan di database selalu up-to-date dengan masa kerja bulan ini
     */
    private function sinkronisasiGolonganSemuaKaryawan(): void
    {
        $semuaGolongan = Golongan::orderBy('min_bulan', 'asc')->get();
        if ($semuaGolongan->isEmpty()) return;

        $authUserId = Auth::id();
        $idUserEksekutor = $authUserId === null ? null : (int) $authUserId;
        $karyawans = Karyawan::all();
        foreach ($karyawans as $k) {
            if ($k->status_kerja !== 'Resign' && $k->tanggal_gabung) {
                $idGolonganBaru = $this->tentukanGolonganOtomatis($k->tanggal_gabung);
                $idGolonganLama = (int) $k->id_golongan;
                $idJabatan = (int) $k->id_jabatan;

                if ($idGolonganLama !== $idGolonganBaru) {
                    DB::transaction(function () use ($k, $idGolonganBaru, $idGolonganLama, $idJabatan, $idUserEksekutor) {
                        $k->update(['id_golongan' => $idGolonganBaru]);
                        $this->catatHistoriPromosi(
                            $k,
                            $idGolonganLama,
                            $idJabatan,
                            $idGolonganBaru,
                            $idJabatan,
                            $idUserEksekutor
                        );
                    });
                }
            }
        }
    }

    private function catatHistoriPromosi(
        Karyawan $karyawan,
        int $idGolonganLama,
        int $idJabatanLama,
        int $idGolonganBaru,
        int $idJabatanBaru,
        ?int $idUserEksekutor
    ): void {
        $perubahan = [];
        if ($idJabatanLama !== $idJabatanBaru) {
            $perubahan[] = 'Jabatan';
        }
        if ($idGolonganLama !== $idGolonganBaru) {
            $perubahan[] = 'Golongan';
        }

        if ($perubahan === []) {
            return;
        }

        HistoriPromoi::create([
            'id_karyawan' => $karyawan->id_karyawan,
            'id_golongan_lama' => $idGolonganLama,
            'id_jabatan_lama' => $idJabatanLama,
            'id_golongan_baru' => $idGolonganBaru,
            'id_jabatan_baru' => $idJabatanBaru,
            'id_user_eksekutor' => $idUserEksekutor,
            'jenis_promosi' => 'Kenaikan ' . implode(' dan ', $perubahan),
            'tanggal_promosi' => now()->toDateString(),
        ]);
    }

    public function historiPromosi(Karyawan $karyawan): JsonResponse
    {
        $histori = $karyawan->historiPromosi()
            ->with(['jabatanLama', 'jabatanBaru', 'golonganLama', 'golonganBaru'])
            ->orderBy('tanggal_promosi')
            ->orderBy('id_histori')
            ->get()
            ->map(static function (HistoriPromoi $item): array {
                return [
                    'tanggal_promosi' => Carbon::parse($item->tanggal_promosi)->toDateString(),
                    'jenis_promosi' => $item->jenis_promosi,
                    'jabatan_lama' => $item->jabatanLama?->nama_jabatan,
                    'jabatan_baru' => $item->jabatanBaru?->nama_jabatan,
                    'golongan_lama' => $item->golonganLama?->nama_level,
                    'golongan_baru' => $item->golonganBaru?->nama_level,
                ];
            });

        return response()->json([
            'nama_karyawan' => $karyawan->nama_karyawan,
            'histori' => $histori,
        ]);
    }

    /**
     * Helper Private: Menentukan id_golongan otomatis berdasarkan lama bekerja (dalam BULAN)
     */
    private function tentukanGolonganOtomatis(string $tanggalGabung): int
    {
        $tanggalMasuk = Carbon::parse($tanggalGabung);
        $sekarang = Carbon::now();

        // Jika tanggal gabung di masa depan, set masa kerja = 0 bulan
        $lamaBekerjaBulan = $tanggalMasuk->isFuture() 
            ? 0 
            : $tanggalMasuk->diffInMonths($sekarang);

        // Cari golongan yang rentang min_bulan dan max_bulan-nya mencakup lamaBekerjaBulan
        $golongan = Golongan::where('min_bulan', '<=', $lamaBekerjaBulan)
            ->where('max_bulan', '>', $lamaBekerjaBulan)
            ->first();

        // Fallback jika masa kerja melebihi batas max_bulan tertinggi (ambil golongan paling senior)
        if (!$golongan) {
            $golongan = Golongan::where('min_bulan', '<=', $lamaBekerjaBulan)
                ->orderBy('min_bulan', 'desc')
                ->first();
        }

        // Fallback jika belum mencapai min_bulan terendah (ambil golongan paling awal)
        if (!$golongan) {
            $golongan = Golongan::orderBy('min_bulan', 'asc')->first();
        }

        if (!$golongan) {
            throw ValidationException::withMessages([
                'tanggal_gabung' => 'Data aturan golongan belum tersedia di database.',
            ]);
        }

        return $golongan->id_golongan;
    }

    /**
     * Helper Private: Generate NIK otomatis (Max 16 Karakter)
     */
    private function generateNikOtomatis(string $tanggalGabung, int $idKantor, int $idKaryawan): string
    {
        $tgl = Carbon::parse($tanggalGabung)->format('Ymd');
        $kantor = str_pad($idKantor, 4, '0', STR_PAD_LEFT);
        $karyawan = str_pad($idKaryawan, 4, '0', STR_PAD_LEFT);

        return $tgl . $kantor . $karyawan;
    }

    /**
     * Menyimpan karyawan baru
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_karyawan'   => ['required', 'string', 'max:30'],
            'id_kantor'       => ['required', 'exists:kantor,id_kantor'],
            'id_jabatan'      => ['required', 'exists:jabatan,id_jabatan'],
            'alamat_karyawan' => ['required', 'string', 'max:255'],
            'status_kerja'    => ['required', 'in:Kontrak,Tetap,Magang'],
            'no_wa_karyawan'  => ['required', 'string', 'max:13'],
            'status_menikah'  => ['required', 'in:Menikah,Belum_Menikah'],
            'jumlah_anak'     => ['required', 'integer', 'min:0'],
            'tanggal_gabung'  => ['required', 'date'],
            'password'        => ['required', 'string', 'min:6'],
            'role'            => ['required', 'in:' . implode(',', User::ROLES)],
            'foto_ref_wajah'  => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'vektor_wajah'    => ['required', 'array', 'size:128'],
            'vektor_wajah.*'  => ['required', 'numeric', 'between:-1,1'],
        ]);

        $idGolonganOtomatis = $this->tentukanGolonganOtomatis($validated['tanggal_gabung']);
        $foto = $request->file('foto_ref_wajah');
        $vektorWajah = array_map('floatval', array_values($validated['vektor_wajah']));
        $fotoPath = null;

        try {
            DB::transaction(function () use ($validated, $idGolonganOtomatis, $foto, $vektorWajah, &$fotoPath) {

                $karyawan = Karyawan::create([
                    'nama_karyawan'   => $validated['nama_karyawan'],
                    'id_kantor'       => $validated['id_kantor'],
                    'id_golongan'     => $idGolonganOtomatis,
                    'id_jabatan'      => $validated['id_jabatan'],
                    'NIK'             => 'TMP-' . rand(1000, 9999),
                    'alamat_karyawan' => $validated['alamat_karyawan'],
                    'status_kerja'    => $validated['status_kerja'],
                    'no_wa_karyawan'  => $validated['no_wa_karyawan'],
                    'status_menikah'  => $validated['status_menikah'],
                    'jumlah_anak'     => $validated['jumlah_anak'],
                    'tanggal_gabung'  => $validated['tanggal_gabung'],
                ]);

                $nikOtomatis = $this->generateNikOtomatis(
                    $validated['tanggal_gabung'],
                    (int) $validated['id_kantor'],
                    (int) $karyawan->id_karyawan
                );

                $fotoPath = $foto->store('karyawan/wajah', 'local');
                if ($fotoPath === false) {
                    throw new RuntimeException('Foto wajah karyawan gagal disimpan.');
                }

                $karyawan->update([
                    'NIK' => $nikOtomatis,
                    'foto_ref_wajah' => $fotoPath,
                    'vektor_wajah' => json_encode([
                        'model' => 'face-api-v1',
                        'descriptor' => $vektorWajah,
                    ], JSON_THROW_ON_ERROR),
                ]);

                User::create([
                    'id_karyawan' => $karyawan->id_karyawan,
                    'username'    => $nikOtomatis,
                    'email'       => null,
                    'password'    => Hash::make($validated['password']),
                    'role'        => $validated['role'],
                ]);
            });
        } catch (Throwable $exception) {
            if ($fotoPath !== null) {
                Storage::disk('local')->delete($fotoPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('karyawan.index')
            ->with('success', 'Data karyawan berhasil ditambahkan dengan NIK dan Golongan otomatis.');
    }

    /**
     * Form edit
     */
    public function edit(Karyawan $karyawan)
    {
        abort_if($karyawan->status_kerja === 'Resign', 404);

        $view = $this->index(request());
        $karyawan->refresh()->load(['kantor', 'jabatan', 'golongan', 'user']);

        return $view->with('editKaryawan', $karyawan);
    }

    /**
     * Update karyawan
     */
    public function update(Request $request, Karyawan $karyawan)
    {
        abort_if($karyawan->status_kerja === 'Resign', 404);

        $validated = $request->validate([
            'nama_karyawan'   => ['required', 'string', 'max:30'],
            'id_kantor'       => ['required', 'exists:kantor,id_kantor'],
            'id_jabatan'      => ['required', 'exists:jabatan,id_jabatan'],
            'alamat_karyawan' => ['required', 'string', 'max:255'],
            'status_kerja'    => ['required', 'in:Kontrak,Tetap,Magang'],
            'no_wa_karyawan'  => ['required', 'string', 'max:13'],
            'status_menikah'  => ['required', 'in:Menikah,Belum_Menikah'],
            'jumlah_anak'     => ['required', 'integer', 'min:0'],
            'tanggal_gabung'  => ['required', 'date'],
            'password'        => ['nullable', 'string', 'min:6'],
            'role'            => ['required', 'in:' . implode(',', User::ROLES)],
            'foto_ref_wajah'  => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'vektor_wajah'    => ['sometimes', 'required_with:foto_ref_wajah', 'array', 'size:128'],
            'vektor_wajah.*'  => ['required_with:foto_ref_wajah', 'numeric', 'between:-1,1'],
        ]);

        $foto = $request->file('foto_ref_wajah');
        $vektorWajah = isset($validated['vektor_wajah'])
            ? array_map('floatval', array_values($validated['vektor_wajah']))
            : null;
        $idGolonganOtomatis = $this->tentukanGolonganOtomatis($validated['tanggal_gabung']);
        $nikOtomatis = $this->generateNikOtomatis(
            $validated['tanggal_gabung'],
            (int) $validated['id_kantor'],
            (int) $karyawan->id_karyawan
        );
        $fotoLama = $karyawan->foto_ref_wajah;
        $fotoBaru = null;
        $idGolonganLama = (int) $karyawan->id_golongan;
        $idJabatanLama = (int) $karyawan->id_jabatan;
        $idJabatanBaru = (int) $validated['id_jabatan'];
        $authUserId = Auth::id();
        $idUserEksekutor = $authUserId === null ? null : (int) $authUserId;

        try {
            if ($foto) {
                $storedPath = $foto->store('karyawan/wajah', 'local');
                if ($storedPath === false) {
                    throw new RuntimeException('Foto wajah karyawan gagal disimpan.');
                }
                $fotoBaru = $storedPath;
            }

            DB::transaction(function () use (
                $validated,
                $karyawan,
                $idGolonganOtomatis,
                $nikOtomatis,
                $fotoBaru,
                $vektorWajah,
                $idGolonganLama,
                $idJabatanLama,
                $idJabatanBaru,
                $idUserEksekutor
            ) {
                $dataKaryawan = [
                    'nama_karyawan'   => $validated['nama_karyawan'],
                    'id_kantor'       => $validated['id_kantor'],
                    'id_golongan'     => $idGolonganOtomatis,
                    'id_jabatan'      => $validated['id_jabatan'],
                    'NIK'             => $nikOtomatis,
                    'alamat_karyawan' => $validated['alamat_karyawan'],
                    'status_kerja'    => $validated['status_kerja'],
                    'no_wa_karyawan'  => $validated['no_wa_karyawan'],
                    'status_menikah'  => $validated['status_menikah'],
                    'jumlah_anak'     => $validated['jumlah_anak'],
                    'tanggal_gabung'  => $validated['tanggal_gabung'],
                ];

                if ($fotoBaru !== null && $vektorWajah !== null) {
                    $dataKaryawan['foto_ref_wajah'] = $fotoBaru;
                    $dataKaryawan['vektor_wajah'] = json_encode([
                        'model' => 'face-api-v1',
                        'descriptor' => $vektorWajah,
                    ], JSON_THROW_ON_ERROR);
                }

                $karyawan->update($dataKaryawan);

                $this->catatHistoriPromosi(
                    $karyawan,
                    $idGolonganLama,
                    $idJabatanLama,
                    $idGolonganOtomatis,
                    $idJabatanBaru,
                    $idUserEksekutor
                );

                $user = User::where('id_karyawan', $karyawan->id_karyawan)->first();

                if (!$user) {
                    $user = new User();
                    $user->id_karyawan = $karyawan->id_karyawan;
                }

                $user->username = $nikOtomatis;
                $user->role = $validated['role'];

                if (!empty($validated['password'])) {
                    $user->password = Hash::make($validated['password']);
                }

                $user->save();
            });
        } catch (Throwable $exception) {
            if ($fotoBaru !== null) {
                Storage::disk('local')->delete($fotoBaru);
            }

            throw $exception;
        }

        if ($fotoBaru !== null && $fotoLama && Storage::disk('local')->exists($fotoLama)) {
            Storage::disk('local')->delete($fotoLama);
        }

        return redirect()
            ->route('karyawan.index')
            ->with('success', 'Data karyawan berhasil diperbarui.');
    }

    /**
     * Menandai karyawan resign tanpa menghapus riwayat atau akun.
     */
    public function destroy(Karyawan $karyawan)
    {
        if ($karyawan->status_kerja === 'Resign') {
            if (!$karyawan->canBeHiddenFromEmployeeList()) {
                return back()->with(
                    'error',
                    'Penghapusan data karyawan dilakukan jika sudah memasuki tahun atau periode baru.'
                );
            }

            $karyawan->update(['is_hidden' => true]);

            return redirect()
                ->route('karyawan.index')
                ->with('success', 'Karyawan disembunyikan dari daftar. Data dan riwayat tetap tersimpan.');
        }

        $karyawan->update(['status_kerja' => 'Resign']);

        return redirect()
            ->route('karyawan.index')
            ->with('success', 'Karyawan ditandai resign. Data dan akun tetap tersimpan.');
    }
}