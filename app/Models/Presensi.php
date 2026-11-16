<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Presensi extends Model
{
    protected $table = 'presensi';

    protected $primaryKey = 'id_presensi';

    protected $fillable = [
        'id_karyawan',
        'tanggal_presensi',
        'status_presensi',
        'jam_masuk',
        'jam_keluar',
        'total_jam_kerja',
        'catatan',
    ];

    protected $casts = [
        'tanggal_presensi' => 'date',
    ];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'id_karyawan', 'id_karyawan');
    }

    public function getTotalJamKerjaAttribute(): ?string
    {
        $totalTersimpan = $this->getRawOriginal('total_jam_kerja');

        if ($totalTersimpan !== null) {
            return number_format((float) $totalTersimpan, 2, ',', '.') . ' jam';
        }

        if (!$this->jam_masuk || !$this->jam_keluar) {
            return null;
        }

        $jamMasuk = Carbon::parse($this->jam_masuk);
        $jamKeluar = Carbon::parse($this->jam_keluar);

        if ($jamKeluar->lessThan($jamMasuk)) {
            $jamKeluar->addDay();
        }

        $menit = $jamMasuk->diffInMinutes($jamKeluar);

        return number_format($menit / 60, 2, ',', '.') . ' jam';
    }
}
