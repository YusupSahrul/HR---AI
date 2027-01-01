@extends('admin_cabang.layouts.app')

@section('content')
<div class="dashboard-wrapper gaji-page">
    <div class="container-fluid px-4 py-4">
        <div class="gaji-content">
            @if ($isLocalGuest)
            <div class="alert alert-info" role="status">
                Mode pengembangan lokal: CRUD payroll tanpa login aktif. Data disimpan langsung ke database.
            </div>
            @elseif ($idKantor === null)
            <div class="alert alert-warning" role="alert">
                Akun pengguna belum terhubung ke cabang. Data gaji tidak dapat ditampilkan.
            </div>
            @endif

            @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
            @endif

            @if (isset($errors) && $errors->any())
            <div class="alert alert-danger" role="alert">
                {{ $errors->first() }}
            </div>
            @endif

            <section class="gaji-panel" aria-labelledby="gaji-list-title">
                <header class="gaji-panel__header gaji-panel__header--list">
                    <h1 id="gaji-list-title" class="gaji-panel__title">Daftar Gaji Karyawan</h1>
                    <form action="{{ route('admin_cabang.gaji') }}" method="GET" class="gaji-list-filters">
                        @if ($isLocalGuest)
                        <label class="visually-hidden" for="filter-kantor">Filter cabang</label>
                        <select id="filter-kantor" name="kantor" class="gaji-list-filter" onchange="this.form.submit()">
                            @foreach ($kantors as $kantor)
                            <option value="{{ $kantor->id_kantor }}" {{ (string) $idKantor === (string) $kantor->id_kantor ? 'selected' : '' }}>
                                {{ $kantor->nama_kantor }}
                            </option>
                            @endforeach
                        </select>
                        @endif
                        <label class="visually-hidden" for="filter-golongan">Filter golongan</label>
                        <select id="filter-golongan" name="golongan" class="gaji-list-filter" onchange="this.form.submit()">
                            <option value="">Semua Golongan</option>
                            @foreach ($golongans as $golongan)
                            <option value="{{ $golongan->id_golongan }}" {{ request('golongan') == $golongan->id_golongan ? 'selected' : '' }}>
                                {{ $golongan->nama_level }}
                            </option>
                            @endforeach
                        </select>
                        <label class="visually-hidden" for="filter-jabatan">Filter jabatan</label>
                        <select id="filter-jabatan" name="jabatan" class="gaji-list-filter" onchange="this.form.submit()">
                            <option value="">Semua Jabatan</option>
                            @foreach ($jabatans as $jabatan)
                            <option value="{{ $jabatan->id_jabatan }}" {{ request('jabatan') == $jabatan->id_jabatan ? 'selected' : '' }}>
                                {{ $jabatan->nama_jabatan }}
                            </option>
                            @endforeach
                        </select>
                    </form>
                </header>

                <div class="gaji-table-scroll">
                    <table class="gaji-table">
                        <thead>
                            <tr>
                                <th scope="col">Nama</th>
                                <th scope="col">Gaji Pokok</th>
                                <th scope="col">Bonus<br>Penjualan</th>
                                <th scope="col">Total<br>Tunjangan</th>
                                <th scope="col">Total<br>Potongan</th>
                                <th scope="col">Gaji Diterima</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($gajiKaryawan as $gaji)
                            <tr>
                                <td>{{ $gaji->nama_karyawan }}</td>
                                <td>Rp{{ number_format((float) $gaji->gaji_pokok, 0, ',', '.') }}</td>
                                <td>{{ (float) $gaji->bonus_penjualan > 0 ? 'Rp'.number_format((float) $gaji->bonus_penjualan, 0, ',', '.') : '-' }}</td>
                                <td>{{ (float) $gaji->total_tunjangan > 0 ? 'Rp'.number_format((float) $gaji->total_tunjangan, 0, ',', '.') : '-' }}</td>
                                <td>{{ (float) $gaji->total_potongan > 0 ? 'Rp'.number_format((float) $gaji->total_potongan, 0, ',', '.') : '-' }}</td>
                                <td>Rp{{ number_format((float) $gaji->gaji_diterima, 0, ',', '.') }}</td>
                                <td>
                                    <span class="gaji-status">
                                        @switch($gaji->status_gaji)
                                            @case('Paid')
                                                Diserahkan
                                                @break
                                            @case('Cancelled')
                                                Dibatalkan
                                                @break
                                            @case('Draft')
                                                Draft
                                                @break
                                            @default
                                                Tertunda
                                        @endswitch
                                    </span>
                                </td>
                                <td>
                                    <div class="gaji-actions">
                                        <button class="gaji-action gaji-action--download" type="button" aria-label="Unduh slip gaji {{ $gaji->nama_karyawan }}" title="Unduh slip gaji" {{ $isLocalGuest ? 'disabled' : '' }}>
                                            <i class="fa-solid fa-download" aria-hidden="true"></i>
                                        </button>
                                        <button class="gaji-action gaji-action--edit" type="button" aria-label="Edit gaji {{ $gaji->nama_karyawan }}" title="Edit gaji" data-bs-toggle="modal" data-bs-target="#editGaji{{ $gaji->id_gaji }}">
                                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                        </button>
                                        <form action="{{ route('admin_cabang.gaji.destroy', $gaji->id_gaji) }}" method="POST" onsubmit="return confirm('Hapus data gaji {{ $gaji->nama_karyawan }}?')">
                                            @csrf
                                            @method('DELETE')
                                            @if ($isLocalGuest)
                                            <input type="hidden" name="kantor" value="{{ $idKantor }}">
                                            @endif
                                            <button class="gaji-action gaji-action--delete" type="submit" aria-label="Hapus data gaji {{ $gaji->nama_karyawan }}" title="Hapus data gaji">
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td class="gaji-empty" colspan="8">
                                    Belum ada data gaji untuk periode {{ now()->translatedFormat('F Y') }}.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($gajiKaryawan->hasPages())
                <div class="gaji-pagination">
                    <p class="gaji-pagination__summary">
                        Menampilkan {{ $gajiKaryawan->firstItem() }} - {{ $gajiKaryawan->lastItem() }} dari {{ $gajiKaryawan->total() }} data gaji
                    </p>
                    <nav class="gaji-pagination__controls" aria-label="Pagination">
                        @if ($gajiKaryawan->onFirstPage())
                        <span class="gaji-pagination__button is-disabled" aria-disabled="true">&laquo; Sebelumnya</span>
                        @else
                        <a class="gaji-pagination__button" href="{{ $gajiKaryawan->previousPageUrl() }}" rel="prev">&laquo; Sebelumnya</a>
                        @endif

                        @if ($gajiKaryawan->hasMorePages())
                        <a class="gaji-pagination__button" href="{{ $gajiKaryawan->nextPageUrl() }}" rel="next">Berikutnya &raquo;</a>
                        @else
                        <span class="gaji-pagination__button is-disabled" aria-disabled="true">Berikutnya &raquo;</span>
                        @endif
                    </nav>
                </div>
                @endif
            </section>

            @foreach ($gajiKaryawan as $gaji)
            <div class="modal fade" id="editGaji{{ $gaji->id_gaji }}" tabindex="-1" aria-labelledby="editGajiTitle{{ $gaji->id_gaji }}" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-scrollable">
                    <div class="modal-content">
                        <form action="{{ route('admin_cabang.gaji.update', $gaji->id_gaji) }}" method="POST">
                            @csrf
                            @method('PUT')
                            @if ($isLocalGuest)
                            <input type="hidden" name="kantor" value="{{ $idKantor }}">
                            @endif
                            <div class="modal-header">
                                <h2 class="modal-title fs-5" id="editGajiTitle{{ $gaji->id_gaji }}">Edit Gaji Karyawan</h2>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body gaji-edit-form">
                                <div class="gaji-form__field">
                                    <label for="edit-nama-{{ $gaji->id_gaji }}">Nama</label>
                                    <select id="edit-nama-{{ $gaji->id_gaji }}" name="id_karyawan" required onchange="syncGajiEmployee(this, 'edit-jabatan-{{ $gaji->id_gaji }}', 'edit-golongan-{{ $gaji->id_gaji }}')">
                                        <option value="{{ $gaji->id_karyawan }}" data-jabatan="{{ $gaji->id_jabatan }}" data-golongan="{{ $gaji->id_golongan }}" selected>{{ $gaji->nama_karyawan }}</option>
                                        @foreach ($employees as $employee)
                                        @if ($employee->id_karyawan !== $gaji->id_karyawan)
                                        <option value="{{ $employee->id_karyawan }}" data-jabatan="{{ $employee->id_jabatan }}" data-golongan="{{ $employee->id_golongan }}">{{ $employee->nama_karyawan }}</option>
                                        @endif
                                        @endforeach
                                    </select>
                                </div>
                                <div class="gaji-form__field">
                                    <label for="edit-jabatan-{{ $gaji->id_gaji }}">Jabatan</label>
                                    <select id="edit-jabatan-{{ $gaji->id_gaji }}" disabled>
                                        @foreach ($jabatans as $jabatan)
                                        <option value="{{ $jabatan->id_jabatan }}" {{ $jabatan->id_jabatan == $gaji->id_jabatan ? 'selected' : '' }}>{{ $jabatan->nama_jabatan }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="gaji-form__field">
                                    <label for="edit-golongan-{{ $gaji->id_gaji }}">Golongan</label>
                                    <select id="edit-golongan-{{ $gaji->id_gaji }}" disabled>
                                        @foreach ($golongans as $golongan)
                                        <option value="{{ $golongan->id_golongan }}" {{ $golongan->id_golongan == $gaji->id_golongan ? 'selected' : '' }}>{{ $golongan->nama_level }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @include('admin_cabang.pages.partials.gaji-fields', ['gaji' => $gaji, 'prefix' => 'edit-'.$gaji->id_gaji])
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="gaji-button gaji-button--save">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            @endforeach

            <section class="gaji-panel gaji-add-panel" aria-labelledby="gaji-add-title">
                <header class="gaji-panel__header gaji-panel__header--add">
                    <h2 id="gaji-add-title" class="gaji-panel__title">Tambah Daftar Gaji Baru</h2>
                </header>
                <form class="gaji-form" action="{{ route('admin_cabang.gaji.store') }}" method="POST">
                    @csrf
                    @if ($isLocalGuest)
                    <input type="hidden" name="kantor" value="{{ $idKantor }}">
                    @endif
                    <div class="gaji-form__field">
                        <label for="gaji-nama">Pilih Nama</label>
                        <select id="gaji-nama" name="id_karyawan" required onchange="syncGajiEmployee(this, 'gaji-jabatan', 'gaji-golongan')">
                            <option value="" selected disabled></option>
                            @foreach ($employees as $employee)
                            <option value="{{ $employee->id_karyawan }}" data-jabatan="{{ $employee->id_jabatan }}" data-golongan="{{ $employee->id_golongan }}">
                                {{ $employee->nama_karyawan }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="gaji-form__field">
                        <label for="gaji-jabatan">Pilih Jabatan</label>
                        <select id="gaji-jabatan" disabled>
                            <option value="" selected></option>
                            @foreach ($jabatans as $jabatan)
                            <option value="{{ $jabatan->id_jabatan }}">{{ $jabatan->nama_jabatan }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="gaji-form__field">
                        <label for="gaji-golongan">Pilih Golongan</label>
                        <select id="gaji-golongan" disabled>
                            <option value="" selected></option>
                            @foreach ($golongans as $golongan)
                            <option value="{{ $golongan->id_golongan }}">{{ $golongan->nama_level }}</option>
                            @endforeach
                        </select>
                    </div>
                    @include('admin_cabang.pages.partials.gaji-fields', ['gaji' => null, 'prefix' => 'new'])
                    <div class="gaji-form__actions">
                        <button class="gaji-button gaji-button--save" type="submit">Simpan</button>
                        <button class="gaji-button gaji-button--reset" type="reset">Reset</button>
                    </div>
                    <p class="gaji-form__notice">
                        Aturan TER tidak digunakan. Gaji baru disimpan dengan status Draft secara default.
                    </p>
                </form>
            </section>
        </div>
    </div>
</div>

<script>
    function syncGajiEmployee(select, jabatanId, golonganId) {
        const selected = select.options[select.selectedIndex];
        const jabatan = document.getElementById(jabatanId);
        const golongan = document.getElementById(golonganId);

        jabatan.value = selected.dataset.jabatan || '';
        golongan.value = selected.dataset.golongan || '';
    }
</script>
@endsection
