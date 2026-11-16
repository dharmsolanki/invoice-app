<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use LogicException;

class InvoiceNumberService
{
    // 1 Apr 2026 .. 31 Mar 2027 => "2026-27"
    public static function financialYear(CarbonInterface $date): string
    {
        $startYear = $date->month >= 4 ? $date->year : $date->year - 1;

        return $startYear . '-' . substr((string) ($startYear + 1), -2);
    }

    /**
     * Next number for this supplier and date.
     * Must run inside DB::transaction(), jisme invoice bhi save ho.
     */
    public function next(int $userId, CarbonInterface $date): array
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('InvoiceNumberService::next() must run inside a DB transaction.');
        }

        // Is supplier ke baaki requests yahan intezaar karenge.
        User::whereKey($userId)->lockForUpdate()->firstOrFail();

        $fy = self::financialYear($date);

        $sequence = (int) Invoice::where('user_id', $userId)
            ->where('financial_year', $fy)
            ->max('sequence') + 1;

        return [
            'financial_year' => $fy,
            'sequence'       => $sequence,
            'invoice_number' => sprintf('INV/%s/%04d', $fy, $sequence),
        ];
    }
}