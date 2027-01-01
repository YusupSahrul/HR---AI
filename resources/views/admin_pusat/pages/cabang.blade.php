@extends('admin_pusat.layouts.app')

@section('content')
@vite('resources/css/cabang_admin_pusat.css')

@php
    $activeBranches = $branches->where('status_aktif', 'Aktif')->count();
@endphp

<div class="branch-page">
    @if (session('success'))
    <div class="branch-alert branch-alert--success" role="status">{{ session('success') }}</div>
    @endif

    @if (session('error'))
    <div class="branch-alert branch-alert--error" role="alert">{{ session('error') }}</div>
    @endif

    @if ($errors->any())
    <div class="branch-alert branch-alert--error" role="alert">
        <strong>Periksa kembali data cabang yang dimasukkan.</strong>
        <ul>
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <header class="branch-heading">
        <div>
            <h1>Kelola Data Cabang</h1>
            <p>Tambah, ubah, dan kelola informasi cabang perusahaan.</p>
        </div>
        <button
            type="button"
            class="branch-button branch-button--primary"
            data-bs-toggle="modal"
            data-bs-target="#branchModal-create"
            {{ $companies->isEmpty() ? 'disabled' : '' }}>
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
            Tambah Cabang
        </button>
    </header>

    @if ($companies->isEmpty())
    <div class="branch-alert branch-alert--error" role="alert">
        Belum ada perusahaan yang dapat dipilih. Tambahkan data perusahaan terlebih dahulu.
    </div>
    @endif

    <section class="branch-summary" aria-label="Ringkasan cabang">
        <article class="branch-summary-card">
            <span>Total Cabang</span>
            <strong>{{ $branches->count() }}</strong>
        </article>
        <article class="branch-summary-card">
            <span>Cabang Aktif</span>
            <strong>{{ $activeBranches }}</strong>
        </article>
        <article class="branch-summary-card">
            <span>Cabang Tidak Aktif</span>
            <strong>{{ $branches->count() - $activeBranches }}</strong>
        </article>
    </section>

    <section class="branch-card">
        <div class="branch-card__heading">
            <div>
                <h2>Daftar Cabang</h2>
                <p>Data kantor pusat tidak ditampilkan dalam daftar ini.</p>
            </div>
        </div>

        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Nama Cabang</th>
                        <th>Perusahaan</th>
                        <th>Kontak</th>
                        <th>Zona Waktu</th>
                        <th>Karyawan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($branches as $branch)
                    <tr>
                        <td>
                            <strong>{{ $branch->nama_kantor }}</strong>
                            <span class="branch-table__detail">{{ $branch->alamat_kantor }}</span>
                        </td>
                        <td>{{ $branch->nama_perusahaan }}</td>
                        <td>{{ $branch->no_telp_kantor }}</td>
                        <td>{{ $branch->zona_waktu }}</td>
                        <td>{{ $branch->total_karyawan }}</td>
                        <td>
                            <span class="branch-status {{ $branch->status_aktif === 'Aktif' ? 'branch-status--active' : 'branch-status--inactive' }}">
                                {{ str_replace('_', ' ', $branch->status_aktif) }}
                            </span>
                        </td>
                        <td>
                            <div class="branch-actions">
                                <button
                                    type="button"
                                    class="branch-button branch-button--secondary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#branchModal-edit-{{ $branch->id_kantor }}">
                                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                    Edit
                                </button>
                                @if ((int) $branch->total_karyawan === 0)
                                <form
                                    action="{{ route('admin_pusat.cabang.destroy', $branch->id_kantor) }}"
                                    method="POST"
                                    onsubmit="return confirm('Hapus data cabang ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="branch-button branch-button--danger">
                                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                        Hapus
                                    </button>
                                </form>
                                @else
                                <button
                                    type="button"
                                    class="branch-button branch-button--disabled"
                                    disabled
                                    title="Cabang memiliki karyawan. Nonaktifkan cabang untuk mempertahankan riwayat.">
                                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                    Hapus
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="branch-empty">Belum ada data cabang.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($companies->isNotEmpty())
    <div class="modal fade" id="branchModal-create" tabindex="-1" aria-labelledby="branchModal-create-label" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="branchModal-create-label">Tambah Cabang</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form action="{{ route('admin_pusat.cabang.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="_form" value="create">
                    <div class="modal-body">
                        @include('admin_pusat.pages.partials.cabang-fields', [
                            'formKey' => 'create',
                            'branch' => null,
                            'companies' => $companies,
                        ])
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="branch-button branch-button--secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="branch-button branch-button--primary">Simpan Cabang</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @foreach ($branches as $branch)
    <div class="modal fade" id="branchModal-edit-{{ $branch->id_kantor }}" tabindex="-1" aria-labelledby="branchModal-edit-{{ $branch->id_kantor }}-label" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="branchModal-edit-{{ $branch->id_kantor }}-label">Edit Cabang</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form action="{{ route('admin_pusat.cabang.update', $branch->id_kantor) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_form" value="edit-{{ $branch->id_kantor }}">
                    <div class="modal-body">
                        @include('admin_pusat.pages.partials.cabang-fields', [
                            'formKey' => 'edit-' . $branch->id_kantor,
                            'branch' => $branch,
                            'companies' => $companies,
                        ])
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="branch-button branch-button--secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="branch-button branch-button--primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endforeach
    @endif
</div>

@if (old('_form'))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById(@json('branchModal-' . old('_form')));
        if (modal && window.bootstrap) {
            window.bootstrap.Modal.getOrCreateInstance(modal).show();
        }
    });
</script>
@endif
@endsection
