<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\Lokasi;
use App\Models\Presensi;
use App\Support\AttendanceWindow;
use App\Support\Geofence;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KaryawanPresensiController extends Controller
{
    private const FACE_MATCH_THRESHOLD = 0.6;

    public function index()
    {
        $employee = $this->currentEmployeeOrNull();
        $timezone = $employee?->kantor?->zona_waktu ?: config('app.timezone');
        $now = Carbon::now($timezone);
        $today = $now->toDateString();
        $currentTime = $now->format('H:i:s');
        $attendance = $employee
            ? $employee->presensis()
                ->whereDate('tanggal_presensi', $today)
                ->orderByDesc('id_presensi')
                ->first()
            : null;
        $history = $employee
            ? $employee->presensis()
                ->orderByDesc('tanggal_presensi')
                ->orderByDesc('id_presensi')
                ->limit(10)
                ->get()
            : collect();
        $office = $employee?->kantor;
        $officeLocation = $office?->lokasi;
        $checkInWindowOpen = AttendanceWindow::isOpen(
            $office?->presensi_masuk_mulai,
            $office?->presensi_masuk_selesai,
            $currentTime
        );
        $checkOutWindowOpen = AttendanceWindow::isOpen(
            $office?->presensi_pulang_mulai,
            $office?->presensi_pulang_selesai,
            $currentTime
        );
        $faceRegistered = $employee !== null
            && $this->decodeFaceVector($employee->vektor_wajah) !== null;
        $geofenceReady = $this->hasValidOfficeLocation($officeLocation);
        $canCheckIn = $employee !== null
            && $faceRegistered
            && $geofenceReady
            && $checkInWindowOpen
            && ! filled($attendance?->jam_masuk);
        $canCheckOut = $employee !== null
            && $faceRegistered
            && $geofenceReady
            && $checkOutWindowOpen
            && filled($attendance?->jam_masuk)
            && ! filled($attendance?->jam_keluar);

        return view('karyawan.pages.presensi', compact(
            'employee',
            'attendance',
            'history',
            'office',
            'officeLocation',
            'faceRegistered',
            'geofenceReady',
            'checkInWindowOpen',
            'checkOutWindowOpen',
            'canCheckIn',
            'canCheckOut',
            'today'
        ));
    }

    public function enrollFace(Request $request): JsonResponse
    {
        $employee = $this->currentEmployee();
        $descriptor = $this->validatedDescriptor($request);

        abort_if(
            $this->decodeFaceVector($employee->vektor_wajah) !== null,
            409,
            'Wajah sudah terdaftar. Hubungi administrator jika perlu memperbarui data wajah.'
        );

        $employee->vektor_wajah = json_encode([
            'model' => 'face-api-v1',
            'descriptor' => $descriptor,
        ], JSON_THROW_ON_ERROR);
        $employee->save();

        return response()->json([
            'message' => 'Wajah berhasil didaftarkan. Foto kamera tidak disimpan.',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $employee = $this->currentEmployee();
        $data = $request->validate([
            'aksi' => ['required', 'in:masuk,pulang'],
            'descriptor' => ['required', 'array', 'size:128'],
            'descriptor.*' => ['required', 'numeric', 'between:-1,1'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['required', 'numeric', 'min:0', 'max:1000'],
        ]);

        $descriptor = array_map('floatval', array_values($data['descriptor']));
        $reference = $this->decodeFaceVector($employee->vektor_wajah);
        abort_unless(
            $reference !== null,
            422,
            'Daftarkan wajah terlebih dahulu sebelum melakukan presensi.'
        );
        abort_if(
            $this->faceDistance($reference, $descriptor) > self::FACE_MATCH_THRESHOLD,
            403,
            'Wajah tidak cocok dengan data karyawan yang terdaftar.'
        );

        $office = $employee->kantor;
        $location = $office?->lokasi;
        $this->assertInsideGeofence(
            $location,
            (float) $data['latitude'],
            (float) $data['longitude'],
            (float) $data['accuracy']
        );

        $timezone = $office?->zona_waktu ?: config('app.timezone');
        $now = Carbon::now($timezone);
        $date = $now->toDateString();
        $attendance = DB::transaction(function () use ($employee, $data, $office, $now, $date, $timezone) {
            $record = Presensi::query()
                ->where('id_karyawan', $employee->id_karyawan)
                ->whereDate('tanggal_presensi', $date)
                ->orderByDesc('id_presensi')
                ->lockForUpdate()
                ->first();

            if ($data['aksi'] === 'masuk') {
                abort_if(filled($record?->jam_masuk), 409, 'Presensi masuk hari ini sudah tercatat.');
                $this->assertWithinAttendanceWindow(
                    $office?->presensi_masuk_mulai,
                    $office?->presensi_masuk_selesai,
                    $now->format('H:i:s'),
                    'masuk'
                );

                if (! $record) {
                    $record = new Presensi([
                        'id_karyawan' => $employee->id_karyawan,
                        'tanggal_presensi' => $date,
                    ]);
                }

                $record->jam_masuk = $now->format('H:i:s');
                $record->status_presensi = filled($office?->jam_masuk)
                    && $now->format('H:i:s') > Carbon::parse($office->jam_masuk, $timezone)->format('H:i:s')
                        ? 'Terlambat'
                        : 'Hadir';
            } else {
                abort_if(! filled($record?->jam_masuk), 409, 'Presensi masuk harus tercatat sebelum presensi pulang.');
                abort_if(filled($record->jam_keluar), 409, 'Presensi pulang hari ini sudah tercatat.');
                $this->assertWithinAttendanceWindow(
                    $office?->presensi_pulang_mulai,
                    $office?->presensi_pulang_selesai,
                    $now->format('H:i:s'),
                    'pulang'
                );

                $record->jam_keluar = $now->format('H:i:s');
                $startedAt = Carbon::parse($record->jam_masuk, $timezone);
                $finishedAt = $now->copy();
                if ($finishedAt->lessThan($startedAt)) {
                    $finishedAt->addDay();
                }
                $record->total_jam_kerja = round($startedAt->diffInMinutes($finishedAt) / 60, 2);
            }

            $record->save();

            return $record;
        });

        return response()->json([
            'message' => $data['aksi'] === 'masuk'
                ? 'Presensi masuk berhasil dicatat.'
                : 'Presensi pulang berhasil dicatat.',
            'jam_masuk' => $attendance->jam_masuk,
            'jam_keluar' => $attendance->jam_keluar,
        ]);
    }

    private function assertWithinAttendanceWindow(
        ?string $start,
        ?string $end,
        string $currentTime,
        string $attendanceType
    ): void {
        if (! filled($start) && ! filled($end)) {
            return;
        }

        abort_if(
            ! filled($start) || ! filled($end),
            409,
            'Rentang waktu presensi '.$attendanceType.' belum diatur lengkap.'
        );

        $startTime = Carbon::parse($start)->format('H:i:s');
        $endTime = Carbon::parse($end)->format('H:i:s');
        abort_if(
            ! AttendanceWindow::isOpen($start, $end, $currentTime),
            409,
            'Presensi '.$attendanceType.' hanya dapat dilakukan antara '
                .substr($startTime, 0, 5).' dan '.substr($endTime, 0, 5).'.'
        );
    }

    private function currentEmployeeOrNull(): ?Karyawan
    {
        $user = Auth::user();
        if (! $user || ! $user->id_karyawan) {
            return null;
        }

        return Karyawan::query()
            ->with(['kantor.lokasi'])
            ->find($user->id_karyawan);
    }

    private function currentEmployee(): Karyawan
    {
        $employee = $this->currentEmployeeOrNull();
        abort_unless($employee !== null, 403, 'Akun ini belum terhubung dengan data karyawan.');

        return $employee;
    }

    private function validatedDescriptor(Request $request): array
    {
        $data = $request->validate([
            'descriptor' => ['required', 'array', 'size:128'],
            'descriptor.*' => ['required', 'numeric', 'between:-1,1'],
        ]);

        return array_map('floatval', array_values($data['descriptor']));
    }

    private function decodeFaceVector(?string $encoded): ?array
    {
        if (! filled($encoded)) {
            return null;
        }

        $data = json_decode($encoded, true);
        $descriptor = \is_array($data) && isset($data['descriptor'])
            ? $data['descriptor']
            : $data;

        if (! \is_array($descriptor) || \count($descriptor) !== 128) {
            return null;
        }

        foreach ($descriptor as $value) {
            if (! is_numeric($value) || ! is_finite((float) $value)) {
                return null;
            }
        }

        return array_map('floatval', array_values($descriptor));
    }

    private function faceDistance(array $reference, array $candidate): float
    {
        if (\count($reference) !== 128 || \count($candidate) !== 128) {
            return INF;
        }

        $sum = 0.0;
        foreach ($reference as $index => $value) {
            $difference = $value - $candidate[$index];
            $sum += $difference * $difference;
        }

        return sqrt($sum);
    }

    private function hasValidOfficeLocation(?Lokasi $location): bool
    {
        if (! $location) {
            return false;
        }

        $latitude = $location->presensi_latitude;
        $longitude = $location->presensi_longitude;
        $radius = $location->radius;

        return is_numeric($latitude)
            && is_numeric($longitude)
            && is_numeric($radius)
            && abs((float) $latitude) <= 90
            && abs((float) $longitude) <= 180
            && (float) $radius > 0;
    }

    private function assertInsideGeofence(
        ?Lokasi $location,
        float $latitude,
        float $longitude,
        float $accuracy
    ): void {
        abort_unless(
            $this->hasValidOfficeLocation($location),
            422,
            'Lokasi kantor belum memiliki titik dan radius geofence yang valid.'
        );

        abort_if(
            ! Geofence::contains(
                (float) $location->presensi_latitude,
                (float) $location->presensi_longitude,
                $latitude,
                $longitude,
                (float) $location->radius,
                $accuracy
            ),
            403,
            'Anda berada di luar radius presensi kantor.'
        );
    }
}
