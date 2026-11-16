<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class IfscLookup
{
    public static function isValidFormat(string $ifsc): bool
    {
        return (bool) preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc);
    }

    /**
     * status: invalid | not_found | unavailable | found
     * "unavailable" = bahari service band ya jawab nahi aaya: block nahi karte.
     */
    public function find(string $ifsc): array
    {
        $ifsc = strtoupper(trim($ifsc));

        if (! self::isValidFormat($ifsc)) {
            return ['status' => 'invalid'];
        }

        $cached = Cache::get('ifsc:' . $ifsc);
        if ($cached) {
            return $cached;
        }

        try {
            $response = Http::timeout(4)->acceptJson()->get('https://ifsc.razorpay.com/' . $ifsc);
        } catch (\Throwable $e) {
            return ['status' => 'unavailable'];
        }

        if ($response->status() === 404) {
            return ['status' => 'not_found'];
        }

        if (! $response->successful() || ! is_array($response->json())) {
            return ['status' => 'unavailable'];
        }

        $data = $response->json();

        $result = [
            'status'    => 'found',
            'bank'      => $data['BANK'] ?? null,
            'bank_code' => $data['BANKCODE'] ?? substr($ifsc, 0, 4),
            'branch'    => $data['BRANCH'] ?? null,
        ];

        // Branch ki details kam badalti hain: 30 din cache.
        Cache::put('ifsc:' . $ifsc, $result, now()->addDays(30));

        return $result;
    }
}