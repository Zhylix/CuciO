<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;

class DateTimeHelper
{
    public static function formatDisplay(DateTimeInterface|string|null $value, string $format = 'Y-m-d H:i:s'): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');

        $carbon = $value instanceof DateTimeInterface
            ? Carbon::instance($value)
            : Carbon::parse($value);

        return $carbon->copy()->timezone($displayTimezone)->format($format);
    }

    public static function formatCalendarDate(DateTimeInterface|string|null $value, ?string $locale = null): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');

        $carbon = $value instanceof DateTimeInterface
            ? Carbon::instance($value)
            : Carbon::parse($value);

        return $carbon->copy()
            ->timezone($displayTimezone)
            ->locale($locale ?? app()->getLocale())
            ->translatedFormat('d M Y');
    }
}
