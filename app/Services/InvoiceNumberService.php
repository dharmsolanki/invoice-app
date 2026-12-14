<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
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
     * Next auto number for this supplier and date.
     * Must run inside DB::transaction(), jisme invoice bhi save ho.
     */
    public function next(int $userId, CarbonInterface $date): array
    {
        $this->lockUser($userId);

        $fy = self::financialYear($date);

        $sequence = (int) Invoice::where('user_id', $userId)
            ->where('financial_year', $fy)
            ->max('sequence') + 1;

        // Manual number se takrao to agla number lo.
        do {
            $number = sprintf('INV/%s/%04d', $fy, $sequence);

            $taken = Invoice::where('user_id', $userId)
                ->where('invoice_number', $number)
                ->exists();

            if ($taken) {
                $sequence++;
            }
        } while ($taken);

        return [
            'financial_year' => $fy,
            'sequence'       => $sequence,
            'invoice_number' => $number,
        ];
    }

    /**
     * Supplier ka khud ka number. Sequence NULL rahega (auto series nahi chhedta).
     * Must run inside DB::transaction(), jisme invoice bhi save ho.
     */
    public function manual(int $userId, CarbonInterface $date, string $number): array
    {
        $this->lockUser($userId);

        $number = strtoupper(trim($number));

        $taken = Invoice::where('user_id', $userId)
            ->whereRaw('UPPER(invoice_number) = ?', [$number])
            ->exists();

        if ($taken) {
            throw new InvalidArgumentException("Invoice number {$number} is already used.");
        }

        return [
            'financial_year' => self::financialYear($date),
            'sequence'       => null,
            'invoice_number' => $number,
        ];
    }

    private function lockUser(int $userId): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('InvoiceNumberService must run inside a DB transaction.');
        }

        // Is supplier ke baaki requests yahan intezaar karenge.
        User::whereKey($userId)->lockForUpdate()->firstOrFail();
    }
}