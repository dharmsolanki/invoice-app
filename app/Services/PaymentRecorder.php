<?php

namespace App\Services;

use App\Exceptions\SharedReferenceException;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentRecorder
{
    public const METHODS = ['upi', 'bank_transfer', 'cash', 'cheque', 'other'];

    private const REFERENCE_REQUIRED = ['upi', 'bank_transfer'];

    public function __construct(private IfscLookup $ifscLookup)
    {
    }

    public function record(User $user, int $invoiceId, array $data): Payment
    {
        $method = (string) ($data['method'] ?? '');
        if (! in_array($method, self::METHODS, true)) {
            throw new InvalidArgumentException('Choose a valid payment method.');
        }
        $isCheque = $method === 'cheque';

        $amount = trim((string) ($data['amount'] ?? ''));
        if (! preg_match('/^\d+(\.\d{1,2})?$/', $amount)) {
            throw new InvalidArgumentException('Enter the amount as a number with up to 2 decimals.');
        }
        $amountPaise = (int) round(((float) $amount) * 100);
        if ($amountPaise <= 0) {
            throw new InvalidArgumentException('Enter an amount above 0.');
        }

        $paidOn = Carbon::parse((string) ($data['paid_on'] ?? ''))->startOfDay();
        if ($paidOn->gt(today())) {
            throw new InvalidArgumentException('Payment date cannot be in the future.');
        }

        $reference = strtoupper(trim((string) ($data['reference'] ?? '')));
        $reference = $reference === '' ? null : $reference;

        if ($isCheque) {
            if ($reference === null || ! preg_match('/^\d{6}$/', $reference)) {
                throw new InvalidArgumentException('Cheque number must be 6 digits.');
            }
        } else {
            if ($reference === null && in_array($method, self::REFERENCE_REQUIRED, true)) {
                throw new InvalidArgumentException('Enter the UTR / reference number.');
            }
            if ($reference !== null && ! preg_match('/^[A-Z0-9\-\/]{4,40}$/', $reference)) {
                throw new InvalidArgumentException('Reference can have letters, numbers, - and / only (4 to 40 characters).');
            }
        }

        // Comparison ke liye saaf form: sirf A-Z aur 0-9.
        $referenceKey = null;
        if ($reference !== null) {
            $referenceKey = preg_replace('/[^A-Z0-9]/', '', $reference);
            if (strlen($referenceKey) < 4) {
                throw new InvalidArgumentException('Reference must have at least 4 letters or numbers.');
            }
        }

        $notes = trim((string) ($data['notes'] ?? ''));
        $notes = $notes === '' ? null : $notes;
        if ($notes !== null && mb_strlen($notes) > 500) {
            throw new InvalidArgumentException('Notes can be up to 500 characters.');
        }

        // Cheque ki bank: IFSC se. Lookup transaction se BAHAR (lock ke andar network nahi).
        $bank = ['ifsc' => null, 'code' => null, 'name' => null, 'branch' => null];

        if ($isCheque) {
            $ifsc  = strtoupper(trim((string) ($data['cheque_ifsc'] ?? '')));
            $found = $this->ifscLookup->find($ifsc);

            if ($found['status'] === 'invalid') {
                throw new InvalidArgumentException('Enter a valid 11-character IFSC (4 letters, then 0, then 6 letters or numbers).');
            }
            if ($found['status'] === 'not_found') {
                throw new InvalidArgumentException('We could not find this IFSC. Check the IFSC printed on the cheque.');
            }

            // "unavailable" par block nahi: sirf bank ka code (pehle 4 letters) save hota hai.
            $bank = [
                'ifsc'   => $ifsc,
                'code'   => substr($ifsc, 0, 4),
                'name'   => isset($found['bank']) ? mb_substr((string) $found['bank'], 0, 100) : null,
                'branch' => isset($found['branch']) ? mb_substr((string) $found['branch'], 0, 100) : null,
            ];
        }

        $token     = $data['client_token'] ?? null;
        $confirmed = (bool) ($data['confirm_shared_reference'] ?? false);

        return DB::transaction(function () use ($user, $invoiceId, $method, $isCheque, $amountPaise, $paidOn, $reference, $referenceKey, $notes, $bank, $token, $confirmed) {
            // Doosre ka invoice mila to ModelNotFoundException. Row lock: paralel payments line mein.
            $invoice = $user->invoices()->whereKey($invoiceId)->lockForUpdate()->firstOrFail();

            // Same form dobara aaya (double-click ya retry): purani payment hi lauta do.
            if ($token !== null) {
                $existing = $user->payments()->where('client_token', $token)->first();

                if ($existing) {
                    return $existing;
                }
            }

            if ($invoice->isCancelled()) {
                throw new InvalidArgumentException('This invoice is cancelled. Payments cannot be added.');
            }

            if ($paidOn->lt($invoice->invoice_date)) {
                throw new InvalidArgumentException('Payment date cannot be before the invoice date.');
            }

            $balance = $invoice->totalInPaise() - $invoice->paidAmountInPaise();

            if ($balance <= 0) {
                throw new InvalidArgumentException('This invoice is already fully paid.');
            }
            if ($amountPaise > $balance) {
                throw new InvalidArgumentException(
                    'Amount is more than the balance due (' . Money::inr(self::fromPaise($balance)) . ').'
                );
            }

            $sharedConfirmed = false;

            if ($referenceKey !== null) {
                // Rule 1: isi invoice par same reference, block.
                // Cheque: same bank + same number. Baaki: same reference (cheque ke alawa).
                $dup = $invoice->payments()->whereNull('voided_at')->where('reference_key', $referenceKey);

                if ($isCheque) {
                    $dup->where('method', 'cheque')->where('cheque_bank_code', $bank['code']);
                } else {
                    $dup->where('method', '!=', 'cheque');
                }

                if ($dup->exists()) {
                    throw new InvalidArgumentException(
                        $isCheque
                            ? 'A payment with this cheque number from this bank is already recorded for this invoice.'
                            : 'A payment with this reference is already recorded for this invoice.'
                    );
                }

                // Doosre invoices par same reference (sirf is supplier ke apne data mein).
                $query = $user->payments()
                    ->whereNull('voided_at')
                    ->where('reference_key', $referenceKey)
                    ->where('invoice_id', '!=', $invoice->id)
                    ->with('invoice.customer');

                if ($isCheque) {
                    // Cheque: same bank + same number + same customer, tab confirm.
                    // Alag customer ya alag bank par koi warning nahi.
                    $matches = $query->where('method', 'cheque')
                        ->where('cheque_bank_code', $bank['code'])
                        ->get()
                        ->filter(fn ($p) => (int) $p->invoice->customer_id === (int) $invoice->customer_id);
                } else {
                    $matches = $query->where('method', '!=', 'cheque')->get();

                    // UTR alag customer ke invoice par: block.
                    $other = $matches->first(
                        fn ($p) => (int) $p->invoice->customer_id !== (int) $invoice->customer_id
                    );

                    if ($other) {
                        throw new InvalidArgumentException(
                            'This reference is already recorded for ' . $other->invoice->customer->name
                            . ' (invoice ' . $other->invoice->invoice_number . '). It cannot be used for a different customer.'
                        );
                    }
                }

                if ($matches->isNotEmpty()) {
                    if (! $confirmed) {
                        throw new SharedReferenceException(
                            $matches->map(fn ($p) => [
                                'invoice_number' => $p->invoice->invoice_number,
                                'amount'         => (string) $p->amount,
                                'paid_on'        => $p->paid_on->format('d M Y'),
                            ])->values()->all(),
                            $isCheque,
                        );
                    }

                    $sharedConfirmed = true;
                }
            }

            $payment = new Payment([
                'amount'    => self::fromPaise($amountPaise),
                'paid_on'   => $paidOn,
                'method'    => $method,
                'reference' => $reference,
                'notes'     => $notes,
            ]);
            $payment->user_id                    = $user->id;
            $payment->invoice_id                 = $invoice->id;
            $payment->client_token               = $token;
            $payment->reference_key              = $referenceKey;
            $payment->shared_reference_confirmed = $sharedConfirmed;
            $payment->cheque_ifsc                = $bank['ifsc'];
            $payment->cheque_bank_code           = $bank['code'];
            $payment->cheque_bank_name           = $bank['name'];
            $payment->cheque_branch              = $bank['branch'];
            $payment->save();

            $invoice->refreshPaymentStatus();

            return $payment;
        });
    }

    private static function fromPaise(int $paise): string
    {
        return sprintf('%d.%02d', intdiv($paise, 100), $paise % 100);
    }
}