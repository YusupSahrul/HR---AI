@extends('karyawan.layouts.app')

@push('styles')
    @vite('resources/css/karyawan-masukan.css')
@endpush

@section('content')
    <div class="employee-feedback-page">
        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="employee-feedback-card" aria-labelledby="employee-feedback-history-title">
            <header class="employee-feedback-card__header">
                <h1 id="employee-feedback-history-title">Masukan Saya</h1>
                <span>{{ $todayLabel }}</span>
            </header>

            <div class="employee-feedback-table-wrap">
                <table class="employee-feedback-table">
                    <thead>
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Kendala / Masalah</th>
                            <th scope="col">Kritik</th>
                            <th scope="col">Saran</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($masukanList as $item)
                            @php
                                $status = match (strtolower((string) $item->status)) {
                                    'selesai', '1' => 'Selesai',
                                    'dibaca' => 'Dibaca',
                                    default => 'Belum Dibaca',
                                };
                            @endphp
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($item->created_at)->locale('id')->translatedFormat('d F Y') }}</td>
                                <td class="employee-feedback-table__text" title="{{ $item->masalah }}">{{ $item->masalah ?: '-' }}</td>
                                <td class="employee-feedback-table__text" title="{{ $item->kritik }}">{{ $item->kritik ?: '-' }}</td>
                                <td class="employee-feedback-table__text" title="{{ $item->saran }}">{{ $item->saran ?: '-' }}</td>
                                <td>
                                    <span class="employee-feedback-status {{ $status === 'Selesai' ? 'is-complete' : ($status === 'Belum Dibaca' ? 'is-unread' : '') }}">
                                        {{ $status }}
                                    </span>
                                </td>
                                <td aria-label="Tidak ada aksi">-</td>
                            </tr>
                        @empty
                            <tr>
                                <td class="employee-feedback-table__empty" colspan="6">
                                    Belum ada masukan. Gunakan formulir di bawah untuk mengirim masukan pertama Anda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($masukanList->hasPages())
                <div class="employee-feedback-pagination">
                    {{ $masukanList->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </section>

        <section class="employee-feedback-card employee-feedback-form-card" aria-labelledby="employee-feedback-form-title">
            <header class="employee-feedback-card__header">
                <h2 id="employee-feedback-form-title">Tambah Masukan Baru</h2>
            </header>

            <form class="employee-feedback-form" action="{{ route('karyawan.portal.masukan.store') }}" method="POST">
                @csrf
                <p class="employee-feedback-form__note">Isi satu atau lebih bagian yang ingin disampaikan.</p>
                <div class="employee-feedback-form__fields">
                    <div class="employee-feedback-field">
                        <label for="masalah">Kendala / Masalah</label>
                        <textarea id="masalah" name="masalah" rows="4" maxlength="255">{{ old('masalah') }}</textarea>
                    </div>
                    <div class="employee-feedback-field">
                        <label for="kritik">Kritik</label>
                        <textarea id="kritik" name="kritik" rows="4" maxlength="255">{{ old('kritik') }}</textarea>
                    </div>
                    <div class="employee-feedback-field">
                        <label for="saran">Saran</label>
                        <textarea id="saran" name="saran" rows="4" maxlength="255">{{ old('saran') }}</textarea>
                    </div>
                </div>
                <div class="employee-feedback-form__bottom">
                    <div class="employee-feedback-form__actions">
                        <button class="employee-feedback-button" type="submit">Simpan</button>
                        <button class="employee-feedback-button employee-feedback-button--reset" type="reset">Reset</button>
                    </div>
                </div>
            </form>
        </section>
    </div>
@endsection
