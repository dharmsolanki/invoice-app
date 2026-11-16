<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentVoider
{
    public function void(User $user, int $paymentId, string $reason): Payment
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 200) {
            throw new InvalidArgumentException('Enter a reason (3 to 200 characters).');
        }

        return DB::transaction(function () use ($user, $paymentId, $reason) {
            // Doosre supplier ki payment mili to ModelNotFoundException (404).
            $payment = $user->payments()->whereKey($paymentId)->firstOrFail();

            // Invoice row lock: recorder ke saath ek hi order, taaki balance sahi rahe.
            $invoice = $user->invoices()->whereKey($payment->invoice_id)->lockForUpdate()->firstOrFail();

            $payment->refresh();

            // Pehle se void hai: kuch mat badlo, purana reason bacha rahe.
            if ($payment->voided_at) {
                return $payment;
            }

            $payment->forceFill(['voided_at' => now(), 'void_reason' => $reason])->save();

            $invoice->refreshPaymentStatus();

            return $payment;
        });
    }
}