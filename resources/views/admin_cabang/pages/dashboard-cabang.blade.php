@extends('admin_cabang.layouts.app')

@section('content')
<div class="dashboard-wrapper cabang-dashboard">
    <div class="container-fluid px-4 py-4">
        @if (!$kantor)
        <div class="alert alert-warning" role="alert">
            Akun pengguna belum terhubung ke cabang. Data dashboard belum dapat ditampilkan.
        </div>
        @endif

        <div class="row g-4">
            <div class="col-12 col-xl-6">
                <section class="dashboard-card cabang-dashboard-card" data-node-id="2051:146">
                    <div class="dashboard-card__header">
                        <h2 class="dashboard-card__title">Jumlah Karyawan</h2>
                    </div>
                    <div class="dashboard-card__body">
                        <div class="cabang-employee-summary">
                            <div class="cabang-employee-legend">
                                <p class="cabang-employee-total">
                                    Total Karyawan: <strong>{{ $totalKaryawan }}</strong>
                                </p>
                                <div class="cabang-employee-legend-item">
                                    <span class="cabang-employee-dot cabang-employee-dot--admin" aria-hidden="true"></span>
                                    <span>Admin: {{ $adminCount }} ({{ $adminPercentage }}%)</span>
                                </div>
                                <div class="cabang-employee-legend-item">
                                    <span class="cabang-employee-dot cabang-employee-dot--sales" aria-hidden="true"></span>
                                    <span>Sales: {{ $salesCount }} ({{ $salesPercentage }}%)</span>
                                </div>
                            </div>
                            <div class="employee-chart-container">
                                <canvas id="employeeDoughnutChart"
                                    data-sales-percent="{{ $salesPercentage }}"
                                    data-admin-percent="{{ $adminPercentage }}"
                                    data-sales-count="{{ $salesCount }}"
                                    data-admin-count="{{ $adminCount }}"
                                    data-total-count="{{ $totalKaryawan }}"
                                    aria-label="Komposisi karyawan cabang">
                                </canvas>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-12 col-xl-6">
                <section class="dashboard-card cabang-dashboard-card" data-node-id="2051:147">
                    <div class="dashboard-card__header">
                        <h2 class="dashboard-card__title">Performa Order Karyawan</h2>
                    </div>
                    <div class="dashboard-card__body">
                        <div class="order-chart-container">
                            <canvas id="orderPerCabangChart"
                                data-labels="{{ json_encode($orderLabels) }}"
                                data-values="{{ json_encode($orderCounts) }}"
                                aria-label="Jumlah order per karyawan di {{ $kantor->nama_kantor ?? 'cabang' }}">
                            </canvas>
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-12 col-xl-6">
                <section class="dashboard-card cabang-dashboard-card" data-node-id="2051:125">
                    <div class="dashboard-card__header">
                        <h2 class="dashboard-card__title">Kinerja Karyawan</h2>
                    </div>
                    <div class="dashboard-card__body">
                        <div class="kinerja-chart-container">
                            <canvas id="performaKaryawanChart"
                                data-labels="{{ json_encode($karyawanLabels) }}"
                                data-values="{{ json_encode($kinerjaScores) }}"
                                aria-label="Rata-rata jam kerja per karyawan di {{ $kantor->nama_kantor ?? 'cabang' }}">
                            </canvas>
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-12 col-xl-6">
                <section class="dashboard-card cabang-dashboard-card" data-node-id="2051:176">
                    <div class="dashboard-card__header">
                        <h2 class="dashboard-card__title">Masukan</h2>
                    </div>
                    <div class="dashboard-card__body">
                        <div class="cabang-feedback-list">
                            @forelse ($feedbackList as $item)
                            <article class="cabang-feedback-item" aria-label="{{ $item['kategori'] }} dari {{ $item['nama_karyawan'] }}">
                                <div class="cabang-feedback-employee">
                                    <span>Karyawan:</span>
                                    <strong>{{ $item['nama_karyawan'] }}</strong>
                                </div>
                                <div class="cabang-feedback-content">
                                    <p class="cabang-feedback-message">{{ $item['pesan'] }}</p>
                                    <span class="cabang-feedback-status {{ $item['selesai'] ? 'cabang-feedback-status--done' : '' }}">
                                        {{ $item['status'] }}
                                    </span>
                                </div>
                            </article>
                            @empty
                            <p class="cabang-feedback-empty">Belum ada masukan dari karyawan cabang.</p>
                            @endforelse
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
</div>
@endsection
