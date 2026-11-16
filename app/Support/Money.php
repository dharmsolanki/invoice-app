<?php

namespace App\Support;

class Money
{
    // "1770590.00" => "₹17,70,590.00"
    public static function inr(string|float|int|null $amount): string
    {
        $formatted = number_format((float) $amount, 2, '.', '');
        [$int, $dec] = explode('.', $formatted);

        $negative = str_starts_with($int, '-');
        $int = ltrim($int, '-');

        if (strlen($int) > 3) {
            $last3 = substr($int, -3);
            $rest  = substr($int, 0, -3);
            $rest  = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $int   = $rest . ',' . $last3;
        }

        return ($negative ? '-' : '') . '₹' . $int . '.' . $dec;
    }

    public static function fromPaise(int $paise): string
    {
        return sprintf('%d.%02d', intdiv($paise, 100), $paise % 100);
    }
}
