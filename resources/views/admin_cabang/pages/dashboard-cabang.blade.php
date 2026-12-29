@extends('admin_cabang.layouts.app')

@section('content')
<div class="dashboard-wrapper branch-dashboard">
    <div class="container-fluid px-4 py-4">
        <header class="branch-dashboard__header">
            <div>
                <h1>Dashboard</h1>
                <p>Ringkasan dan akses cepat untuk kegiatan cabang Anda.</p>
            </div>
            <span class="branch-dashboard__location">
                <i class="fa-solid fa-location-dot"></i>
                PT Maju Jaya (Bandung)
            </span>
        </header>

        <section class="branch-shortcut-grid" aria-label="Akses cepat">
            <a class="branch-shortcut" href="{{ url('karyawan_cabang') }}">
                <span class="branch-shortcut__icon"><i class="fa-solid fa-users"></i></span>
                <span class="branch-shortcut__copy">
                    <strong>Data Karyawan</strong>
                    <small>Lihat dan kelola informasi tim cabang.</small>
                </span>
                <i class="fa-solid fa-arrow-right branch-shortcut__arrow"></i>
            </a>
            <a class="branch-shortcut" href="{{ url('absensi_cabang') }}">
                <span class="branch-shortcut__icon"><i class="fa-solid fa-calendar-check"></i></span>
                <span class="branch-shortcut__copy">
                    <strong>Absensi</strong>
                    <small>Pantau kehadiran dan aktivitas harian.</small>
                </span>
                <i class="fa-solid fa-arrow-right branch-shortcut__arrow"></i>
            </a>
            <a class="branch-shortcut" href="{{ url('gaji_cabang') }}">
                <span class="branch-shortcut__icon"><i class="fa-solid fa-file-invoice-dollar"></i></span>
                <span class="branch-shortcut__copy">
                    <strong>Informasi Gaji</strong>
                    <small>Akses ringkasan informasi penggajian.</small>
                </span>
                <i class="fa-solid fa-arrow-right branch-shortcut__arrow"></i>
            </a>
            <a class="branch-shortcut" href="{{ url('masukan_cabang') }}">
                <span class="branch-shortcut__icon"><i class="fa-solid fa-message"></i></span>
                <span class="branch-shortcut__copy">
                    <strong>Masukan</strong>
                    <small>Tinjau dan tindak lanjuti masukan tim.</small>
                </span>
                <i class="fa-solid fa-arrow-right branch-shortcut__arrow"></i>
            </a>
        </section>
    </div>
</div>
@endsection