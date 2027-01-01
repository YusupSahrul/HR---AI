<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MasukanController extends Controller
{
    private const BRANCH_REPRESENTATIVE_ID = 5;

    /**
     * Menampilkan halaman masukan & kritik saran dari cabang
     */
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', 'in:pending,selesai'],
        ]);

        $karyawan = $this->getBranchRepresentative();
        $query = DB::table('komentar')
            ->join('karyawan', 'komentar.id_karyawan', '=', 'karyawan.id_karyawan')
            ->where('karyawan.id_kantor', $karyawan->id_kantor)
            ->select('komentar.*');

        if ($request->filled('status')) {
            if ($request->input('status') === 'selesai') {
                $query->whereIn('komentar.status', ['selesai', '1']);
            } else {
                $query->whereIn('komentar.status', ['pending', 'dibaca']);
            }
        }

        // Pencarian teks (keyword)
        if ($request->filled('q')) {
            $keyword = $request->q;
            $query->where(function ($sub) use ($keyword) {
                $sub->where('komentar.masalah', 'like', "%{$keyword}%")
                    ->orWhere('komentar.kritik', 'like', "%{$keyword}%")
                    ->orWhere('komentar.saran', 'like', "%{$keyword}%");
            });
        }

        $masukanList = $query->orderBy('komentar.id_komentar', 'desc')->get();
        $unreadIds = $masukanList
            ->where('status', 'pending')
            ->pluck('id_komentar');

        if ($unreadIds->isNotEmpty()) {
            DB::table('komentar')
                ->whereIn('id_komentar', $unreadIds)
                ->where('status', 'pending')
                ->update([
                    'status' => 'dibaca',
                    'updated_at' => now(),
                ]);

            foreach ($masukanList as $item) {
                if ($item->status === 'pending') {
                    $item->status = 'dibaca';
                }
            }
        }

        // Ringkasan metrik statistik
        $totalMasukan = $masukanList->count();
        $totalMasalah = $masukanList->filter(fn($item) => !empty($item->masalah))->count();
        $totalKritik = $masukanList->filter(fn($item) => !empty($item->kritik))->count();
        $totalSaran = $masukanList->filter(fn($item) => !empty($item->saran))->count();

        return view('admin_cabang.pages.masukan-cabang', compact(
            'masukanList',
            'totalMasukan',
            'totalMasalah',
            'totalKritik',
            'totalSaran'
        ));
    }

    public function store(Request $request)
    {
        $karyawan = $this->getBranchRepresentative();
        $validated = $request->validate([
            'masalah' => ['nullable', 'string', 'max:255', 'required_without_all:kritik,saran'],
            'kritik' => ['nullable', 'string', 'max:255'],
            'saran' => ['nullable', 'string', 'max:255'],
        ], [
            'masalah.required_without_all' => 'Isi setidaknya satu bagian masukan.',
        ]);

        DB::table('komentar')->insert([
            'id_karyawan' => $karyawan->id_karyawan,
            'masalah' => $validated['masalah'] ?? '',
            'kritik' => $validated['kritik'] ?? '',
            'saran' => $validated['saran'] ?? '',
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('admin_cabang.masukan')
            ->with('success', 'Masukan berhasil dikirim ke pusat.');
    }

    private function getBranchRepresentative(): object
    {
        $karyawan = DB::table('karyawan')
            ->select('id_karyawan', 'id_kantor')
            ->where('id_karyawan', self::BRANCH_REPRESENTATIVE_ID)
            ->first();

        abort_unless($karyawan, 404, 'Karyawan perwakilan untuk masukan cabang tidak ditemukan.');

        return $karyawan;
    }

    public function markAsSelesai(int $id)
    {
        $karyawan = $this->getBranchRepresentative();
        $employeeIds = DB::table('karyawan')
            ->select('id_karyawan')
            ->where('id_kantor', $karyawan->id_kantor);

        $updated = DB::table('komentar')
            ->where('id_komentar', $id)
            ->whereIn('id_karyawan', $employeeIds)
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhereNotIn('status', ['selesai', '1']);
            })
            ->update(['status' => 'selesai']);

        if ($updated === 0) {
            $exists = DB::table('komentar')
                ->where('id_komentar', $id)
                ->whereIn('id_karyawan', $employeeIds)
                ->exists();

            if (!$exists) {
                abort(404);
            }

            return back()->with('info', 'Masukan tersebut sudah berstatus Selesai.');
        }

        return back()->with('success', 'Masukan berhasil ditandai sebagai Selesai.');
    }
}
