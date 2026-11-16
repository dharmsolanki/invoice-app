<?php

namespace App\Services;

use InvalidArgumentException;

class InvoiceCalculator
{
    // GST 2.0 (22 Sep 2025): 12% aur 28% slab hat chuke hain.
    public const ALLOWED_GST_RATES = [0, 0.25, 3, 5, 18, 40];

    public const MAX_QUANTITY = 99999.99;
    public const MAX_RATE = 9999999.99;

    public static function calculate(array $items): array
    {
        if (count($items) === 0) {
            throw new InvalidArgumentException('Add at least one item.');
        }

        $lines = [];
        $subtotal = 0; // paise
        $tax = 0;      // paise

        foreach (array_values($items) as $index => $item) {
            $n = $index + 1;

            $description = trim((string) ($item['description'] ?? ''));
            $qty  = (float) ($item['quantity'] ?? 0);
            $rate = (float) ($item['rate'] ?? 0);
            $gst  = (float) ($item['gst_rate'] ?? 0);

            if ($description === '') {
                throw new InvalidArgumentException("Item {$n}: description is required.");
            }
            if ($qty <= 0 || $qty > self::MAX_QUANTITY) {
                throw new InvalidArgumentException("Item {$n}: quantity must be above 0 and up to 99999.99.");
            }
            if ($rate < 0 || $rate > self::MAX_RATE) {
                throw new InvalidArgumentException("Item {$n}: rate must be between 0 and 9999999.99.");
            }
            if (! in_array($gst, self::ALLOWED_GST_RATES)) {
                throw new InvalidArgumentException("Item {$n}: GST rate {$gst}% is not allowed.");
            }

            $qtyH  = (int) round($qty * 100);   // quantity x 100
            $rateP = (int) round($rate * 100);  // rate in paise
            $gstH  = (int) round($gst * 100);   // gst percent x 100

            // Integer math, round half up.
            $lineSub   = intdiv($qtyH * $rateP + 50, 100);
            $lineTax   = intdiv($lineSub * $gstH + 5000, 10000);
            $lineTotal = $lineSub + $lineTax;

            $subtotal += $lineSub;
            $tax      += $lineTax;

            $lines[] = [
                'position'      => $n,
                'description'   => $description,
                'hsn_code'      => ($item['hsn_code'] ?? null) ?: null,
                'quantity'      => self::money($qtyH),
                'rate'          => self::money($rateP),
                'gst_rate'      => number_format($gst, 2, '.', ''),
                'line_subtotal' => self::money($lineSub),
                'line_tax'      => self::money($lineTax),
                'line_total'    => self::money($lineTotal),
            ];
        }

        return [
            'items'     => $lines,
            'subtotal'  => self::money($subtotal),
            'tax_total' => self::money($tax),
            'total'     => self::money($subtotal + $tax),
        ];
    }

    // 12345 paise => "123.45"
    private static function money(int $paise): string
    {
        return sprintf('%d.%02d', intdiv($paise, 100), $paise % 100);
    }
}