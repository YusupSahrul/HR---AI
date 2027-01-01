<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoriPromoi extends Model
{
    protected $table = 'histori_promoi';

    protected $primaryKey = 'id_histori';

    protected $fillable = [
        'id_karyawan',
        'id_golongan_lama',
        'id_jabatan_lama',
        'id_golongan_baru',
        'id_jabatan_baru',
        'id_user_eksekutor',
        'jenis_promosi',
        'tanggal_promosi',
    ];

    protected $casts = [
        'tanggal_promosi' => 'date',
    ];

    public function jabatanLama(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'id_jabatan_lama', 'id_jabatan');
    }

    public function jabatanBaru(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class, 'id_jabatan_baru', 'id_jabatan');
    }

    public function golonganLama(): BelongsTo
    {
        return $this->belongsTo(Golongan::class, 'id_golongan_lama', 'id_golongan');
    }

    public function golonganBaru(): BelongsTo
    {
        return $this->belongsTo(Golongan::class, 'id_golongan_baru', 'id_golongan');
    }
}
