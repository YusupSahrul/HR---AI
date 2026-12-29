@extends('admin_pusat.layouts.app')

@push('styles')
@vite('resources/css/penjualan-pusat.css')
@endpush

@section('content')
<div class="material-dashboard">
    <div class="penjualan-pusat__header">
        <div class="material-dashboard__heading">
            <div>
                <h1>Data Penjualan</h1>
                <p>Ringkasan transaksi seluruh cabang. Halaman ini hanya untuk melihat data.</p>
            </div>
        </div>

        <div class="penjualan-pusat__actions" aria-label="Data pendukung">
            <button
                class="penjualan-pusat__button"
                type="button"
                data-bs-toggle="modal"
                data-bs-target="#modalDataBarang">
                <i class="fa-solid fa-box-open" aria-hidden="true"></i>
                <span>Data Barang</span>
            </button>
            <button
                class="penjualan-pusat__button penjualan-pusat__button--secondary"
                type="button"
                data-bs-toggle="modal"
                data-bs-target="#modalDataPelanggan">
                <i class="fa-solid fa-users" aria-hidden="true"></i>
                <span>Data Pelanggan</span>
            </button>
        </div>
    </div>

    <section class="penjualan-pusat__panel" aria-labelledby="daftar-penjualan">
        <div class="penjualan-pusat__panel-heading">
            <div>
                <h2 id="daftar-penjualan">Daftar Transaksi</h2>
                <p>{{ $penjualan->count() }} transaksi tercatat</p>
            </div>
            <span class="penjualan-pusat__readonly">
                <i class="fa-solid fa-lock" aria-hidden="true"></i>
                Read-only
            </span>
        </div>

        <div class="table-responsive">
            <table class="table penjualan-pusat__table">
                <thead>
                    <tr>
                        <th scope="col">Tanggal Transaksi</th>
                        <th scope="col">Nama Sales</th>
                        <th scope="col">Jumlah / Qty</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($penjualan as $transaksi)
                    <tr>
                        <td>{{ $transaksi->tanggal_transaksi ? \Illuminate\Support\Carbon::parse($transaksi->tanggal_transaksi)->format('d/m/Y') : '—' }}</td>
                        <td>{{ $transaksi->nama_sales ?: '—' }}</td>
                        <td>{{ $transaksi->quantity !== null ? number_format((int) $transaksi->quantity, 0, ',', '.') : '—' }}</td>
                        <td>
                            @if ($transaksi->terverifikasi)
                            <span class="penjualan-pusat__status penjualan-pusat__status--verified">
                                Diverifikasi
                            </span>
                            @else
                            <span class="penjualan-pusat__status penjualan-pusat__status--pending">
                                Belum Diverifikasi
                            </span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td class="penjualan-pusat__empty" colspan="4">
                            Belum ada data penjualan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="modal fade" id="modalDataBarang" tabindex="-1" aria-labelledby="judulDataBarang" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content penjualan-pusat__modal">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title" id="judulDataBarang">Data Barang</h2>
                    <p>Informasi barang tersedia untuk referensi.</p>
                </div>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="penjualan-pusat__note">
                    Diskon menampilkan nilai dari transaksi terbaru untuk barang tersebut.
                </p>
                <div class="table-responsive">
                    <table class="table penjualan-pusat__table">
                        <thead>
                            <tr>
                                <th scope="col">Nama Barang</th>
                                <th scope="col">Harga Pokok</th>
                                <th scope="col">Harga Jual</th>
                                <th scope="col">Diskon</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($barang as $item)
                            <tr>
                                <td>{{ $item->nama_barang }}</td>
                                <td>Rp {{ number_format((float) $item->harga_pokok, 0, ',', '.') }}</td>
                                <td>Rp {{ number_format((float) $item->harga_jual, 0, ',', '.') }}</td>
                                <td>{{ $item->diskon !== null ? 'Rp ' . number_format((float) $item->diskon, 0, ',', '.') : '—' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td class="penjualan-pusat__empty" colspan="4">Belum ada data barang.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalDataPelanggan" tabindex="-1" aria-labelledby="judulDataPelanggan" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content penjualan-pusat__modal">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title" id="judulDataPelanggan">Data Pelanggan</h2>
                    <p>Informasi pelanggan tersimpan di sistem.</p>
                </div>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table penjualan-pusat__table">
                        <thead>
                            <tr>
                                <th scope="col">Nama Pelanggan</th>
                                <th scope="col">Nomor Telepon</th>
                                <th scope="col">Alamat</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pelanggan as $customer)
                            <tr>
                                <td>{{ $customer->nama_pelanggan }}</td>
                                <td>{{ $customer->nomor_telepon }}</td>
                                <td>{{ $customer->alamat }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td class="penjualan-pusat__empty" colspan="3">Belum ada data pelanggan.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection