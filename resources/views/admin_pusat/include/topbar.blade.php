<nav class="sb-topnav bg--primary navbar navbar-expand navbar-dark border-end">
    <!-- Navbar Brand-->
    <a class="navbar-brand ps-3" href="{{ url('admin_pusat') }}">
        <img
            class="navbar-brand__logo"
            src="{{ asset('assets/LOGOHRIS.svg') }}"
            alt="Gadjihan" />
    </a>

    <!-- Sidebar Toggle-->
    <button class="btn btn-link btn-sm order-1 order-lg-0 me-4 me-lg-0 border border-2 rounded-3 custom-toggle-btn" id="sidebarToggle" href="#!">
        <i class="fas fa-bars text-white"></i>
    </button>

    <!-- Informasi Cabang & Tanggal (Menggantikan form kosong) -->
    <div class="d-flex ms-auto align-items-center text-white me-3">

        <div class="dropdown me-3">
            <a href="#" class="topbar-branch-label text-white text-decoration-none small fw-medium dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                @if (request()->routeIs('absensi.index','karyawan.index') && isset($kantors))
                @php
                $selectedKantor = $kantors->firstWhere('id_kantor', request('kantor'));
                @endphp
                {{ $selectedKantor->nama_kantor ?? 'Semua Cabang' }}
                @else
                PT Maju Jaya (Bandung)
                @endif
            </a>
            <ul class="dropdown-menu">
                @if (request()->routeIs('absensi.index', 'karyawan.index') && isset($kantors))
                @php
                $branchRoute = request()->routeIs('absensi.index') ? 'absensi.index' : 'karyawan.index';
                $branchQuery = request()->except(['kantor', 'page']);
                @endphp
                <li>
                    <a class="dropdown-item" href="{{ route($branchRoute, $branchQuery) }}">
                        Semua Cabang
                    </a>
                </li>
                @foreach ($kantors as $kantor)
                <li>
                    <a
                        class="dropdown-item"
                        href="{{ route($branchRoute, array_merge($branchQuery, ['kantor' => $kantor->id_kantor])) }}">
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


        <div class="me-3">
            <span id="current-timestamp" class="text-white text-decoration-none small fw-medium ms-3">
                11 Nov 2026
            </span>
        </div>

        <!-- Navbar User Dropdown-->
        <ul class="navbar-nav ms-md-0 me-3 me-lg-4">
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" id="navbarDropdown" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fa-solid fa-circle-user fa-2x"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                    <li><a class="dropdown-item" href="#!">Settings</a></li>
                    <li><a class="dropdown-item" href="#!">Activity Log</a></li>
                    <li>
                        <hr class="dropdown-divider" />
                    </li>
                    <li><a class="dropdown-item" href="{{ url('logout') }}">Logout</a></li>
                </ul>
            </li>
        </ul>
    </div>
</nav>