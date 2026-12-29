<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PenjualanPusatController extends Controller
{
    public function index()
    {
        $penjualan = DB::table('transaksi_sales as transaksi')
            ->leftJoin('karyawan as sales', 'transaksi.id_karyawan', '=', 'sales.id_karyawan')
            ->leftJoin('detail_transaksi_sales as detail', 'transaksi.id_detail', '=', 'detail.id_detail')
            ->select(
                'transaksi.tanggal_transaksi',
                'transaksi.status_penjualan',
                'sales.nama_karyawan as nama_sales',
                'detail.quantity'
            )
            ->orderByDesc('transaksi.tanggal_transaksi')
            ->get()
            ->map(function ($transaksi) {
                $status = Str::lower(trim((string) $transaksi->status_penjualan));
                $transaksi->terverifikasi = in_array($status, [
                    'diverifikasi',
                    'terverifikasi',
                    'verified',
                    'approved',
                    'disetujui',
                ], true);

                return $transaksi;
            });

        $diskonTerakhir = DB::table('detail_transaksi_sales')
            ->select('diskon')
            ->whereColumn('detail_transaksi_sales.id_barang', 'barang.id_barang')
            ->orderByDesc('created_at')
            ->orderByDesc('id_detail')
            ->limit(1);

        $barang = DB::table('barang')
            ->select('nama_barang', 'HPP as harga_pokok', 'harga_jual')
            ->selectSub($diskonTerakhir, 'diskon')
            ->orderBy('nama_barang')
            ->get();

        $pelanggan = DB::table('customer')
            ->select(
                'nama_customer as nama_pelanggan',
                'no_wa_customer as nomor_telepon',
                'alamat_customer as alamat'
            )
            ->orderBy('nama_customer')
            ->get();

        return view('admin_pusat.pages.penjualan', compact('penjualan', 'barang', 'pelanggan'));
    }
}
