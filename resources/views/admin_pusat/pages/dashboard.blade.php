@extends('admin_pusat.layouts.app')

@section('content')
<div class="dashboard-wrapper">
    <div class="container-fluid px-4 py-4">
        <div class="masukan-page-header d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div>
                <h1 class="masukan-page-title">Ringkasan Informasi Perusahaan</h1>
                <p class="masukan-page-desc">Ringkasan informasi penting tentang perusahaan.</p>
            </div>
        </div>
        <!-- Grid Dashboard Sesuai Konsep Layout Figma Node 12:45 -->
        <div class="row g-4">
            <!-- Kartu: Jumlah Karyawan (Figma Node 128:3) -->
            <div class="col-12 col-xl-6">
                <div class="dashboard-card" data-node-id="128:3">
                    <div class="dashboard-card__header d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <h2 class="dashboard-card__title">Jumlah Karyawan</h2>
                        <div class="stat-badge">
                            <span class="stat-badge__label">Total Karyawan:</span>
                            <strong class="stat-badge__value">{{ $totalKaryawan }}</strong>
                        </div>
                    </div>
                    <div class="dashboard-card__body">
                        <div class="employee-stats-container">
                            <!-- Sisi Kiri: Legend & Rincian Statistik -->
                            <div class="employee-legend">
                                <div class="legend-item">
                                    <span class="legend-badge legend-badge--sales"></span>
                                    <div class="legend-text-group">
                                        <span class="legend-label">Sales ({{ $salesPercentage }}%)</span>
                                        <span class="legend-count">{{ $salesCount }} Karyawan</span>
                                    </div>
                                </div>
                                <div class="legend-item">
                                    <span class="legend-badge legend-badge--admin"></span>
                                    <div class="legend-text-group">
                                        <span class="legend-label">Admin ({{ $adminPercentage }}%)</span>
                                        <span class="legend-count">{{ $adminCount }} Karyawan</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Sisi Kanan: Visual Doughnut Chart -->
                            <div class="employee-chart-container">
                                <canvas id="employeeDoughnutChart"
                                    data-sales-percent="{{ $salesPercentage }}"
                                    data-admin-percent="{{ $adminPercentage }}"
                                    data-sales-count="{{ $salesCount }}"
                                    data-admin-count="{{ $adminCount }}"
                                    data-total-count="{{ $totalKaryawan }}">
                                </canvas>
                            </div>
                        </div>
                    </div>
                    <div class="dashboard-card__footer">
                        <a href="{{ url('karyawan_pusat') }}" class="dashboard-card__cta-btn">
                            Lihat Detail Karyawan <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Kartu: Performa Order Per-Cabang (Figma Node 135:3) -->
            <div class="col-12 col-xl-6">
                <div class="dashboard-card" data-node-id="135:3">
                    <div class="dashboard-card__header d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <h2 class="dashboard-card__title">Performa Order Per-Cabang</h2>
                        <div class="stat-badge">
                            <span class="stat-badge__label">Total Order:</span>
                            <strong class="stat-badge__value">{{ $totalOrder }}</strong>
                        </div>
                    </div>
                    <div class="dashboard-card__body">
                        <div class="order-chart-container">
                            <canvas id="orderPerCabangChart"
                                data-labels="{{ json_encode($cabangLabels) }}"
                                data-values="{{ json_encode($orderCounts) }}"
                                data-total="{{ $totalOrder }}">
                            </canvas>
                        </div>
                    </div>
                    <div class="dashboard-card__footer">
                        <a href="{{ url('penjualan_pusat') }}" class="dashboard-card__cta-btn">
                            Lihat Data Penjualan <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Kartu: Performa Kinerja Karyawan (Figma Node 23:229) -->
            <div class="col-12 col-xl-6">
                <div class="dashboard-card" data-node-id="23:229">
                    <div class="dashboard-card__header d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <h2 class="dashboard-card__title">Performa Kinerja Karyawan</h2>
                        <div class="stat-badge">
                            <span class="stat-badge__label">Rata-rata Skor:</span>
                            <strong class="stat-badge__value">{{ $rataRataKinerja }}/10</strong>
                        </div>
                    </div>
                    <div class="dashboard-card__body">
                        <div class="kinerja-chart-container">
                            <canvas id="performaKaryawanChart"
                                data-labels="{{ json_encode($karyawanLabels) }}"
                                data-values="{{ json_encode($kinerjaScores) }}"
                                data-avg="{{ $rataRataKinerja }}">
                            </canvas>
                        </div>
                    </div>
                    <div class="dashboard-card__footer">
                        <a href="{{ url('penilaian_pusat') }}" class="dashboard-card__cta-btn">
                            Lihat Penilaian Kinerja <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Kartu: Kritik & Saran Cabang (Figma Node 147:3) -->
            <div class="col-12 col-xl-6">
                <div class="dashboard-card" data-node-id="147:3">
                    <div class="dashboard-card__header d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <h2 class="dashboard-card__title">Kritik & Saran Cabang</h2>
                        <div class="stat-badge">
                            <span class="stat-badge__label">Total Masukan:</span>
                            <strong class="stat-badge__value">{{ count($feedbackList) }}</strong>
                        </div>
                    </div>
                    <div class="dashboard-card__body">
                        <div class="feedback-list">
                            @foreach ($feedbackList as $item)
                            <div class="feedback-row">
                                <h3 class="feedback-category">{{ $item['kategori'] }}</h3>
                                <div class="feedback-detail">
                                    <div class="feedback-icon" aria-hidden="true">
                                        <i class="{{ $item['icon'] }}"></i>
                                    </div>
                                    <p class="feedback-text" title="{{ $item['deskripsi'] }}">
                                        {{ $item['deskripsi'] }}
                                    </p>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="dashboard-card__footer">
                        <a href="{{ url('masukan_pusat') }}" class="dashboard-card__cta-btn">
                            Lihat Semua Masukan <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection