<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminCabangController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $employee = $user && $user->id_karyawan
            ? DB::table('karyawan')
                ->select('id_karyawan', 'id_kantor')
                ->where('id_karyawan', $user->id_karyawan)
                ->first()
            : null;

        $kantor = $employee && $employee->id_kantor !== null
            ? DB::table('kantor')->where('id_kantor', $employee->id_kantor)->first()
            : null;

        $totalKaryawan = 0;
        $salesCount = 0;
        $adminCount = 0;
        $orderPerKaryawan = collect();
        $performaKaryawan = collect();
        $feedbackList = collect();

        if ($kantor) {
            $totalKaryawan = DB::table('karyawan')
                ->where('id_kantor', $kantor->id_kantor)
                ->count();

            $salesCount = DB::table('karyawan')
                ->leftJoin('jabatan', 'karyawan.id_jabatan', '=', 'jabatan.id_jabatan')
                ->where('karyawan.id_kantor', $kantor->id_kantor)
                ->where(function ($query) {
                    $query->where('jabatan.kategori_penilaian', 'Sales')
                        ->orWhere('jabatan.nama_jabatan', 'like', '%Sales%');
                })
                ->count();
            $adminCount = max(0, $totalKaryawan - $salesCount);

            $orderPerKaryawan = DB::table('karyawan')
                ->leftJoin('transaksi_sales', 'karyawan.id_karyawan', '=', 'transaksi_sales.id_karyawan')
                ->where('karyawan.id_kantor', $kantor->id_kantor)
                ->select(
                    'karyawan.id_karyawan',
                    'karyawan.nama_karyawan',
                    DB::raw('COUNT(transaksi_sales.id_transaksi) as total_order')
                )
                ->groupBy('karyawan.id_karyawan', 'karyawan.nama_karyawan')
                ->orderByDesc('total_order')
                ->orderBy('karyawan.nama_karyawan')
                ->get();

            $performaKaryawan = DB::table('karyawan')
                ->leftJoin('presensi', 'karyawan.id_karyawan', '=', 'presensi.id_karyawan')
                ->where('karyawan.id_kantor', $kantor->id_kantor)
                ->select(
                    'karyawan.id_karyawan',
                    'karyawan.nama_karyawan',
                    DB::raw('COALESCE(ROUND(AVG(presensi.total_jam_kerja), 1), 0) as skor_kinerja')
                )
                ->groupBy('karyawan.id_karyawan', 'karyawan.nama_karyawan')
                ->orderBy('karyawan.nama_karyawan')
                ->get();

            $feedbackList = DB::table('komentar')
                ->leftJoin('karyawan', 'komentar.id_karyawan', '=', 'karyawan.id_karyawan')
                ->where('karyawan.id_kantor', $kantor->id_kantor)
                ->select(
                    'komentar.masalah',
                    'komentar.kritik',
                    'komentar.saran',
                    'komentar.status',
                    'karyawan.nama_karyawan'
                )
                ->orderByDesc('komentar.id_komentar')
                ->limit(3)
                ->get()
                ->map(function ($item) {
                    $kategori = 'Masukan';
                    $pesan = '';

                    foreach (['masalah' => 'Kendala', 'kritik' => 'Kritik', 'saran' => 'Saran'] as $field => $label) {
                        if (!empty($item->{$field})) {
                            $kategori = $label;
                            $pesan = $item->{$field};
                            break;
                        }
                    }

                    $selesai = in_array((string) ($item->status ?? ''), ['selesai', '1'], true);

                    return [
                        'nama_karyawan' => $item->nama_karyawan ?: 'Anonim',
                        'pesan' => $pesan ?: 'Belum ada detail masukan.',
                        'status' => $selesai ? 'Selesai' : (!empty($item->status) && $item->status !== 'pending' ? 'Dibaca' : 'Belum dibaca'),
                        'kategori' => $kategori,
                        'selesai' => $selesai,
                    ];
                });
        }

        $salesPercentage = $totalKaryawan > 0 ? round(($salesCount / $totalKaryawan) * 100) : 0;
        $adminPercentage = $totalKaryawan > 0 ? 100 - $salesPercentage : 0;
        $orderLabels = $orderPerKaryawan->pluck('nama_karyawan')->toArray();
        $orderCounts = $orderPerKaryawan->map(fn ($item) => (int) $item->total_order)->toArray();
        $karyawanLabels = $performaKaryawan->pluck('nama_karyawan')->toArray();
        $kinerjaScores = $performaKaryawan->map(fn ($item) => (float) $item->skor_kinerja)->toArray();

        return view('admin_cabang.pages.dashboard-cabang', compact(
            'kantor',
            'totalKaryawan',
            'salesCount',
            'adminCount',
            'salesPercentage',
            'adminPercentage',
            'orderLabels',
            'orderCounts',
            'karyawanLabels',
            'kinerjaScores',
            'feedbackList'
        ));
    }
}
