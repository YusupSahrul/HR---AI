<header class="material-topbar sb-topnav">
    <div class="material-topbar__left">
        <button class="material-collapse" id="sidebarToggle" type="button" aria-label="Buka atau tutup navigasi">
            <i class="fa-solid fa-bars"></i>
        </button>
        <span>Pages</span>
        <i class="fa-solid fa-chevron-right material-breadcrumb-separator"></i>
        @php
            $breadcrumbTitle = match (true) {
                request()->is('karyawan') => 'Dashboard',
                request()->is('karyawan/gaji') => 'Gaji',
                request()->is('karyawan/presensi') => 'Presensi',
                request()->is('karyawan/penjualan') => 'Penjualan',
                request()->is('karyawan/penilaian-kinerja') => 'Penilaian Kinerja',
                request()->is('karyawan/masukan') => 'Masukan',
                default => 'Karyawan',
            };
        @endphp
        <strong>{{ $breadcrumbTitle }}</strong>
    </div>

    <div class="material-topbar__right">
        <label class="material-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" placeholder="Cari..." aria-label="Cari">
        </label>

        <span class="material-date" id="current-timestamp">24 Des 2026</span>

        <div class="dropdown">
            <a class="material-profile dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu profil">
                <i class="fa-solid fa-circle-user"></i>
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                <li><a class="dropdown-item" href="#!">Settings</a></li>
                <li><a class="dropdown-item" href="#!">Activity Log</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="{{ url('logout') }}">Logout</a></li>
            </ul>
        </div>
    </div>
</header>
