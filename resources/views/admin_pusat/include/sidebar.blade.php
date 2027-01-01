<nav class="material-sidebar" id="sidenavAccordion" aria-label="Navigasi Admin Pusat">
    @php
        $role = auth()->user()?->role;
        $isDireksi = $role === \App\Models\User::ROLE_DIREKSI;
        $isHrPusat = $role === \App\Models\User::ROLE_HR_PUSAT;
    @endphp

    <a class="material-brand" href="{{ url('admin_pusat') }}">
        <span class="material-brand__mark"><i class="fa-solid fa-layer-group"></i></span>
        <span>HRIS<strong>+</strong></span>
    </a>

    <div class="material-menu">
        <div class="material-menu__group">
            <span class="material-menu__label">Utama</span>
            <a class="material-nav-link {{ request()->is('admin_pusat') ? 'active' : '' }}" href="{{ url('admin_pusat') }}">
                <i class="fa-solid fa-house"></i><span>Dashboard</span>
            </a>
        </div>

        <div class="material-menu__group">
            <span class="material-menu__label">SDM &amp; Operasional</span>
            <a class="material-nav-link {{ request()->is('karyawan_pusat') ? 'active' : '' }}" href="{{ url('karyawan_pusat') }}">
                <i class="fa-solid fa-users"></i><span>Karyawan</span>
            </a>
            <a class="material-nav-link {{ request()->is('absensi_pusat') ? 'active' : '' }}" href="{{ url('absensi_pusat') }}">
                <i class="fa-solid fa-calendar-check"></i><span>Absensi</span>
            </a>
            <a class="material-nav-link {{ request()->is('penilaian_pusat') ? 'active' : '' }}" href="{{ url('penilaian_pusat') }}">
                <i class="fa-solid fa-ranking-star"></i><span>Penilaian Kinerja</span>
            </a>
        </div>

        <div class="material-menu__group">
            <span class="material-menu__label">Keuangan &amp; Bisnis</span>
            <a class="material-nav-link {{ request()->is('gaji_pusat') ? 'active' : '' }}" href="{{ url('gaji_pusat') }}">
                <i class="fa-solid fa-file-invoice-dollar"></i><span>Gaji</span>
            </a>
            @if($isDireksi)
            <a class="material-nav-link {{ request()->is('cabang_pusat') ? 'active' : '' }}" href="{{ url('cabang_pusat') }}">
                <i class="fa-solid fa-building"></i><span>Cabang</span>
            </a>
            <a class="material-nav-link {{ request()->is('penjualan_pusat') ? 'active' : '' }}" href="{{ url('penjualan_pusat') }}">
                <i class="fa-solid fa-basket-shopping"></i><span>Penjualan</span>
            </a>
            @endif
        </div>

        <div class="material-menu__group">
            <span class="material-menu__label">Komunikasi</span>
            <a class="material-nav-link {{ request()->is('masukan_pusat') ? 'active' : '' }}" href="{{ url('masukan_pusat') }}">
                <i class="fa-solid fa-message"></i><span>Masukan</span>
            </a>
        </div>

        @if($isHrPusat)
            <div class="material-menu__group">
                <a class="material-nav-link {{ request()->is('karyawan*') ? 'active' : '' }}" href="{{ route('karyawan.portal.dashboard') }}">
                    <i class="fa-solid fa-user"></i><span>Masuk Sebagai Karyawan</span>
                </a>
            </div>
        @endif
    </div>

    <div class="material-sidebar__footer">
        <a class="material-nav-link material-nav-link--logout" href="{{ url('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
            <i class="fa-solid fa-right-from-bracket"></i><span>Log Out</span>
        </a>
        <form id="logout-form" action="{{ url('logout') }}" method="POST" class="d-none">
            @csrf
        </form>
    </div>
</nav>
