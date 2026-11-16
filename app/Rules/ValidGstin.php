<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidGstin implements ValidationRule
{
    private const CHARS = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    // Aam taur par google se copy hone wale sample PAN.
    private const SAMPLE_PANS = ['AAAAA0000A', 'ABCDE1234F'];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $g = strtoupper(trim((string) $value));

        if (! preg_match('/^[0-9]{2}[A-Z]{3}[PCHFATBLJG][A-Z][0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', $g)) {
            $fail('Enter a valid 15-character GSTIN.');
            return;
        }

        $state = (int) substr($g, 0, 2);
        if (! (($state >= 1 && $state <= 38) || in_array($state, [97, 99], true))) {
            $fail('This GSTIN has an invalid state code.');
            return;
        }

        if (in_array(substr($g, 2, 10), self::SAMPLE_PANS, true)) {
            $fail('This looks like a sample GSTIN. Enter your real GSTIN.');
            return;
        }

        if (self::checkChar(substr($g, 0, 14)) !== $g[14]) {
            $fail('This GSTIN is not valid. Check each character.');
        }
    }

    // GSTIN ka 15th character: pehle 14 se nikalta hai (base-36 checksum).
    private static function checkChar(string $first14): string
    {
        $sum = 0;

        foreach (str_split($first14) as $i => $ch) {
            $product = strpos(self::CHARS, $ch) * ($i % 2 === 0 ? 1 : 2);
            $sum += intdiv($product, 36) + ($product % 36);
        }

        return self::CHARS[(36 - ($sum % 36)) % 36];
    }
}