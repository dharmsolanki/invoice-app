<?php

namespace App\Services;

use App\Exceptions\SimilarInvoiceException;
use App\Models\Invoice;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class InvoiceCreator
{
    // Itne minute ke andar same customer + same total par warning.
    private const SIMILAR_WINDOW_MINUTES = 10;

    public function __construct(private InvoiceNumberService $numbers)
    {
    }

    /**
     * @param array $data  customer_id, invoice_date, due_date?, notes?, client_token?, confirm_similar?
     * @param array $items description, hsn_code?, quantity, rate, gst_rate
     */
    public function create(User $user, array $data, array $items): Invoice
    {
        // Same form dobara aaya (double-click ya retry): purana invoice hi lauta do.
        if (! empty($data['client_token'])) {
            $existing = $user->invoices()->where('client_token', $data['client_token'])->first();

            if ($existing) {
                return $existing->load('items');
            }
        }

        // Doosre supplier ka customer hua to ModelNotFoundException (404).
        $customer = $user->customers()->findOrFail($data['customer_id']);

        $invoiceDate = Carbon::parse($data['invoice_date'])->startOfDay();
        $dueDate = ! empty($data['due_date']) ? Carbon::parse($data['due_date'])->startOfDay() : null;

        if ($dueDate && $dueDate->lt($invoiceDate)) {
            throw new InvalidArgumentException('Due date cannot be before invoice date.');
        }

        $profile = $user->businessProfile;

        if (! $profile) {
            throw new InvalidArgumentException('Complete your business profile before creating invoices.');
        }

        if (! $user->hasAcceptedDeclaration()) {
            throw new InvalidArgumentException('Accept the declaration in Business profile before creating invoices.');
        }

        $hasGstin = filled($profile->gstin);
        $chargesGst = collect($items)->contains(fn ($i) => (float) ($i['gst_rate'] ?? 0) > 0);

        if ($chargesGst && ! $hasGstin) {
            throw new InvalidArgumentException('Add your GSTIN in Business profile to charge GST.');
        }

        $calc = InvoiceCalculator::calculate($items);

        // Similar invoice: same customer, same total, pichle 10 minute mein.
        if (empty($data['confirm_similar'])) {
            $similar = $user->invoices()
                ->where('customer_id', $customer->id)
                ->where('total', $calc['total'])
                ->where('created_at', '>=', now()->subMinutes(self::SIMILAR_WINDOW_MINUTES))
                ->latest('id')
                ->first();

            if ($similar) {
                throw new SimilarInvoiceException(
                    $similar->invoice_number,
                    (string) $similar->total,
                    $similar->created_at->diffForHumans(),
                );
            }
        }

        return DB::transaction(function () use ($user, $customer, $data, $invoiceDate, $dueDate, $calc, $profile) {
            if (($data['number_mode'] ?? 'auto') === 'manual') {
                $manualNumber = trim((string) ($data['invoice_number'] ?? ''));

                if ($manualNumber === '') {
                    throw new InvalidArgumentException('Enter an invoice number, or choose Auto.');
                }

                $number = $this->numbers->manual($user->id, $invoiceDate, $manualNumber);
            } else {
                $number = $this->numbers->next($user->id, $invoiceDate);
            }

            $invoice = new Invoice([
                'customer_id'  => $customer->id,
                'invoice_date' => $invoiceDate,
                'due_date'     => $dueDate,
                'notes'        => $data['notes'] ?? null,
            ]);

            $invoice->user_id         = $user->id;
            $invoice->financial_year  = $number['financial_year'];
            $invoice->sequence        = $number['sequence'];
            $invoice->invoice_number  = $number['invoice_number'];
            $invoice->subtotal        = $calc['subtotal'];
            $invoice->tax_total       = $calc['tax_total'];
            $invoice->total           = $calc['total'];
            $invoice->status          = 'pending';
            $invoice->public_token    = Str::random(40);
            $invoice->client_token    = $data['client_token'] ?? null;
            $invoice->seller_snapshot = $profile->only(['business_name', 'gstin', 'address', 'phone', 'email', 'upi_id']);
            $invoice->customer_snapshot = $customer->only(['name', 'phone', 'email', 'gstin', 'address']);
            $invoice->save();

            foreach ($calc['items'] as $line) {
                $invoice->items()->forceCreate($line);
            }

            return $invoice->load('items');
        });
    }
}