<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kantor extends Model
{
    protected $table = 'kantor';

    protected $primaryKey = 'id_kantor';

    public $timestamps = false;

    protected $fillable = [
        'nama_kantor',
        'tipe_kantor',
        'id_perusahaan',
        'id_lokasi',
        'status_aktif',
        'no_telp_kantor',
        'zona_waktu',
        'alamat_kantor',
        'jam_masuk',
        'jam_keluar',
        'presensi_masuk_mulai',
        'presensi_masuk_selesai',
        'presensi_pulang_mulai',
        'presensi_pulang_selesai',
    ];

    public function karyawans()
    {
        return $this->hasMany(
            Karyawan::class,
            'id_kantor',
            'id_kantor'
        );
    }

    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(Lokasi::class, 'id_lokasi', 'id_lokasi');
    }

}