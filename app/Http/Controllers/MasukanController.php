<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MasukanController extends Controller
{
    /**
     * Menampilkan halaman masukan & kritik saran dari cabang
     */
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', 'in:pending,selesai'],
        ]);

        // Ambil daftar kantor/cabang untuk pilihan filter
        $kantorList = DB::table('kantor')->select('id_kantor', 'nama_kantor')->get();

        // Query utama tabel komentar di-join dengan karyawan dan kantor
        $query = DB::table('komentar')
            ->leftJoin('karyawan', 'komentar.id_karyawan', '=', 'karyawan.id_karyawan')
            ->leftJoin('kantor', 'karyawan.id_kantor', '=', 'kantor.id_kantor')
            ->select(
                'komentar.*',
                'karyawan.nama_karyawan',
                'kantor.nama_kantor'
            );

        // Filter berdasarkan kantor/cabang
        if ($request->filled('kantor')) {
            $query->where('kantor.id_kantor', $request->kantor);
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'selesai') {
                $query->whereIn('komentar.status', ['selesai', '1']);
            } else {
                $query->where('komentar.status', 'pending');
            }
        }

        // Pencarian teks (keyword)
        if ($request->filled('q')) {
            $keyword = $request->q;
            $query->where(function ($sub) use ($keyword) {
                $sub->where('komentar.masalah', 'like', "%{$keyword}%")
                    ->orWhere('komentar.kritik', 'like', "%{$keyword}%")
                    ->orWhere('komentar.saran', 'like', "%{$keyword}%")
                    ->orWhere('karyawan.nama_karyawan', 'like', "%{$keyword}%")
                    ->orWhere('kantor.nama_kantor', 'like', "%{$keyword}%");
            });
        }

        $masukanList = $query->orderBy('komentar.id_komentar', 'desc')->get();

        // Ringkasan metrik statistik
        $totalMasukan = $masukanList->count();
        $totalMasalah = $masukanList->filter(fn($item) => !empty($item->masalah))->count();
        $totalKritik = $masukanList->filter(fn($item) => !empty($item->kritik))->count();
        $totalSaran = $masukanList->filter(fn($item) => !empty($item->saran))->count();

        return view('admin_cabang.pages.masukan-cabang', compact(
            'masukanList',
            'kantorList',
            'totalMasukan',
            'totalMasalah',
            'totalKritik',
            'totalSaran'
        ));
    }

    public function markAsSelesai(int $id)
    {
        $updated = DB::table('komentar')
            ->where('id_komentar', $id)
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhereNotIn('status', ['selesai', '1']);
            })
            ->update(['status' => 'selesai']);

        if ($updated === 0) {
            $exists = DB::table('komentar')->where('id_komentar', $id)->exists();

            if (!$exists) {
                abort(404);
            }

            return back()->with('info', 'Masukan tersebut sudah berstatus Selesai.');
        }

        return back()->with('success', 'Masukan berhasil ditandai sebagai Selesai.');
    }
}
