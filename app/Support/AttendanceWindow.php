<?php

namespace App\Support;

use Carbon\Carbon;

class AttendanceWindow
{
    public static function isOpen(?string $start, ?string $end, string $currentTime): bool
    {
        if (! filled($start) && ! filled($end)) {
            return true;
        }

        if (! filled($start) || ! filled($end)) {
            return false;
        }

        $time = Carbon::parse($currentTime)->format('H:i:s');

        return $time >= Carbon::parse($start)->format('H:i:s')
            && $time <= Carbon::parse($end)->format('H:i:s');
    }
}
