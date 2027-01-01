@extends('admin_pusat.layouts.app')

@section('content')
@vite('resources/css/karyawan_admin_pusat.css')
@vite('resources/js/karyawan-create.js')
@vite('resources/js/karyawan-history.js')
<div class="karyawan-page">

    {{-- ALERT SUCCESS --}}

    @if(session('success'))

    <div class="alert-success">
        {{ session('success') }}
    </div>

    @endif

    @if(session('error'))
    <div class="alert-danger" role="alert">
        {{ session('error') }}
    </div>
    @endif


    {{-- ALERT ERROR --}}

    @if($errors->any())

    <div class="alert-danger">

        <strong>Terjadi kesalahan:</strong>

        <ul>

            @foreach($errors->all() as $error)

            <li>
                {{ $error }}
            </li>

            @endforeach

        </ul>

    </div>

    @endif


    {{-- =====================================================
         DAFTAR KARYAWAN
    ====================================================== --}}

    <div class="masukan-page-header d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
            <h1 class="masukan-page-title">Kelola & Pantau Seluruh Karyawan</h1>
            <p class="masukan-page-desc">Kelola dan pantau seluruh karyawan yang ada di perusahaan dengan satu halaman</p>
        </div>
        <a href="{{ url('admin_pusat') }}" class="btn-back-dashboard">
            <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Dashboard
        </a>
    </div>

    <div class="karyawan-card">

        <div class="green-header">

            <h2>
                Daftar Karyawan
            </h2>


            <form
                action="{{ route('karyawan.index') }}"
                method="GET"
                class="filter-area">

                @if(request('kantor'))
                <input type="hidden" name="kantor" value="{{ request('kantor') }}">
                @endif

                {{-- FILTER JABATAN --}}

                <select
                    name="jabatan"
                    onchange="this.form.submit()">

                    <option value="">
                        Semua Jabatan
                    </option>

                    @foreach($jabatans as $jabatan)

                    <option
                        value="{{ $jabatan->id_jabatan }}"
                        {{ request('jabatan') == $jabatan->id_jabatan ? 'selected' : '' }}>
                        {{ $jabatan->nama_jabatan }}
                    </option>

                    @endforeach

                </select>


                {{-- FILTER LEVEL / GOLONGAN --}}

                <select
                    name="golongan"
                    onchange="this.form.submit()">

                    <option value="">
                        Semua Golongan
                    </option>

                    @foreach($golongans as $golongan)

                    <option
                        value="{{ $golongan->id_golongan }}"
                        {{ request('golongan') == $golongan->id_golongan ? 'selected' : '' }}>
                        {{ $golongan->nama_level }}
                    </option>

                    @endforeach

                </select>

            </form>

        </div>


        {{-- TABLE --}}

        <div class="table-wrapper">

            <table class="employee-table">

                <thead>

                    <tr>

                        <th>
                            Foto
                        </th>

                        <th>
                            Nama Karyawan
                        </th>

                        <th>
                            Role
                        </th>

                        <th>
                            Status Kerja
                        </th>

                        <th>
                            Alamat Karyawan
                        </th>

                        <th>
                            Status Pernikahan
                        </th>

                        <th>
                            Tanggal Gabung
                        </th>

                        <th>
                            Jumlah Anak
                        </th>

                        <th>
                            Jabatan
                        </th>

                        <th>
                            Golongan
                        </th>

                        <th>
                            Aksi
                        </th>

                    </tr>

                </thead>


                <tbody>

                    @forelse($karyawans as $karyawan)

                    @php
                    $isResign = $karyawan->status_kerja === 'Resign';
                    $canBeHidden = $karyawan->canBeHiddenFromEmployeeList();
                    @endphp

                    <tr class="{{ $isResign ? 'employee-row--resigned' : '' }}">

                        <td class="employee-photo-column">
                            @if($karyawan->foto_ref_wajah)
                            <img
                                src="{{ route('karyawan.foto', $karyawan->id_karyawan) }}"
                                class="employee-photo"
                                alt="Foto {{ $karyawan->nama_karyawan }}"
                                loading="lazy">
                            @else
                            <span class="employee-photo-empty">Belum ada foto</span>
                            @endif
                        </td>

                        {{-- NAMA --}}

                        <td>

                            @if($isResign)
                            <span class="employee-name employee-name--disabled">
                                {{ $karyawan->nama_karyawan }}
                            </span>
                            @elseif($canManageEmployees)
                            <a
                                href="{{ route('karyawan.edit', $karyawan->id_karyawan) }}"
                                class="employee-name">
                                {{ $karyawan->nama_karyawan }}
                            </a>
                            @else
                            <span class="employee-name">
                                {{ $karyawan->nama_karyawan }}
                            </span>
                            @endif

                            <span class="employee-id">

                                NIK:
                                {{ $karyawan->NIK }}

                            </span>

                        </td>

                        <td>
                            <span class="employee-role">{{ $karyawan->user?->role ?? '-' }}</span>
                        </td>

                        <td>
                            <span class="work-status {{ $isResign ? 'work-status--resigned' : 'work-status--active' }}">
                                {{ $isResign ? 'Resign' : $karyawan->status_kerja }}
                            </span>
                        </td>


                        {{-- ALAMAT --}}

                        <td>

                            {{ $karyawan->alamat_karyawan }}

                        </td>


                        {{-- STATUS --}}

                        <td>

                            {{ str_replace(
                                    '_',
                                    ' ',
                                    $karyawan->status_menikah
                                ) }}

                        </td>


                        {{-- TANGGAL --}}

                        <td>

                            {{ $karyawan->tanggal_gabung
                                    ->format('d-m-Y') }}

                        </td>


                        {{-- ANAK --}}

                        <td>

                            {{ $karyawan->jumlah_anak }}

                        </td>


                        {{-- JABATAN --}}

                        <td>

                            {{ $karyawan->jabatan->nama_jabatan
                                    ?? '-' }}

                        </td>


                        {{-- GOLONGAN --}}

                        <td>

                            {{ $karyawan->golongan->nama_level
                                    ?? '-' }}

                        </td>


                        {{-- ACTION --}}

                        <td>
                            <div class="action">
                                <button
                                    type="button"
                                    class="btn-history"
                                    data-promotion-history
                                    data-history-url="{{ route('karyawan.histori-promosi', $karyawan->id_karyawan) }}"
                                    data-employee-name="{{ $karyawan->nama_karyawan }}"
                                    aria-label="Lihat histori promosi {{ $karyawan->nama_karyawan }}"
                                    title="Histori promosi">
                                    <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
                                </button>

                            @if($canManageEmployees)
                            @if($isResign)
                            @if($canBeHidden)
                            <form
                                action="{{ route('karyawan.destroy', $karyawan->id_karyawan) }}"
                                method="POST"
                                onsubmit="return confirm('Sembunyikan karyawan ini dari daftar? Data dan riwayatnya tetap tersimpan.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-delete">Hapus</button>
                            </form>
                            @else
                            <button
                                type="button"
                                class="btn-delete btn-delete--disabled"
                                aria-disabled="true"
                                title="Hapus dari daftar hanya tersedia pada 1 Januari."
                                onclick="alert('Penghapusan data karyawan dilakukan jika sudah memasuki tahun atau periode baru')">
                                Hapus
                            </button>
                            @endif
                            @else
                                <a
                                    href="{{ route(
                                                'karyawan.edit',
                                                $karyawan->id_karyawan
                                            ) }}"
                                    class="btn-edit">
                                            <i class="fa-solid fa-pen-to-square" aria-label="Edit data karyawan" title="Edit data karyawan"></i>
                                </a>


                                <form
                                    action="{{ route('karyawan.destroy', $karyawan->id_karyawan) }}"
                                    method="POST"
                                    onsubmit="return confirm('Tandai karyawan ini sebagai resign? Data karyawan dan akun tidak akan dihapus.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-delete" aria-label="Tandai sebagai resign" title="Tandai sebagai resign"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                                </form>
                            @endif
                                @endif
                            </div>

                        </td>

                    </tr>

                    @empty

                    <tr>

                        <td
                            colspan="10"
                            style="text-align:center;">

                            Belum ada data karyawan.

                        </td>

                    </tr>

                    @endforelse

                </tbody>

            </table>

        </div>


        {{-- PAGINATION --}}
        @if ($karyawans->hasPages())
        <div class="pagination-area" style="display: flex; justify-content: space-between; align-items: center; margin-top: 20px; padding: 10px 0;">

            {{-- Info Halaman --}}
            <div style="font-size: 14px; color: #555;">
                Menampilkan {{ $karyawans->firstItem() }} - {{ $karyawans->lastItem() }} dari {{ $karyawans->total() }} karyawan
            </div>

            {{-- Tombol Navigasi --}}
            <div style="display: flex; gap: 10px;">
                {{-- Tombol Sebelumnya --}}
                @if ($karyawans->onFirstPage())
                <span class="btn-disabled" style="padding: 8px 16px; background: #e0e0e0; color: #888; border-radius: 6px; cursor: not-allowed; font-size: 14px;">
                    &laquo; Sebelumnya
                </span>
                @else
                <a href="{{ $karyawans->previousPageUrl() }}" class="btn-save" style="padding: 8px 16px; text-decoration: none; border-radius: 6px; font-size: 14px;">
                    &laquo; Sebelumnya
                </a>
                @endif

                {{-- Tombol Berikutnya --}}
                @if ($karyawans->hasMorePages())
                <a href="{{ $karyawans->nextPageUrl() }}" class="btn-save" style="padding: 8px 16px; text-decoration: none; border-radius: 6px; font-size: 14px;">
                    Berikutnya &raquo;
                </a>
                @else
                <span class="btn-disabled" style="padding: 8px 16px; background: #e0e0e0; color: #888; border-radius: 6px; cursor: not-allowed; font-size: 14px;">
                    Berikutnya &raquo;
                </span>
                @endif
            </div>

        </div>
        @endif

    </div>

    <div
        class="modal fade"
        id="promotionHistoryModal"
        tabindex="-1"
        aria-labelledby="promotionHistoryModalLabel"
        aria-hidden="true"
        data-promotion-history-modal>
        <div class="modal-dialog modal-dialog-centered promotion-history-dialog">
            <div class="modal-content promotion-history-modal">
                <div class="modal-header promotion-history-modal__header">
                    <h2 class="modal-title" id="promotionHistoryModalLabel">Histori Promosi Karyawan</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="promotion-history-employee" data-history-employee></p>
                    <p class="promotion-history-state" data-history-state aria-live="polite">Memuat histori promosi...</p>
                    <div class="table-wrapper promotion-history-table-wrapper">
                        <table class="promotion-history-table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jabatan</th>
                                    <th>Golongan</th>
                                </tr>
                            </thead>
                            <tbody data-history-rows></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer promotion-history-modal__footer">
                    <button type="button" class="btn-cancel" data-bs-dismiss="modal">Kembali</button>
                </div>
            </div>
        </div>
    </div>

    @if($canManageEmployees)

    {{-- =====================================================
         TAMBAH KARYAWAN
    ====================================================== --}}

    <div class="karyawan-card">

        <div class="form-header">

            <h2>
                Tambah Karyawan Baru
            </h2>

        </div>


        <div class="form-body">

            <form
                action="{{ route('karyawan.store') }}"
                method="POST"
                enctype="multipart/form-data"
                data-employee-face-form
                data-model-url="{{ asset('models/face-api') }}">

                @csrf


                <div class="form-grid">


                    {{-- NAMA --}}

                    <div class="form-group">

                        <label>
                            Nama Karyawan
                        </label>

                        <input
                            type="text"
                            name="nama_karyawan"
                            class="form-control"
                            value="{{ old('nama_karyawan') }}"
                            required>

                    </div>

                    {{-- TANGGAL GABUNG --}}

                    <div class="form-group">

                        <label>
                            Tanggal Gabung
                        </label>

                        <input
                            type="date"
                            name="tanggal_gabung"
                            class="form-control"
                            value="{{ old('tanggal_gabung') }}"
                            required>

                    </div>

                    {{-- PENEMPATAN --}}

                    <div class="form-group">

                        <label>
                            Penempatan Tugas
                        </label>

                        <select
                            name="id_kantor"
                            class="form-control"
                            required>

                            <option value="">
                                Pilih Kantor
                            </option>

                            @foreach($kantors as $kantor)

                            <option
                                value="{{ $kantor->id_kantor }}"
                                {{ old('id_kantor') == $kantor->id_kantor ? 'selected' : '' }}>

                                {{ $kantor->nama_kantor }}

                            </option>

                            @endforeach

                        </select>

                    </div>


                    {{-- JABATAN --}}

                    <div class="form-group">

                        <label>
                            Jabatan Karyawan
                        </label>

                        <select
                            name="id_jabatan"
                            class="form-control"
                            required>

                            <option value="">
                                Pilih Jabatan
                            </option>

                            @foreach($jabatans as $jabatan)

                            <option
                                value="{{ $jabatan->id_jabatan }}"
                                {{ old('id_jabatan') == $jabatan->id_jabatan ? 'selected' : '' }}>

                                {{ $jabatan->nama_jabatan }}

                            </option>

                            @endforeach

                        </select>

                    </div>

                    {{-- STATUS PERNIKAHAN --}}

                    <div class="form-group">

                        <label>
                            Status Pernikahan
                        </label>

                        <select
                            name="status_menikah"
                            class="form-control"
                            required>

                            <option value="">
                                Pilih Status
                            </option>

                            <option
                                value="Belum_Menikah"
                                {{ old('status_menikah') == 'Belum_Menikah' ? 'selected' : '' }}>
                                Belum Menikah
                            </option>

                            <option
                                value="Menikah"
                                {{ old('status_menikah') == 'Menikah' ? 'selected' : '' }}>
                                Menikah
                            </option>

                        </select>

                    </div>


                    {{-- JUMLAH ANAK --}}

                    <div class="form-group">

                        <label>
                            Jumlah Anak
                        </label>

                        <input
                            type="number"
                            name="jumlah_anak"
                            class="form-control"
                            min="0"
                            value="{{ old('jumlah_anak', 0) }}"
                            required>

                    </div>


                    {{-- PASSWORD --}}

                    <div class="form-group">

                        <label>
                            Password Akun
                        </label>

                        <input
                            type="password"
                            name="password"
                            class="form-control"
                            required>

                    </div>

                    <div class="form-group">
                        <label for="role">Role Akses</label>
                        <select id="role" name="role" class="form-control" required>
                            <option value="">Pilih Role</option>
                            @foreach($roles as $role)
                            <option value="{{ $role }}" {{ old('role', \App\Models\User::ROLE_KARYAWAN_UMUM) === $role ? 'selected' : '' }}>
                                {{ $role }}
                            </option>
                            @endforeach
                        </select>
                    </div>


                    {{-- STATUS KERJA --}}

                    <div class="form-group">

                        <label>
                            Status Kerja
                        </label>

                        <select
                            name="status_kerja"
                            class="form-control"
                            required>

                            <option value="">
                                Pilih Status
                            </option>

                            <option value="Tetap" {{ old('status_kerja') == 'Tetap' ? 'selected' : '' }}>
                                Tetap
                            </option>

                            <option value="Kontrak" {{ old('status_kerja') == 'Kontrak' ? 'selected' : '' }}>
                                Kontrak
                            </option>

                            <option value="Magang" {{ old('status_kerja') == 'Magang' ? 'selected' : '' }}>
                                Magang
                            </option>

                        </select>

                    </div>


                    {{-- NOMOR WA --}}

                    <div class="form-group">

                        <label>
                            No. WhatsApp
                        </label>

                        <input
                            type="text"
                            name="no_wa_karyawan"
                            class="form-control"
                            value="{{ old('no_wa_karyawan') }}"
                            maxlength="13"
                            required>

                    </div>

                    {{-- ALAMAT --}}

                    <div class="form-group">

                        <label>
                            Alamat Karyawan
                        </label>

                        <textarea
                            name="alamat_karyawan"
                            class="form-control"
                            required>{{ old('alamat_karyawan') }}</textarea>

                    </div>

                    {{-- FOTO WAJAH --}}

                    <div class="form-group form-group--face-photo">
                        <label for="foto_ref_wajah">Foto Wajah untuk Presensi</label>
                        <input
                            id="foto_ref_wajah"
                            type="file"
                            name="foto_ref_wajah"
                            class="form-control"
                            accept="image/jpeg,image/png,image/webp"
                            data-face-photo
                            required>
                        <small class="face-photo-help">Unggah foto JPG, PNG, atau WEBP maksimal 5 MB. Gunakan foto wajah yang jelas dan hanya menampilkan satu orang.</small>
                        <img
                            class="face-photo-preview"
                            data-face-photo-preview
                            alt="Pratinjau foto wajah karyawan"
                            hidden>
                        <p class="face-photo-status" data-face-photo-status aria-live="polite">
                            Descriptor wajah akan disiapkan dari foto ini untuk verifikasi presensi.
                        </p>
                        <div data-face-descriptor-inputs></div>
                    </div>

                </div>


                <div class="button-area">

                    <button
                        type="submit"
                        class="btn-save">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan
                    </button>

                    <button
                        type="reset"
                        class="btn-cancel">
                        Batal
                    </button>

                </div>

            </form>

        </div>

    </div>
    @endif

    @if($canManageEmployees && isset($editKaryawan))
    <div class="modal fade" id="editKaryawanModal" tabindex="-1" aria-labelledby="editKaryawanModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg--primary text-white">
                    <h2 class="modal-title fs-5" id="editKaryawanModalLabel">Edit Data Karyawan</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    @if($errors->any())
                    <div class="alert-danger" role="alert">
                        <strong>Periksa kembali data yang dimasukkan.</strong>
                        <ul>
                            @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    <form
                        action="{{ route('karyawan.update', $editKaryawan->id_karyawan) }}"
                        method="POST"
                        enctype="multipart/form-data"
                        data-employee-face-form
                        data-model-url="{{ asset('models/face-api') }}">
                        @csrf
                        @method('PUT')

                        <div class="form-grid">
                            <div class="form-group form-group--face-photo">
                                <label for="edit_foto_ref_wajah">Foto Wajah untuk Presensi</label>
                                @if($editKaryawan->foto_ref_wajah)
                                <img
                                    class="face-photo-preview"
                                    data-face-photo-preview
                                    data-existing-photo-url="{{ route('karyawan.foto', $editKaryawan->id_karyawan) }}"
                                    src="{{ route('karyawan.foto', $editKaryawan->id_karyawan) }}"
                                    alt="Foto {{ $editKaryawan->nama_karyawan }}">
                                @else
                                <img
                                    class="face-photo-preview"
                                    data-face-photo-preview
                                    alt="Pratinjau foto wajah karyawan"
                                    hidden>
                                @endif
                                <input
                                    id="edit_foto_ref_wajah"
                                    type="file"
                                    name="foto_ref_wajah"
                                    class="form-control"
                                    accept="image/jpeg,image/png,image/webp"
                                    data-face-photo>
                                <small class="face-photo-help">Pilih foto baru jika ingin mengganti. Foto maksimal 5 MB dan harus menampilkan satu wajah yang jelas.</small>
                                <p class="face-photo-status" data-face-photo-status aria-live="polite">
                                    Foto saat ini digunakan untuk verifikasi presensi. Pilih foto baru untuk menggantinya.
                                </p>
                                <div data-face-descriptor-inputs></div>
                            </div>

                            <div class="form-group">
                                <label for="edit_role">Role Akses</label>
                                <select id="edit_role" name="role" class="form-control" required>
                                    @foreach($roles as $role)
                                    <option
                                        value="{{ $role }}"
                                        {{ old('role', $editKaryawan->user?->role ?? \App\Models\User::ROLE_KARYAWAN_UMUM) === $role ? 'selected' : '' }}>
                                        {{ $role }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="edit_nama_karyawan">Nama Karyawan</label>
                                <input
                                    id="edit_nama_karyawan"
                                    type="text"
                                    name="nama_karyawan"
                                    class="form-control"
                                    value="{{ old('nama_karyawan', $editKaryawan->nama_karyawan) }}"
                                    required>
                            </div>

                            <div class="form-group">
                                <label for="edit_tanggal_gabung">Tanggal Gabung</label>
                                <input
                                    id="edit_tanggal_gabung"
                                    type="date"
                                    name="tanggal_gabung"
                                    class="form-control"
                                    value="{{ old('tanggal_gabung', optional($editKaryawan->tanggal_gabung)->format('Y-m-d')) }}"
                                    required>
                            </div>

                            <div class="form-group">
                                <label for="edit_id_kantor">Penempatan Tugas</label>
                                <select id="edit_id_kantor" name="id_kantor" class="form-control" required>
                                    <option value="">Pilih Kantor</option>
                                    @foreach($kantors as $kantor)
                                    <option
                                        value="{{ $kantor->id_kantor }}"
                                        {{ old('id_kantor', $editKaryawan->id_kantor) == $kantor->id_kantor ? 'selected' : '' }}>
                                        {{ $kantor->nama_kantor }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="edit_id_jabatan">Jabatan Karyawan</label>
                                <select id="edit_id_jabatan" name="id_jabatan" class="form-control" required>
                                    <option value="">Pilih Jabatan</option>
                                    @foreach($jabatans as $jabatan)
                                    <option
                                        value="{{ $jabatan->id_jabatan }}"
                                        {{ old('id_jabatan', $editKaryawan->id_jabatan) == $jabatan->id_jabatan ? 'selected' : '' }}>
                                        {{ $jabatan->nama_jabatan }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="edit_status_menikah">Status Pernikahan</label>
                                <select id="edit_status_menikah" name="status_menikah" class="form-control" required>
                                    <option value="Belum_Menikah" {{ old('status_menikah', $editKaryawan->status_menikah) == 'Belum_Menikah' ? 'selected' : '' }}>
                                        Belum Menikah
                                    </option>
                                    <option value="Menikah" {{ old('status_menikah', $editKaryawan->status_menikah) == 'Menikah' ? 'selected' : '' }}>
                                        Menikah
                                    </option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="edit_jumlah_anak">Jumlah Anak</label>
                                <input
                                    id="edit_jumlah_anak"
                                    type="number"
                                    name="jumlah_anak"
                                    class="form-control"
                                    min="0"
                                    value="{{ old('jumlah_anak', $editKaryawan->jumlah_anak) }}"
                                    required>
                            </div>

                            <div class="form-group">
                                <label for="edit_status_kerja">Status Kerja</label>
                                <select id="edit_status_kerja" name="status_kerja" class="form-control" required>
                                    @foreach(['Tetap', 'Kontrak', 'Magang'] as $statusKerja)
                                    <option
                                        value="{{ $statusKerja }}"
                                        {{ old('status_kerja', $editKaryawan->status_kerja) == $statusKerja ? 'selected' : '' }}>
                                        {{ $statusKerja }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="edit_no_wa_karyawan">No. WhatsApp</label>
                                <input
                                    id="edit_no_wa_karyawan"
                                    type="text"
                                    name="no_wa_karyawan"
                                    class="form-control"
                                    maxlength="13"
                                    value="{{ old('no_wa_karyawan', $editKaryawan->no_wa_karyawan) }}"
                                    required>
                            </div>

                            <div class="form-group">
                                <label for="edit_password">
                                    Password Akun
                                    <small>(kosongkan jika tidak ingin mengubah)</small>
                                </label>
                                <input
                                    id="edit_password"
                                    type="password"
                                    name="password"
                                    class="form-control"
                                    autocomplete="new-password">
                            </div>

                            <div class="form-group">
                                <label for="edit_alamat_karyawan">Alamat Karyawan</label>
                                <textarea
                                    id="edit_alamat_karyawan"
                                    name="alamat_karyawan"
                                    class="form-control"
                                    required>{{ old('alamat_karyawan', $editKaryawan->alamat_karyawan) }}</textarea>
                            </div>
                        </div>

                        <div class="button-area">
                            <button type="submit" class="btn-save">Simpan Perubahan</button>
                            <button type="button" class="btn-cancel" data-bs-dismiss="modal">Batal</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('editKaryawanModal');
            if (modal && window.bootstrap) {
                window.bootstrap.Modal.getOrCreateInstance(modal).show();
            }
        });
    </script>
    @endif

</div>
@endsection