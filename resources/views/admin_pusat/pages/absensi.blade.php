@extends('admin_pusat.layouts.app')

@section('content')
@vite('resources/css/absensi_admin_pusat.css')

<div class="absensi-page">
    @if (session('success'))
        <div class="absensi-alert absensi-alert--success" role="status">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="absensi-alert absensi-alert--error" role="alert">
            <strong>Periksa kembali data yang dimasukkan.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="absensi-summary" aria-label="Ringkasan presensi">
        <article class="summary-card">
            <span class="summary-card__label">Karyawan</span>
            <strong>{{ number_format($totalKaryawan) }}</strong>
            <span class="summary-card__note">Sesuai filter yang dipilih</span>
        </article>
        <article class="summary-card">
            <span class="summary-card__label">Hadir</span>
            <strong>{{ number_format($sudahHadir) }}</strong>
            <span class="summary-card__note">Hadir dan terlambat</span>
        </article>
        <article class="summary-card">
            <span class="summary-card__label">Belum tercatat</span>
            <strong>{{ number_format($totalKaryawan - $karyawanTercatat) }}</strong>
            <span class="summary-card__note">Belum ada data presensi pada tanggal ini</span>
        </article>
    </section>

    <section class="absensi-card">
        <div class="absensi-card__header">
            <div>
                <h1>Riwayat Presensi Karyawan</h1>
                <p>Pantau kehadiran karyawan dari seluruh cabang.</p>
            </div>
            <form action="{{ route('absensi.index') }}" method="GET" class="absensi-filters">
                @if (request('kantor'))
                    <input type="hidden" name="kantor" value="{{ request('kantor') }}">
                @endif
                <label>
                    <span>Tanggal</span>
                    <input type="date" name="tanggal" value="{{ $tanggal }}">
                </label>
                <label>
                    <span>Jabatan</span>
                    <select name="jabatan">
                        <option value="">Semua jabatan</option>
                        @foreach ($jabatans as $jabatan)
                            <option value="{{ $jabatan->id_jabatan }}" @selected(request('jabatan') == $jabatan->id_jabatan)>
                                {{ $jabatan->nama_jabatan }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Golongan</span>
                    <select name="golongan">
                        <option value="">Semua golongan</option>
                        @foreach ($golongans as $golongan)
                            <option value="{{ $golongan->id_golongan }}" @selected(request('golongan') == $golongan->id_golongan)>
                                {{ $golongan->nama_level }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label class="absensi-filters__search">
                    <span>Cari karyawan</span>
                    <input type="search" name="cari" value="{{ request('cari') }}" placeholder="Nama atau NIK">
                </label>
                <button type="submit" class="absensi-button">Terapkan</button>
                <a href="{{ route('absensi.index') }}" class="absensi-reset">Reset</a>
            </form>
        </div>

        <div class="absensi-table-wrap">
            <table class="absensi-table">
                <thead>
                    <tr>
                        <th>Nama Karyawan</th>
                        <th>Status Kehadiran</th>
                        <th>Jam Masuk</th>
                        <th>Jam Keluar</th>
                        <th>Total Jam Kerja</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($karyawans as $karyawan)
                        @php
                            $presensi = $karyawan->presensis->first();
                            $status = $presensi->status_presensi ?? 'Belum presensi';
                            $statusClass = match (strtolower($status)) {
                                'hadir' => 'present',
                                'terlambat' => 'late',
                                'izin', 'sakit' => 'excused',
                                'alpa', 'alpha', 'tidak hadir' => 'absent',
                                default => 'pending',
                            };
                        @endphp
                        <tr>
                            <td>
                                <span class="employee-name">{{ $karyawan->nama_karyawan }}</span>
                                <span class="employee-meta">
                                    {{ $karyawan->kantor->nama_kantor ?? 'Kantor belum ditentukan' }}
                                    @if ($karyawan->NIK)
                                        <span aria-hidden="true"> · </span>{{ $karyawan->NIK }}
                                    @endif
                                </span>
                            </td>
                            <td><span class="attendance-status attendance-status--{{ $statusClass }}">{{ $status }}</span></td>
                            <td>{{ $presensi?->jam_masuk ? substr($presensi->jam_masuk, 0, 5) : '—' }}</td>
                            <td>{{ $presensi?->jam_keluar ? substr($presensi->jam_keluar, 0, 5) : '—' }}</td>
                            <td>{{ $presensi->total_jam_kerja ?? '—' }}</td>
                            <td>{{ $presensi->catatan ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="absensi-empty">Belum ada data karyawan untuk filter yang dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="absensi-pagination" aria-label="Pagination presensi">
            <span class="pagination-summary">
                Menampilkan {{ $karyawans->firstItem() ?? 0 }}–{{ $karyawans->lastItem() ?? 0 }}
                dari {{ $karyawans->total() }} karyawan
            </span>
            <div class="pagination-controls">
                @if ($karyawans->onFirstPage())
                    <span class="pagination-button is-disabled">Sebelumnya</span>
                @else
                    <a class="pagination-button" href="{{ $karyawans->previousPageUrl() }}">Sebelumnya</a>
                @endif

                @foreach ($karyawans->getUrlRange(max(1, $karyawans->currentPage() - 1), min($karyawans->lastPage(), $karyawans->currentPage() + 1)) as $page => $url)
                    @if ($page === $karyawans->currentPage())
                        <span class="pagination-button is-current" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="pagination-button" href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach

                @if ($karyawans->hasMorePages())
                    <a class="pagination-button" href="{{ $karyawans->nextPageUrl() }}">Berikutnya</a>
                @else
                    <span class="pagination-button is-disabled">Berikutnya</span>
                @endif
            </div>
        </div>
    </section>

    <section class="settings-section">
        <div class="settings-section__heading">
            <div>
                <h2>Pengaturan Waktu Presensi</h2>
                <p>Tentukan rentang presensi masuk dan pulang. Waktu mulai dan selesai termasuk dalam rentang, yang berlaku sama untuk seluruh kantor.</p>
            </div>
        </div>

        @if ($kantors->isEmpty())
            <div class="settings-empty">Belum ada data kantor untuk menerapkan pengaturan waktu presensi.</div>
        @else
            @if (! $jadwalSeragam)
                <div class="absensi-alert absensi-alert--error" role="status">
                    Rentang waktu saat ini berbeda antar kantor. Simpan rentang yang diinginkan untuk menyamakan pengaturan di semua kantor.
                </div>
            @endif

            <article class="settings-card">
                <div class="settings-card__heading">
                    <div>
                        <h3>Semua kantor ({{ $kantors->count() }})</h3>
                        <span>Pengaturan ini akan diterapkan bersama ke seluruh kantor.</span>
                    </div>
                    <span class="office-status">Global</span>
                </div>

                <div class="settings-panels settings-panels--global">
                    <section class="settings-panel">
                        <div class="settings-panel__heading">
                            <h4>Rentang waktu presensi</h4>
                            <span class="schedule-status {{ $jadwalAda ? 'is-configured' : 'is-empty' }}">
                                @if (! $jadwalSeragam)
                                    Perlu disamakan
                                @else
                                    {{ $jadwalAda ? 'Sudah diatur' : 'Belum diatur' }}
                                @endif
                            </span>
                        </div>
                        @if(auth()->user()->role === \App\Models\User::ROLE_HR_PUSAT)
                        <form action="{{ route('absensi.settings.update') }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="settings-grid settings-grid--attendance-windows">
                                <section class="settings-range-group">
                                    <h5>Presensi masuk</h5>
                                    <div class="settings-grid settings-grid--schedule">
                                        <label class="settings-field">
                                            <span>Mulai</span>
                                            <input type="time" name="presensi_masuk_mulai" value="{{ old('presensi_masuk_mulai', $presensiMasukMulai ? substr($presensiMasukMulai, 0, 5) : '') }}" required>
                                            @error('presensi_masuk_mulai')<small>{{ $message }}</small>@enderror
                                        </label>
                                        <label class="settings-field">
                                            <span>Selesai</span>
                                            <input type="time" name="presensi_masuk_selesai" value="{{ old('presensi_masuk_selesai', $presensiMasukSelesai ? substr($presensiMasukSelesai, 0, 5) : '') }}" required>
                                            @error('presensi_masuk_selesai')<small>{{ $message }}</small>@enderror
                                        </label>
                                    </div>
                                </section>
                                <section class="settings-range-group">
                                    <h5>Presensi pulang</h5>
                                    <div class="settings-grid settings-grid--schedule">
                                        <label class="settings-field">
                                            <span>Mulai</span>
                                            <input type="time" name="presensi_pulang_mulai" value="{{ old('presensi_pulang_mulai', $presensiPulangMulai ? substr($presensiPulangMulai, 0, 5) : '') }}" required>
                                            @error('presensi_pulang_mulai')<small>{{ $message }}</small>@enderror
                                        </label>
                                        <label class="settings-field">
                                            <span>Selesai</span>
                                            <input type="time" name="presensi_pulang_selesai" value="{{ old('presensi_pulang_selesai', $presensiPulangSelesai ? substr($presensiPulangSelesai, 0, 5) : '') }}" required>
                                            @error('presensi_pulang_selesai')<small>{{ $message }}</small>@enderror
                                        </label>
                                    </div>
                                </section>
                            </div>
                            <div class="settings-card__actions">
                                <button type="submit" class="absensi-button">Terapkan ke semua kantor</button>
                            </div>
                        </form>

                        @if ($jadwalAda)
                            <form
                                action="{{ route('absensi.settings.destroy') }}"
                                method="POST"
                                class="delete-schedule-form"
                                onsubmit="return confirm('Hapus rentang waktu presensi untuk semua kantor?')"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="delete-schedule-button">Hapus rentang waktu</button>
                            </form>
                        @endif
                        @else
                        <p class="settings-readonly-note">Jadwal hanya dapat diubah oleh HR Pusat.</p>
                        @endif
                    </section>
                </div>
            </article>
        @endif
    </section>
</div>
@endsection