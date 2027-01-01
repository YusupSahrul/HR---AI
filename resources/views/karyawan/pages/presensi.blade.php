@extends('karyawan.layouts.app')

@section('content')
    @php
        $todayLabel = \Carbon\Carbon::parse($today)->locale('id')->translatedFormat('l, d F Y');
    @endphp

    <div
        class="attendance-page"
        data-attendance-page
        data-face-registered="{{ $faceRegistered ? 'true' : 'false' }}"
        data-location-ready="{{ $geofenceReady ? 'true' : 'false' }}"
        data-office-lat="{{ $officeLocation?->presensi_latitude ?? '' }}"
        data-office-lng="{{ $officeLocation?->presensi_longitude ?? '' }}"
        data-office-radius="{{ $officeLocation?->radius ?? '' }}"
        data-model-url="{{ asset('models/face-api') }}"
        data-enroll-url="{{ route('karyawan.portal.presensi.face.store') }}"
        data-attendance-url="{{ route('karyawan.portal.presensi.store') }}"
        data-csrf="{{ csrf_token() }}"
    >
        <section class="attendance-heading">
            <div>
                <p class="attendance-eyebrow">AKTIVITAS KARYAWAN</p>
                <h1>Presensi Karyawan</h1>
                <p class="attendance-heading__description">Lakukan presensi dengan verifikasi wajah dan lokasi kantor.</p>
            </div>
            <div class="attendance-date">
                <span class="attendance-date__icon"><i class="fa-regular fa-calendar"></i></span>
                <span>
                    <strong>{{ $todayLabel }}</strong>
                    <small>Jadwal {{ $office?->jam_masuk ? substr($office->jam_masuk, 0, 5) : '--:--' }}
                        - {{ $office?->jam_keluar ? substr($office->jam_keluar, 0, 5) : '--:--' }}</small>
                    @if ($office?->presensi_masuk_mulai && $office?->presensi_masuk_selesai && $office?->presensi_pulang_mulai && $office?->presensi_pulang_selesai)
                        <small>Masuk {{ substr($office->presensi_masuk_mulai, 0, 5) }}-{{ substr($office->presensi_masuk_selesai, 0, 5) }}
                            · Pulang {{ substr($office->presensi_pulang_mulai, 0, 5) }}-{{ substr($office->presensi_pulang_selesai, 0, 5) }}</small>
                    @endif
                </span>
            </div>
        </section>

        @if (session('success'))
            <div class="attendance-alert attendance-alert--success" role="status">{{ session('success') }}</div>
        @endif

        <div class="attendance-grid">
            <section class="attendance-card attendance-camera-card" aria-labelledby="attendance-camera-title">
                <div class="attendance-card__header">
                    <div class="attendance-card__title">
                        <span class="attendance-icon attendance-icon--green"><i class="fa-solid fa-face-smile"></i></span>
                        <div>
                            <h2 id="attendance-camera-title">Verifikasi Wajah</h2>
                            <p>Pusatkan wajah di dalam bingkai</p>
                        </div>
                    </div>
                    <span class="attendance-status-pill" data-camera-status>
                        <span class="attendance-status-pill__dot"></span>
                        Kamera belum aktif
                    </span>
                </div>

                <div class="attendance-camera">
                    <video class="attendance-camera__video" data-camera-video autoplay muted playsinline></video>
                    <div class="attendance-camera__placeholder" data-camera-placeholder>
                        <span class="attendance-camera__placeholder-icon"><i class="fa-solid fa-camera"></i></span>
                        <strong>Kamera siap digunakan</strong>
                        <span>Izinkan akses kamera untuk memulai verifikasi.</span>
                    </div>
                    <div class="attendance-face-frame" aria-hidden="true">
                        <span class="attendance-face-frame__corner attendance-face-frame__corner--tl"></span>
                        <span class="attendance-face-frame__corner attendance-face-frame__corner--tr"></span>
                        <span class="attendance-face-frame__corner attendance-face-frame__corner--bl"></span>
                        <span class="attendance-face-frame__corner attendance-face-frame__corner--br"></span>
                        <span class="attendance-face-frame__guide"></span>
                    </div>
                    <div class="attendance-camera__message" data-face-message role="status" aria-live="polite">
                        Kamera belum dimulai.
                    </div>
                </div>

                <div class="attendance-face-meta">
                    <span class="attendance-face-meta__indicator" data-face-indicator></span>
                    <span data-face-state>Verifikasi wajah belum aktif</span>
                    @if ($faceRegistered)
                        <span class="attendance-face-meta__registered"><i class="fa-solid fa-shield-check"></i> Wajah terdaftar</span>
                    @else
                        <span class="attendance-face-meta__registered attendance-face-meta__registered--pending" data-face-registration-state>
                            <i class="fa-solid fa-circle-exclamation"></i> Belum terdaftar
                        </span>
                    @endif
                </div>

                <div class="attendance-camera__controls">
                    <button class="attendance-button attendance-button--secondary" type="button" data-camera-start>
                        <i class="fa-solid fa-video"></i>
                        <span>Aktifkan Kamera</span>
                    </button>

                    @if ($employee && ! $faceRegistered)
                        <button class="attendance-button attendance-button--primary" type="button" data-face-enroll disabled>
                            <i class="fa-solid fa-user-check"></i>
                            Daftarkan Wajah
                        </button>
                    @elseif ($employee)
                        <div class="attendance-actions">
                            <button
                                class="attendance-button attendance-button--primary"
                                type="button"
                                data-attendance-action="masuk"
                                data-allowed="{{ $canCheckIn ? 'true' : 'false' }}"
                                @disabled(! $canCheckIn)
                            >
                                <i class="fa-solid fa-right-to-bracket"></i>
                                {{ filled($attendance?->jam_masuk) ? 'Sudah Presensi Masuk' : 'Presensi Masuk' }}
                            </button>
                            <button
                                class="attendance-button attendance-button--outline"
                                type="button"
                                data-attendance-action="pulang"
                                data-allowed="{{ $canCheckOut ? 'true' : 'false' }}"
                                @disabled(! $canCheckOut)
                            >
                                <i class="fa-solid fa-right-from-bracket"></i>
                                {{ filled($attendance?->jam_keluar) ? 'Sudah Presensi Pulang' : 'Presensi Pulang' }}
                            </button>
                        </div>
                    @else
                        <a class="attendance-button attendance-button--primary" href="{{ route('login') }}">
                            <i class="fa-solid fa-lock"></i>
                            Login untuk Presensi
                        </a>
                    @endif
                </div>
                @if ($employee && $faceRegistered && $geofenceReady && ($canCheckIn || $canCheckOut))
                    <p class="attendance-inline-note" data-attendance-readiness>
                        Aktifkan kamera dan pastikan wajah terdeteksi. Lokasi akan diperiksa otomatis saat tombol presensi ditekan.
                    </p>
                @endif

                @if (! $employee)
                    <p class="attendance-inline-note">Halaman ini dapat dilihat tanpa login. Masuk dengan akun yang terhubung ke data karyawan untuk mendaftarkan wajah dan mencatat presensi.</p>
                @elseif (! $faceRegistered)
                    <p class="attendance-inline-note" data-enrollment-note>Daftarkan wajah terlebih dahulu. Template wajah disimpan untuk akun Anda; foto kamera tidak disimpan.</p>
                @elseif (! $geofenceReady)
                    <p class="attendance-inline-note">Presensi belum dapat dilakukan karena titik atau radius lokasi kantor belum tersedia.</p>
                @elseif (! filled($attendance?->jam_masuk) && ! $checkInWindowOpen)
                    <p class="attendance-inline-note">
                        @if ($office?->presensi_masuk_mulai && $office?->presensi_masuk_selesai)
                            Presensi masuk hanya dapat dilakukan antara {{ substr($office->presensi_masuk_mulai, 0, 5) }} dan {{ substr($office->presensi_masuk_selesai, 0, 5) }}.
                        @else
                            Rentang waktu presensi masuk belum diatur lengkap. Hubungi administrator.
                        @endif
                    </p>
                @elseif (filled($attendance?->jam_masuk) && ! filled($attendance?->jam_keluar) && ! $checkOutWindowOpen)
                    <p class="attendance-inline-note">
                        @if ($office?->presensi_pulang_mulai && $office?->presensi_pulang_selesai)
                            Presensi pulang hanya dapat dilakukan antara {{ substr($office->presensi_pulang_mulai, 0, 5) }} dan {{ substr($office->presensi_pulang_selesai, 0, 5) }}.
                        @else
                            Rentang waktu presensi pulang belum diatur lengkap. Hubungi administrator.
                        @endif
                    </p>
                @endif
            </section>

            <section class="attendance-card attendance-location-card" aria-labelledby="attendance-location-title">
                <div class="attendance-card__header">
                    <div class="attendance-card__title">
                        <span class="attendance-icon attendance-icon--blue"><i class="fa-solid fa-location-dot"></i></span>
                        <div>
                            <h2 id="attendance-location-title">Lokasi Presensi</h2>
                            <p>{{ $office?->nama_kantor ?? 'Kantor belum terhubung' }}</p>
                        </div>
                    </div>
                    <span class="attendance-location-badge" data-location-badge>
                        <i class="fa-solid fa-location-crosshairs"></i>
                        Belum diperiksa
                    </span>
                </div>

                <div class="attendance-map" aria-hidden="true">
                    <span class="attendance-map__road attendance-map__road--one"></span>
                    <span class="attendance-map__road attendance-map__road--two"></span>
                    <span class="attendance-map__road attendance-map__road--three"></span>
                    <span class="attendance-map__park attendance-map__park--one"></span>
                    <span class="attendance-map__park attendance-map__park--two"></span>
                    <span class="attendance-map__fence"></span>
                    <span class="attendance-map__pin"><i class="fa-solid fa-building"></i></span>
                    <span class="attendance-map__label">Area kantor</span>
                </div>

                <div class="attendance-location-details">
                    <div class="attendance-location-details__row">
                        <span class="attendance-location-details__icon"><i class="fa-solid fa-location-dot"></i></span>
                        <span>
                            <strong data-location-state>Lokasi belum diambil</strong>
                            <small data-location-distance>
                                {{ $geofenceReady ? 'Radius presensi ' . number_format((float) $officeLocation->radius, 0, ',', '.') . ' m' : 'Geofence kantor belum tersedia' }}
                            </small>
                        </span>
                    </div>
                    <button class="attendance-location-refresh" type="button" data-location-check @disabled(! $employee || ! $geofenceReady)>
                        <i class="fa-solid fa-rotate"></i>
                        Periksa Lokasi
                    </button>
                </div>
                <p class="attendance-location-note" data-location-message role="status" aria-live="polite">
                    {{ $geofenceReady ? 'Aktifkan lokasi perangkat untuk memastikan Anda berada di area kantor.' : 'Minta administrator mengatur koordinat dan radius kantor terlebih dahulu.' }}
                </p>
            </section>
        </div>

        <section class="attendance-card attendance-history" aria-labelledby="attendance-history-title">
            <div class="attendance-card__header attendance-history__header">
                <div class="attendance-card__title">
                    <span class="attendance-icon attendance-icon--violet"><i class="fa-solid fa-clock-rotate-left"></i></span>
                    <div>
                        <h2 id="attendance-history-title">Riwayat Presensi</h2>
                        <p>Catatan presensi terbaru</p>
                    </div>
                </div>
                <span class="attendance-history__count">{{ $history->count() }} catatan</span>
            </div>

            <div class="attendance-table-wrap">
                <table class="attendance-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Jam Masuk</th>
                            <th>Jam Pulang</th>
                            <th>Total Jam Kerja</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($history as $record)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($record->tanggal_presensi)->locale('id')->translatedFormat('d M Y') }}</td>
                                <td>
                                    <span class="attendance-table__status {{ strtolower((string) $record->status_presensi) === 'terlambat' ? 'attendance-table__status--late' : 'attendance-table__status--present' }}">
                                        {{ $record->status_presensi ?: 'Belum tercatat' }}
                                    </span>
                                </td>
                                <td>{{ $record->jam_masuk ? substr($record->jam_masuk, 0, 5) : '-' }}</td>
                                <td>{{ $record->jam_keluar ? substr($record->jam_keluar, 0, 5) : '-' }}</td>
                                <td>{{ $record->total_jam_kerja ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td class="attendance-table__empty" colspan="5">
                                    {{ $employee ? 'Belum ada riwayat presensi.' : 'Login untuk melihat riwayat presensi Anda.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
