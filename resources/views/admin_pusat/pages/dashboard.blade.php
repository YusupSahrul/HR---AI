@extends('admin_pusat.layouts.app')

@section('content')
<div class="material-dashboard">
    <div class="material-dashboard__heading">
        <div>
            <h1>Dashboard</h1>
            <p>Ringkasan informasi dan performa perusahaan.</p>
        </div>
    </div>

    <section class="material-kpi-grid" aria-label="Ringkasan perusahaan">
        <article class="material-kpi">
            <div class="material-kpi__copy">
                <span>Total Karyawan</span>
                <strong>{{ number_format($totalKaryawan) }}</strong>
                <small><i class="fa-solid fa-users"></i> Data karyawan terdaftar</small>
            </div>
            <span class="material-kpi__icon"><i class="fa-solid fa-users"></i></span>
        </article>
        <article class="material-kpi">
            <div class="material-kpi__copy">
                <span>Total Order</span>
                <strong>{{ number_format($totalOrder) }}</strong>
                <small><i class="fa-solid fa-arrow-trend-up"></i> Seluruh cabang</small>
            </div>
            <span class="material-kpi__icon material-kpi__icon--light"><i class="fa-solid fa-basket-shopping"></i></span>
        </article>
        <article class="material-kpi">
            <div class="material-kpi__copy">
                <span>Cabang Aktif</span>
                <strong>{{ count($cabangLabels) }}</strong>
                <small><i class="fa-solid fa-location-dot"></i> Dalam pemantauan</small>
            </div>
            <span class="material-kpi__icon material-kpi__icon--light"><i class="fa-solid fa-building"></i></span>
        </article>
        <article class="material-kpi">
            <div class="material-kpi__copy">
                <span>Rata-rata Kinerja</span>
                <strong>{{ $rataRataKinerja }}<em>/10</em></strong>
                <small><i class="fa-solid fa-chart-line"></i> Skor berdasarkan presensi</small>
            </div>
            <span class="material-kpi__icon"><i class="fa-solid fa-ranking-star"></i></span>
        </article>
    </section>

    <section class="material-chart-grid" aria-label="Analitik perusahaan">
        <article class="material-chart-card">
            <header class="material-chart-card__header">
                <h2>Komposisi Karyawan</h2>
                <p>Distribusi karyawan berdasarkan peran</p>
            </header>
            <div class="material-chart-card__chart material-chart-card__chart--donut">
                <canvas
                    id="employeeDoughnutChart"
                    data-sales-percent="{{ $salesPercentage }}"
                    data-admin-percent="{{ $adminPercentage }}"
                    data-sales-count="{{ $salesCount }}"
                    data-admin-count="{{ $adminCount }}"
                    data-total-count="{{ $totalKaryawan }}">
                </canvas>
                <div class="material-donut-center">
                    <strong>{{ number_format($totalKaryawan) }}</strong>
                    <span>Karyawan</span>
                </div>
            </div>
            <div class="material-chart-legend">
                <div><span class="material-legend-dot material-legend-dot--sales"></span><span>Sales</span><strong>{{ $salesCount }}</strong><small>{{ $salesPercentage }}%</small></div>
                <div><span class="material-legend-dot material-legend-dot--admin"></span><span>Admin</span><strong>{{ $adminCount }}</strong><small>{{ $adminPercentage }}%</small></div>
            </div>
            <footer class="material-chart-card__footer">
                <span><i class="fa-regular fa-clock"></i> Diperbarui baru saja</span>
                <a href="{{ url('karyawan_pusat') }}">Detail <i class="fa-solid fa-arrow-right"></i></a>
            </footer>
        </article>

        <article class="material-chart-card">
            <header class="material-chart-card__header">
                <h2>Performa Order Per-Cabang</h2>
                <p>Jumlah transaksi pada setiap lokasi</p>
            </header>
            <div class="material-chart-card__chart">
                <canvas
                    id="orderPerCabangChart"
                    data-labels='@json($cabangLabels)'
                    data-values='@json($orderCounts)'
                    data-total="{{ $totalOrder }}">
                </canvas>
                @if ($totalOrder == 0)
                    <div class="material-chart-empty">
                        <i class="fa-solid fa-chart-column"></i>
                        <strong>Belum ada order</strong>
                        <span>Transaksi cabang akan tampil di sini.</span>
                    </div>
                @endif
            </div>
            <footer class="material-chart-card__footer">
                <span><i class="fa-regular fa-clock"></i> {{ $totalOrder > 0 ? 'Data transaksi cabang' : 'Belum ada order tercatat' }}</span>
                <a href="{{ url('penjualan_pusat') }}">Penjualan <i class="fa-solid fa-arrow-right"></i></a>
            </footer>
        </article>

        <article class="material-chart-card">
            <header class="material-chart-card__header">
                <h2>Ringkasan Kinerja &amp; Masukan</h2>
                <p>Skor kinerja dan catatan dari cabang</p>
            </header>
            <div class="material-chart-card__chart">
                <canvas
                    id="performaKaryawanChart"
                    data-labels='@json($karyawanLabels)'
                    data-values='@json($kinerjaScores)'
                    data-avg="{{ $rataRataKinerja }}">
                </canvas>
            </div>
            <div class="material-feedback-summary">
                @foreach ($feedbackList as $item)
                    @if ($loop->first)
                        <i class="{{ $item['icon'] }}"></i>
                        <span>{{ $item['deskripsi'] }}</span>
                    @endif
                @endforeach
            </div>
            <footer class="material-chart-card__footer">
                <span><i class="fa-regular fa-clock"></i> {{ count($feedbackList) }} ringkasan masukan</span>
                <a href="{{ url('masukan_pusat') }}">Masukan <i class="fa-solid fa-arrow-right"></i></a>
            </footer>
        </article>
    </section>
</div>
@endsection
