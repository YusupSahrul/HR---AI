<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // Menghitung jumlah seluruh karyawan di tabel 'karyawan'
        $totalKaryawan = DB::table('karyawan')->count();

        // Menghitung jumlah karyawan Sales (kategori 'Sales' atau jabatan mengandung kata 'Sales')
        $salesCount = DB::table('karyawan')
            ->leftJoin('jabatan', 'karyawan.id_jabatan', '=', 'jabatan.id_jabatan')
            ->where(function ($query) {
                $query->where('jabatan.kategori_penilaian', 'Sales')
                    ->orWhere('jabatan.nama_jabatan', 'like', '%Sales%');
            })
            ->count();

        // Menghitung jumlah karyawan Admin / Non-Sales
        $adminCount = max(0, $totalKaryawan - $salesCount);

        // Menghitung persentase secara aman (menghindari division by zero)
        $salesPercentage = $totalKaryawan > 0 ? round(($salesCount / $totalKaryawan) * 100) : 0;
        $adminPercentage = $totalKaryawan > 0 ? (100 - $salesPercentage) : 0;

        // Menghitung performa order (transaksi sales) per-cabang / kantor
        $orderPerCabang = DB::table('kantor')
            ->leftJoin('karyawan', 'kantor.id_kantor', '=', 'karyawan.id_kantor')
            ->leftJoin('transaksi_sales', 'karyawan.id_karyawan', '=', 'transaksi_sales.id_karyawan')
            ->select(
                'kantor.id_kantor',
                'kantor.nama_kantor',
                DB::raw('COUNT(transaksi_sales.id_transaksi) as total_order')
            )
            ->groupBy('kantor.id_kantor', 'kantor.nama_kantor')
            ->orderBy('kantor.id_kantor')
            ->get();

        $cabangLabels = $orderPerCabang->pluck('nama_kantor')->toArray();
        $orderCounts = $orderPerCabang->map(fn($item) => (int) $item->total_order)->toArray();
        $totalOrder = array_sum($orderCounts);

        // Menghitung performa kinerja karyawan berdasarkan presensi / jam kerja
        $performaKaryawan = DB::table('karyawan')
            ->leftJoin('presensi', 'karyawan.id_karyawan', '=', 'presensi.id_karyawan')
            ->select(
                'karyawan.id_karyawan',
                'karyawan.nama_karyawan',
                DB::raw('COALESCE(ROUND(AVG(presensi.total_jam_kerja), 1), 8.0) as skor_kinerja')
            )
            ->groupBy('karyawan.id_karyawan', 'karyawan.nama_karyawan')
            ->orderBy('karyawan.id_karyawan')
            ->get();

        $karyawanLabels = $performaKaryawan->pluck('nama_karyawan')->toArray();
        $kinerjaScores = $performaKaryawan->map(fn($item) => (float) $item->skor_kinerja)->toArray();
        $rataRataKinerja = count($kinerjaScores) > 0 ? round(array_sum($kinerjaScores) / count($kinerjaScores), 1) : 0;

        // Mengambil data kritik & saran / masukan dari tabel 'komentar'
        $komentarDB = DB::table('komentar')
            ->leftJoin('karyawan', 'komentar.id_karyawan', '=', 'karyawan.id_karyawan')
            ->leftJoin('kantor', 'karyawan.id_kantor', '=', 'kantor.id_kantor')
            ->select('komentar.*', 'karyawan.nama_karyawan', 'kantor.nama_kantor')
            ->whereIn('komentar.status', ['pending', 'dibaca'])
            ->orderByDesc('komentar.id_komentar')
            ->first();

        // Daftar kategori masukan cabang yang ditampilkan pada ringkasan dashboard
        $feedbackList = [
            [
                'kategori' => 'Masalah',
                'icon' => 'fa-solid fa-triangle-exclamation', // Ikon peringatan untuk masalah
                'deskripsi' => $komentarDB && $komentarDB->masalah
                    ? ($komentarDB->nama_kantor . ' - ' . $komentarDB->masalah)
                    : 'Belum ada masukan.',
            ],
            [
                'kategori' => 'Saran',
                'icon' => 'fa-solid fa-lightbulb', // Ikon lampu ide untuk saran
                'deskripsi' => $komentarDB && $komentarDB->saran
                    ? ($komentarDB->nama_kantor . ' - ' . $komentarDB->saran)
                    : 'Belum ada masukan.',
            ],
            [
                'kategori' => 'Pertanyaan',
                'icon' => 'fa-solid fa-circle-question', // Ikon tanda tanya untuk pertanyaan
                'deskripsi' => 'Belum ada masukan   .',
            ],
        ];

        // Mengirimkan variabel ke view dashboard
        return view('admin_pusat.pages.dashboard', compact(
            'totalKaryawan',
            'salesCount',
            'adminCount',
            'salesPercentage',
            'adminPercentage',
            'cabangLabels',
            'orderCounts',
            'totalOrder',
            'karyawanLabels',
            'kinerjaScores',
            'rataRataKinerja',
            'feedbackList'
        ));
    }
}
