<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Lokasi extends Model
{
    protected $table = 'lokasi';

    protected $primaryKey = 'id_lokasi';

    public $timestamps = false;

    protected $fillable = [
        'longitude',
        'latitude',
        'radius',
    ];

    public function getPresensiLatitudeAttribute(): ?string
    {
        $latitude = $this->latitude;
        $longitude = $this->longitude;

        if ($latitude !== null && $longitude !== null
            && abs((float) $latitude) > 90 && abs((float) $latitude) <= 180
            && abs((float) $longitude) <= 90) {
            return (string) $longitude;
        }

        return $latitude === null ? null : (string) $latitude;
    }

    public function getPresensiLongitudeAttribute(): ?string
    {
        $latitude = $this->latitude;
        $longitude = $this->longitude;

        if ($latitude !== null && $longitude !== null
            && abs((float) $latitude) > 90 && abs((float) $latitude) <= 180
            && abs((float) $longitude) <= 90) {
            return (string) $latitude;
        }

        return $longitude === null ? null : (string) $longitude;
    }

    public function kantor(): HasOne
    {
        return $this->hasOne(Kantor::class, 'id_lokasi', 'id_lokasi');
    }
}
