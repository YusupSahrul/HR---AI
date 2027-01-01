<nav class="material-sidebar" id="sidenavAccordion" aria-label="Navigasi Admin Cabang">
    @php
        $isAdminPenjualan = auth()->user()?->role === \App\Models\User::ROLE_ADMIN_PENJUALAN;
    @endphp

    <a class="material-brand" href="{{ $isAdminPenjualan ? url('penjualan_cabang') : url('admin_cabang') }}">
        <span class="material-brand__mark"><i class="fa-solid fa-layer-group"></i></span>
        <span>HRIS<strong>+</strong></span>
    </a>

    <div class="material-menu">
        @unless($isAdminPenjualan)
        <div class="material-menu__group">
            <span class="material-menu__label">Utama</span>
            <a class="material-nav-link {{ request()->is('admin_cabang') ? 'active' : '' }}" href="{{ url('admin_cabang') }}">
                <i class="fa-solid fa-house"></i><span>Dashboard</span>
            </a>
        </div>

        <div class="material-menu__group">
            <span class="material-menu__label">SDM &amp; Operasional</span>
            <a class="material-nav-link {{ request()->is('karyawan_cabang') ? 'active' : '' }}" href="{{ url('karyawan_cabang') }}">
                <i class="fa-solid fa-users"></i><span>Karyawan</span>
            </a>
            <a class="material-nav-link {{ request()->is('absensi_cabang') ? 'active' : '' }}" href="{{ url('absensi_cabang') }}">
                <i class="fa-solid fa-calendar-check"></i><span>Absensi</span>
            </a>
            <a class="material-nav-link {{ request()->is('penilaian_cabang') ? 'active' : '' }}" href="{{ url('penilaian_cabang') }}">
                <i class="fa-solid fa-ranking-star"></i><span>Penilaian Kinerja</span>
            </a>
        </div>
        @endunless

        <div class="material-menu__group">
            @unless($isAdminPenjualan)
            <span class="material-menu__label">Keuangan &amp; Bisnis</span>
            @endunless
            @unless($isAdminPenjualan)
            <a class="material-nav-link {{ request()->is('gaji_cabang') ? 'active' : '' }}" href="{{ url('gaji_cabang') }}">
                <i class="fa-solid fa-file-invoice-dollar"></i><span>Gaji</span>
            </a>
            @endunless
            @if($isAdminPenjualan)
                <a class="material-nav-link {{ request()->is('penjualan_cabang') ? 'active' : '' }}" href="{{ url('penjualan_cabang') }}">
                    <i class="fa-solid fa-basket-shopping"></i><span>Penjualan</span>
                </a>
            @endif
        </div>

        @unless($isAdminPenjualan)
        <div class="material-menu__group">
            <span class="material-menu__label">Komunikasi</span>
            <a class="material-nav-link {{ request()->is('masukan_cabang') ? 'active' : '' }}" href="{{ url('masukan_cabang') }}">
                <i class="fa-solid fa-message"></i><span>Masukan</span>
            </a>
        </div>
        @endunless

        <div class="material-menu__group">
            <a class="material-nav-link {{ request()->is('karyawan*') ? 'active' : '' }}" href="{{ route('karyawan.portal.dashboard') }}">
                <i class="fa-solid fa-user"></i><span>Masuk Sebagai Karyawan</span>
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
