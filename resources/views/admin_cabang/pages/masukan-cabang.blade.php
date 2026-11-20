@extends('admin_cabang.layouts.app')

@section('content')
<div class="dashboard-wrapper">
    <div class="container-fluid px-4 py-4">
        <!-- Header Halaman Masukan -->
        <div class="masukan-page-header d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div>
                <h1 class="masukan-page-title">Masukan & Kritik Saran Cabang</h1>
                <p class="masukan-page-desc">Kelola dan pantau seluruh kendala, kritik operasional, serta saran dari seluruh kantor cabang.</p>
            </div>
            <a href="{{ url('admin_pusat') }}" class="btn-back-dashboard">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Dashboard
            </a>
        </div>

        @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif
        @if (session('info'))
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif

        <!-- 4 Metric Cards Ringkasan -->
        <div class="row g-4 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="masukan-metric-card">
                    <div>
                        <p class="masukan-metric-title">Total Masukan</p>
                        <h3 class="masukan-metric-value">{{ $totalMasukan }}</h3>
                    </div>
                    <div class="masukan-metric-icon">
                        <i class="fa-solid fa-comments"></i>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="masukan-metric-card">
                    <div>
                        <p class="masukan-metric-title">Kendala / Masalah</p>
                        <h3 class="masukan-metric-value">{{ $totalMasalah }}</h3>
                    </div>
                    <div class="masukan-metric-icon masukan-metric-icon--warning">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="masukan-metric-card">
                    <div>
                        <p class="masukan-metric-title">Saran & Ide</p>
                        <h3 class="masukan-metric-value">{{ $totalSaran }}</h3>
                    </div>
                    <div class="masukan-metric-icon masukan-metric-icon--idea">
                        <i class="fa-solid fa-lightbulb"></i>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="masukan-metric-card">
                    <div>
                        <p class="masukan-metric-title">Kritik Operasional</p>
                        <h3 class="masukan-metric-value">{{ $totalKritik }}</h3>
                    </div>
                    <div class="masukan-metric-icon masukan-metric-icon--critique">
                        <i class="fa-solid fa-comment-dots"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Search Card -->
        <div class="masukan-filter-card mb-4">
            <form action="{{ url('masukan_pusat') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                    <label for="q" class="form-label masukan-filter-label">Cari Masukan / Pengirim</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </span>
                        <input type="text" name="q" id="q" class="form-control border-start-0 ps-0" style="font-size: 14px;"
                            placeholder="masalah, kritik, saran, nama karyawan..."
                            value="{{ request('q') }}">
                    </div>
                </div>
                <div class="col-12 col-md-3">
                    <label for="kantor" class="form-label masukan-filter-label">Filter Kantor / Cabang</label>
                    <select name="kantor" id="kantor" class="form-select" style="font-size: 14px;">
                        <option value="">-- Semua Kantor / Cabang --</option>
                        @foreach ($kantorList as $k)
                        <option value="{{ $k->id_kantor }}" {{ request('kantor') == $k->id_kantor ? 'selected' : '' }}>
                            {{ $k->nama_kantor }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label for="status" class="form-label masukan-filter-label">Status Masukan</label>
                    <select name="status" id="status" class="form-select" style="font-size: 14px;">
                        <option value="">-- Semua Status --</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Belum Selesai</option>
                        <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-masukan-filter flex-fill">
                        <i class="fa-solid fa-filter me-1"></i> Filter
                    </button>
                    @if (request()->hasAny(['q', 'kantor', 'status']))
                    <a href="{{ url('masukan_pusat') }}" class="btn btn-masukan-reset" title="Reset Filter">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Data Masukan & Kritik Saran -->
        <div class="masukan-table-card">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <h2 class="dashboard-card__title">Masukan dari Cabang</h2>
                <div class="stat-badge">
                    <span class="stat-badge__label">Ditampilkan:</span>
                    <strong class="stat-badge__value">{{ $masukanList->count() }} Data</strong>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table masukan-table align-middle">
                    <thead>
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th style="width: 170px;">Kantor Cabang</th>
                            <th style="width: 150px;">Pengirim</th>
                            <th>Kendala / Masalah</th>
                            <th>Kritik</th>
                            <th>Saran</th>
                            <th style="width: 210px;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($masukanList as $index => $item)
                        <tr class="{{ in_array((string) ($item->status ?? 'pending'), ['selesai', '1'], true) ? 'masukan-row--selesai' : '' }}">
                            <td class="fw-bold text-muted">{{ $index + 1 }}</td>
                            <td>
                                <span class="branch-pill">
                                    <i class="fa-solid fa-building me-1"></i>
                                    {{ $item->nama_kantor ?? 'Pusat' }}
                                </span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $item->nama_karyawan ?? 'Anonim' }}</div>
                            </td>
                            <td>
                                @if ($item->masalah)
                                <div class="d-flex align-items-start gap-2">
                                    <i class="fa-solid fa-triangle-exclamation text-warning mt-1"></i>
                                    <span>{{ $item->masalah }}</span>
                                </div>
                                @else
                                <span class="text-muted fst-italic">-</span>
                                @endif
                            </td>
                            <td>
                                @if ($item->kritik)
                                <div class="d-flex align-items-start gap-2">
                                    <i class="fa-solid fa-comment-dots color--primary mt-1"></i>
                                    <span>{{ $item->kritik }}</span>
                                </div>
                                @else
                                <span class="text-muted fst-italic">-</span>
                                @endif
                            </td>
                            <td>
                                @if ($item->saran)
                                <div class="d-flex align-items-start gap-2">
                                    <i class="fa-solid fa-lightbulb text-success mt-1"></i>
                                    <span>{{ $item->saran }}</span>
                                </div>
                                @else
                                <span class="text-muted fst-italic">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                                    <button type="button" class="btn btn-sm btn-masukan-detail"
                                        data-bs-toggle="modal"
                                        data-bs-target="#detailModal{{ $item->id_komentar }}">
                                        <i class="fa-solid fa-eye me-1"></i> Detail
                                    </button>
                                    @if (in_array((string) ($item->status ?? 'pending'), ['selesai', '1'], true))
                                    <span class="masukan-status-badge">
                                        <i class="fa-solid fa-check me-1" aria-hidden="true"></i> Selesai
                                    </span>
                                    @else
                                    <form action="{{ route('masukan.selesai', $item->id_komentar) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-masukan-selesai"
                                            aria-label="Tandai masukan sebagai selesai">
                                            <i class="fa-solid fa-check me-1" aria-hidden="true"></i> Selesai
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        <!-- Modal Detail Masukan -->
                        <div class="modal fade" id="detailModal{{ $item->id_komentar }}" tabindex="-1" aria-labelledby="modalLabel{{ $item->id_komentar }}" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content modal-masukan-content">
                                    <div class="modal-header modal-masukan-header">
                                        <h5 class="modal-title fw-bold" id="modalLabel{{ $item->id_komentar }}">
                                            <i class="fa-solid fa-envelope-open-text me-2"></i> Detail Masukan Cabang
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body p-4">
                                        <div class="mb-3 d-flex align-items-center justify-content-between pb-3 border-bottom">
                                            <div>
                                                <small class="text-muted d-block">Asal Cabang</small>
                                                <strong class="color--primary fs-6">{{ $item->nama_kantor ?? 'Kantor Pusat' }}</strong>
                                            </div>
                                            <div class="text-end">
                                                <small class="text-muted d-block">Pengirim</small>
                                                <strong class="text-dark">{{ $item->nama_karyawan ?? 'Karyawan Cabang' }}</strong>
                                            </div>
                                        </div>

                                        <div class="modal-section mb-3">
                                            <h6 class="modal-section-title">
                                                <i class="fa-solid fa-triangle-exclamation text-warning me-1"></i> Masalah / Kendala
                                            </h6>
                                            <p class="modal-section-body">{{ $item->masalah ?: 'Tidak ada kendala spesifik yang dilaporkan.' }}</p>
                                        </div>

                                        <div class="modal-section mb-3">
                                            <h6 class="modal-section-title">
                                                <i class="fa-solid fa-comment-dots color--primary me-1"></i> Kritik Operasional
                                            </h6>
                                            <p class="modal-section-body">{{ $item->kritik ?: 'Tidak ada kritik yang dicatat.' }}</p>
                                        </div>

                                        <div class="modal-section mb-3">
                                            <h6 class="modal-section-title">
                                                <i class="fa-solid fa-lightbulb text-success me-1"></i> Saran & Rekomendasi
                                            </h6>
                                            <p class="modal-section-body">{{ $item->saran ?: 'Tidak ada saran yang dilampirkan.' }}</p>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="masukan-empty-state">
                                    <i class="fa-solid fa-inbox fa-3x text-muted mb-3 d-block"></i>
                                    <h5 class="fw-bold text-dark">Belum Ada Masukan</h5>
                                    <p class="text-muted small">Tidak ada kritik, keluhan, atau saran yang ditemukan untuk kriteria ini.</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection