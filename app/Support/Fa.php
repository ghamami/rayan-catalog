<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/** ابزارهای فارسی: اعداد، تاریخ شمسی و نرمال‌سازی متن برای جست‌وجو */
class Fa
{
    private const FA = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    private const AR = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    private const EN = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    public const MONTHS = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];

    public static function digits(string|int|float|null $value): string
    {
        return str_replace(self::EN, self::FA, (string) $value);
    }

    public static function latin(?string $value): string
    {
        return str_replace(self::AR, self::EN, str_replace(self::FA, self::EN, (string) $value));
    }

    /** ورودی عددی کاربر: ارقام فارسی و جداکننده‌ی هزارگان را می‌پذیرد */
    public static function number(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }
        $clean = str_replace([',', '٬', '،', ' '], '', self::latin($value));

        return str_replace('٫', '.', $clean);
    }

    public static function money(float|int|string|null $amount): string
    {
        return self::digits(str_replace(',', '٬', number_format((float) $amount)));
    }

    public static function normalize(?string $text): string
    {
        $text = self::latin($text);
        $text = str_replace(['ي', 'ى', 'ك', 'ة', 'أ', 'إ', 'آ', "\u{200C}"], ['ی', 'ی', 'ک', 'ه', 'ا', 'ا', 'ا', ' '], $text);

        return trim(preg_replace('/\s+/u', ' ', mb_strtolower($text)));
    }

    /** @return array{int,int,int} */
    public static function toJalali(int $gy, int $gm, int $gd): array
    {
        $gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = $gm > 2 ? $gy + 1 : $gy;
        $days = 355666 + 365 * $gy + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + $gdm[$gm - 1];
        $jy = -1595 + 33 * intdiv($days, 12053);
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        if ($days < 186) {
            return [$jy, 1 + intdiv($days, 31), 1 + $days % 31];
        }

        return [$jy, 7 + intdiv($days - 186, 30), 1 + ($days - 186) % 30];
    }

    /** @return array{int,int,int} */
    public static function toGregorian(int $jy, int $jm, int $jd): array
    {
        $jy += 1595;
        $days = -355668 + 365 * $jy + intdiv($jy, 33) * 8 + intdiv(($jy % 33) + 3, 4) + $jd
            + ($jm < 7 ? ($jm - 1) * 31 : ($jm - 7) * 30 + 186);
        $gy = 400 * intdiv($days, 146097);
        $days %= 146097;
        if ($days > 36524) {
            $gy += 100 * intdiv(--$days, 36524);
            $days %= 36524;
            if ($days >= 365) {
                $days++;
            }
        }
        $gy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $gy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        $gd = $days + 1;
        $leap = ($gy % 4 === 0 && $gy % 100 !== 0) || $gy % 400 === 0;
        $lengths = [31, $leap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        for ($gm = 0; $gm < 12 && $gd > $lengths[$gm]; $gm++) {
            $gd -= $lengths[$gm];
        }

        return [$gy, $gm + 1, $gd];
    }

    /** تاریخ شمسی به شکل 1405/09/22 (ارقام لاتین، مناسب فیلد فرم) */
    public static function jalali(DateTimeInterface|string|null $date): string
    {
        if (! $date) {
            return '';
        }
        $date = Carbon::parse($date);

        return sprintf('%04d/%02d/%02d', ...self::toJalali($date->year, $date->month, $date->day));
    }

    public static function date(DateTimeInterface|string|null $date): string
    {
        return self::digits(self::jalali($date));
    }

    /** رشته‌ی شمسی را به Y-m-d میلادی تبدیل می‌کند؛ در صورت نامعتبر بودن null */
    public static function parseJalali(?string $value): ?string
    {
        if (! preg_match('#^\s*(1[34]\d\d)[/\-](\d{1,2})[/\-](\d{1,2})\s*$#', self::latin($value), $m)) {
            return null;
        }
        [, $y, $month, $d] = array_map('intval', $m);
        if ($month < 1 || $month > 12 || $d < 1 || $d > 31) {
            return null;
        }
        $g = self::toGregorian($y, $month, $d);
        if (self::toJalali(...$g) !== [$y, $month, $d]) {
            return null; // مثلاً ۳۰ اسفند در سال غیر کبیسه
        }

        return sprintf('%04d-%02d-%02d', ...$g);
    }

    /** ابتدای ماه شمسی جاری به میلادی */
    public static function monthStart(): string
    {
        $now = now('Asia/Tehran');
        [$y, $m] = self::toJalali($now->year, $now->month, $now->day);

        return sprintf('%04d-%02d-%02d', ...self::toGregorian($y, $m, 1));
    }
}
