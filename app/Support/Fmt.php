<?php

namespace App\Support;

use Carbon\Carbon;

class Fmt
{
    public static function dt($d, string $fmt = 'd M Y, H:i'): string
    {
        if (!$d) {
            return '—';
        }

        return Carbon::parse($d)->timezone('Asia/Jakarta')->translatedFormat($fmt).' WIB';
    }

    public static function idr($v): string
    {
        return 'Rp '.number_format((float) $v, 0, ',', '.');
    }
}
