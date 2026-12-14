<?php

namespace App\Support;

class Upi
{
    // Aam UPI payment ki limit (NPCI): ₹1,00,000 per transaction.
    // Verified merchant categories me ₹5 lakh tak hoti hai, par wo hum pata nahi kar sakte.
    public const LIMIT = 100000;

    public static function exceedsLimit(string|float|int $amount): bool
    {
        return (float) $amount > self::LIMIT;
    }
    /**
     * UPI payment link. UPI ID galat/khali ho ya amount 0 ho to null.
     * $amount: "1234.50" jaisa string ya number.
     */
    public static function link(?string $upiId, string $payeeName, string|float|int $amount, string $note): ?string
    {
        $upiId = trim((string) $upiId);

        if (! preg_match('/^[a-z0-9._-]{2,64}@[a-z][a-z0-9]{1,63}$/', $upiId)) {
            return null;
        }

        if ((float) $amount <= 0) {
            return null;
        }

        return 'upi://pay?pa=' . $upiId
            . '&pn=' . rawurlencode(mb_substr($payeeName ?: 'Seller', 0, 40))
            . '&am=' . number_format((float) $amount, 2, '.', '')
            . '&cu=INR'
            . '&tn=' . rawurlencode(mb_substr($note, 0, 50));
    }
}