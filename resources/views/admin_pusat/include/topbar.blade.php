<header class="material-topbar sb-topnav">
    <div class="material-topbar__left">
        <button class="material-collapse" id="sidebarToggle" type="button" aria-label="Buka atau tutup navigasi">
            <i class="fa-solid fa-bars"></i>
        </button>
        <span>Pages</span>
        <i class="fa-solid fa-chevron-right material-breadcrumb-separator"></i>
        @php
            $breadcrumbTitle = match (true) {
                request()->routeIs('admin_pusat.dashboard') || request()->is('admin_pusat') => 'Dashboard',
                request()->routeIs('karyawan.*') || request()->is('karyawan_pusat*') => 'Karyawan',
                request()->routeIs('absensi.*') || request()->is('absensi_pusat*') => 'Absensi',
                request()->is('penilaian_pusat') => 'Penilaian Kinerja',
                request()->is('gaji_pusat') => 'Gaji',
                request()->is('cabang_pusat') => 'Cabang',
                request()->routeIs('admin_pusat.penjualan') || request()->is('penjualan_pusat') => 'Penjualan',
                request()->is('masukan_pusat') => 'Masukan',
                default => 'Admin Pusat',
            };
        @endphp
        <strong>{{ $breadcrumbTitle }}</strong>
    </div>

    <div class="material-topbar__right">
        <label class="material-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" placeholder="Cari..." aria-label="Cari">
        </label>

        <div class="dropdown">
            <a class="material-branch dropdown-toggle" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                @if (request()->routeIs('absensi.index', 'karyawan.index') && isset($kantors))
                    @php
                        $selectedKantor = $kantors->firstWhere('id_kantor', request('kantor'));
                    @endphp
                    {{ $selectedKantor->nama_kantor ?? 'Semua Cabang' }}
                @else
                    PT Maju Jaya (Bandung)
                @endif
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
                @if (request()->routeIs('absensi.index', 'karyawan.index') && isset($kantors))
                    @php
                        $branchRoute = request()->routeIs('absensi.index') ? 'absensi.index' : 'karyawan.index';
                        $branchQuery = request()->except(['kantor', 'page']);
                    @endphp
                    <li>
                        <a class="dropdown-item" href="{{ route($branchRoute, $branchQuery) }}">Semua Cabang</a>
                    </li>
                    @foreach ($kantors as $kantor)
                        <li>
                            <a class="dropdown-item" href="{{ route($branchRoute, array_merge($branchQuery, ['kantor' => $kantor->id_kantor])) }}">
                                {{ $kantor->nama_kantor }}
                            </a>
                        </li>
                    @endforeach
                @else
                    <li><a class="dropdown-item" href="#!">Bandung (Pusat)</a></li>
                    <li><a class="dropdown-item" href="#!">Cabang Lain</a></li>
                @endif
            </ul>
        </div>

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
