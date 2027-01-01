<nav class="material-sidebar" id="sidenavAccordion" aria-label="Navigasi Karyawan">
    @php
        $isKaryawanSales = auth()->user()?->role === \App\Models\User::ROLE_KARYAWAN_SALES;
    @endphp

    <a class="material-brand" href="{{ url('karyawan') }}">
        <span class="material-brand__mark"><i class="fa-solid fa-layer-group"></i></span>
        <span>HRIS<strong>+</strong></span>
    </a>

    <div class="material-menu">
        <div class="material-menu__group">
            <span class="material-menu__label">Utama</span>
            <a class="material-nav-link {{ request()->is('karyawan') ? 'active' : '' }}" href="{{ url('karyawan') }}">
                <i class="fa-solid fa-house"></i><span>Dashboard</span>
            </a>
        </div>

        <div class="material-menu__group">
            <span class="material-menu__label">Aktivitas</span>
            <a class="material-nav-link {{ request()->is('karyawan/gaji') ? 'active' : '' }}" href="{{ url('karyawan/gaji') }}">
                <i class="fa-solid fa-file-invoice-dollar"></i><span>Gaji</span>
            </a>
            <a class="material-nav-link {{ request()->is('karyawan/presensi') ? 'active' : '' }}" href="{{ url('karyawan/presensi') }}">
                <i class="fa-solid fa-calendar-check"></i><span>Presensi</span>
            </a>
            @if($isKaryawanSales)
                <a class="material-nav-link {{ request()->is('karyawan/penjualan') ? 'active' : '' }}" href="{{ url('karyawan/penjualan') }}">
                    <i class="fa-solid fa-basket-shopping"></i><span>Penjualan</span>
                </a>
            @endif
            <a class="material-nav-link {{ request()->is('karyawan/penilaian-kinerja') ? 'active' : '' }}" href="{{ url('karyawan/penilaian-kinerja') }}">
                <i class="fa-solid fa-ranking-star"></i><span>Penilaian Kinerja</span>
            </a>
        </div>

        <div class="material-menu__group">
            <span class="material-menu__label">Komunikasi</span>
            <a class="material-nav-link {{ request()->is('karyawan/masukan') ? 'active' : '' }}" href="{{ url('karyawan/masukan') }}">
                <i class="fa-solid fa-message"></i><span>Masukan</span>
            </a>
        </div>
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
