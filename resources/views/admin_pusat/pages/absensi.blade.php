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
                <h2>Pengaturan Presensi per Kantor</h2>
                <p>Atur jam kerja dan titik validasi lokasi secara terpisah untuk setiap cabang.</p>
            </div>
        </div>

        @forelse ($kantors as $kantor)
            @php
                $lokasi = $kantor->lokasi;
                $prefix = 'pengaturan.' . $kantor->id_kantor . '.';
                $jadwalAda = filled($kantor->jam_masuk) && filled($kantor->jam_keluar);
            @endphp
            <article class="settings-card">
                <div class="settings-card__heading">
                    <div>
                        <h3>{{ $kantor->nama_kantor }}</h3>
                        <span>{{ $kantor->tipe_kantor }} · {{ $kantor->alamat_kantor }} · Koordinat dan radius tersimpan di tabel lokasi</span>
                    </div>
                    <span class="office-status">{{ str_replace('_', ' ', $kantor->status_aktif) }}</span>
                </div>

                <div class="settings-panels">
                    <section class="settings-panel">
                        <div class="settings-panel__heading">
                            <h4>Jadwal kerja</h4>
                            <span class="schedule-status {{ $jadwalAda ? 'is-configured' : 'is-empty' }}">
                                {{ $jadwalAda ? 'Sudah diatur' : 'Belum diatur' }}
                            </span>
                        </div>
                        <form
                            action="{{ $jadwalAda ? route('absensi.settings.update', $kantor) : route('absensi.settings.store', $kantor) }}"
                            method="POST"
                        >
                            @csrf
                            @if ($jadwalAda)
                                @method('PUT')
                            @endif
                            <div class="settings-grid settings-grid--schedule">
                                <label class="settings-field">
                                    <span>Jam masuk</span>
                                    <input type="time" name="pengaturan[{{ $kantor->id_kantor }}][jam_masuk]" value="{{ old($prefix . 'jam_masuk', substr($kantor->jam_masuk ?? '', 0, 5)) }}" required>
                                    @error($prefix . 'jam_masuk')<small>{{ $message }}</small>@enderror
                                </label>
                                <label class="settings-field">
                                    <span>Jam keluar</span>
                                    <input type="time" name="pengaturan[{{ $kantor->id_kantor }}][jam_keluar]" value="{{ old($prefix . 'jam_keluar', substr($kantor->jam_keluar ?? '', 0, 5)) }}" required>
                                    @error($prefix . 'jam_keluar')<small>{{ $message }}</small>@enderror
                                </label>
                            </div>
                            <div class="settings-card__actions">
                                <button type="submit" class="absensi-button">
                                    {{ $jadwalAda ? 'Simpan perubahan' : 'Buat jadwal' }}
                                </button>
                            </div>
                        </form>

                        @if ($jadwalAda)
                            <form
                                action="{{ route('absensi.settings.destroy', $kantor) }}"
                                method="POST"
                                class="delete-schedule-form"
                                onsubmit="return confirm('Hapus jadwal masuk dan keluar kantor ini? Lokasi dan radius tetap tersimpan.')"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="delete-schedule-button">Hapus jadwal</button>
                            </form>
                        @endif
                    </section>

                    <section class="settings-panel">
                        <div class="settings-panel__heading">
                            <h4>Lokasi presensi</h4>
                            <span>Lokasi dan radius dapat diedit terpisah dari jadwal.</span>
                        </div>
                        <form action="{{ route('absensi.location.update', $kantor) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="settings-grid settings-grid--location">
                                <label class="settings-field">
                                    <span>Latitude</span>
                                    <input type="number" name="pengaturan[{{ $kantor->id_kantor }}][latitude]" value="{{ old($prefix . 'latitude', $lokasi->presensi_latitude ?? '') }}" min="-90" max="90" step="0.00000001" placeholder="-6.20000000" required>
                                    @error($prefix . 'latitude')<small>{{ $message }}</small>@enderror
                                </label>
                                <label class="settings-field">
                                    <span>Longitude</span>
                                    <input type="number" name="pengaturan[{{ $kantor->id_kantor }}][longitude]" value="{{ old($prefix . 'longitude', $lokasi->presensi_longitude ?? '') }}" min="-180" max="180" step="0.00000001" placeholder="106.81666600" required>
                                    @error($prefix . 'longitude')<small>{{ $message }}</small>@enderror
                                </label>
                                <label class="settings-field">
                                    <span>Radius presensi (meter)</span>
                                    <input type="number" name="pengaturan[{{ $kantor->id_kantor }}][radius]" value="{{ old($prefix . 'radius', $lokasi->radius ?? 100) }}" min="1" max="5000" step="1" required>
                                    @error($prefix . 'radius')<small>{{ $message }}</small>@enderror
                                </label>
                            </div>
                            <div class="settings-card__actions">
                                <button type="submit" class="absensi-button">Simpan lokasi</button>
                            </div>
                        </form>
                    </section>
                </div>
            </article>
        @empty
            <div class="settings-empty">Belum ada data kantor untuk dikonfigurasi.</div>
        @endforelse
    </section>
</div>
@endsection