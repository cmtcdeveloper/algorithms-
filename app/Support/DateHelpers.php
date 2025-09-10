<?php

namespace App\Support;

use Carbon\Carbon;

class DateHelpers
{
    /** يحوّل YYYY-MM أو YYYY أو Present/Current/Now إلى Carbon، أو null بدون استثناءات */
    public static function parseYmOrNull(?string $s): ?Carbon
    {
        if (!$s) return null;

        $s = trim($s);

        if (preg_match('/^(present|current|now|ongoing)$/i', $s)) {
            return Carbon::now();
        }

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $s)) {
            return Carbon::createFromFormat('Y-m', $s)->startOfMonth();
        }

        if (preg_match('/^\d{4}$/', $s)) {
            return Carbon::createFromFormat('Y', $s)->startOfYear();
        }

        return null;
    }

    /** يرجع عدد الأشهر بين تاريخين؛ 0 لو أحدهما غير صالح */
    public static function monthsBetweenNullable(?Carbon $start, ?Carbon $end): int
    {
        if (!$start) return 0;
        $end = $end ?: Carbon::now();
        return $start->diffInMonths($end);
    }

    /* ====== Aliases مطلوبة من الكنترولرات ====== */

    /** alias للتماشي مع استدعاءات الكنترولر */
    public static function parseYearMonth(?string $s): ?Carbon
    {
        return self::parseYmOrNull($s);
    }

    /** alias للتماشي مع استدعاءات الكنترولر */
    public static function monthsBetween(?Carbon $start, ?Carbon $end): int
    {
        return self::monthsBetweenNullable($start, $end);
    }
}
