<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InvoiceCanceller
{
    public function cancel(User $user, int $invoiceId, string $reason): Invoice
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException('Enter a reason for cancelling this invoice.');
        }

        return DB::transaction(function () use ($user, $invoiceId, $reason) {
            // Sirf is supplier ka invoice; lock taaki saath me payment na ghus jaye.
            $invoice = $user->invoices()->lockForUpdate()->findOrFail($invoiceId);

            if ($invoice->isCancelled()) {
                throw new InvalidArgumentException('This invoice is already cancelled.');
            }

            if ($invoice->hasActivePayments()) {
                throw new InvalidArgumentException(
                    'This invoice has payments. Void the payments first, then cancel the invoice.'
                );
            }

            $invoice->forceFill([
                'status'        => 'cancelled',
                'cancelled_at'  => now(),
                'cancel_reason' => mb_substr($reason, 0, 200),
            ])->save();

            return $invoice;
        });
    }
}