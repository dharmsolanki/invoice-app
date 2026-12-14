<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InvoiceUpdater
{
    /**
     * @param array $data   customer_id, invoice_date, due_date?, notes?
     * @param array $items  description, hsn_code?, quantity, rate, gst_rate
     */
    public function update(User $user, int $invoiceId, array $data, array $items): Invoice
    {
        return DB::transaction(function () use ($user, $invoiceId, $data, $items) {
            // Sirf is supplier ka invoice; lock taaki saath me payment/edit na ghuse.
            $invoice = $user->invoices()->lockForUpdate()->findOrFail($invoiceId);

            if ($invoice->isCancelled()) {
                throw new InvalidArgumentException('A cancelled invoice cannot be edited.');
            }

            // Payment hai: sirf due date aur notes.
            if ($invoice->hasActivePayments()) {
                return $this->updateLimited($invoice, $data);
            }

            return $this->updateFull($user, $invoice, $data, $items);
        });
    }

    private function updateLimited(Invoice $invoice, array $data): Invoice
    {
        $dueDate = ! empty($data['due_date']) ? Carbon::parse($data['due_date'])->startOfDay() : null;

        if ($dueDate && $dueDate->lt($invoice->invoice_date)) {
            throw new InvalidArgumentException('Due date cannot be before invoice date.');
        }

        $invoice->forceFill([
            'due_date' => $dueDate,
            'notes'    => $data['notes'] ?? null,
        ])->save();

        return $invoice->load('items');
    }

    private function updateFull(User $user, Invoice $invoice, array $data, array $items): Invoice
    {
        if (count($items) === 0) {
            throw new InvalidArgumentException('Add at least one item.');
        }

        // Doosre supplier ka customer hua to 404.
        $customer = $user->customers()->findOrFail($data['customer_id']);

        $invoiceDate = Carbon::parse($data['invoice_date'])->startOfDay();
        $dueDate     = ! empty($data['due_date']) ? Carbon::parse($data['due_date'])->startOfDay() : null;

        // Number fixed hai, isliye financial year nahi badal sakta.
        if (InvoiceNumberService::financialYear($invoiceDate) !== $invoice->financial_year) {
            throw new InvalidArgumentException(
                "Invoice date must stay within the financial year {$invoice->financial_year}, because the invoice number is fixed."
            );
        }

        if ($dueDate && $dueDate->lt($invoiceDate)) {
            throw new InvalidArgumentException('Due date cannot be before invoice date.');
        }

        $profile = $user->businessProfile;

        if (! $profile) {
            throw new InvalidArgumentException('Complete your business profile before editing invoices.');
        }

        $chargesGst = collect($items)->contains(fn ($i) => (float) ($i['gst_rate'] ?? 0) > 0);

        if ($chargesGst && ! filled($profile->gstin)) {
            throw new InvalidArgumentException('Add your GSTIN in Business profile to charge GST.');
        }

        $calc = InvoiceCalculator::calculate($items);

        $customerChanged = $invoice->customer_id !== $customer->id;

        $invoice->forceFill([
            'customer_id'  => $customer->id,
            'invoice_date' => $invoiceDate,
            'due_date'     => $dueDate,
            'notes'        => $data['notes'] ?? null,
            'subtotal'     => $calc['subtotal'],
            'tax_total'    => $calc['tax_total'],
            'total'        => $calc['total'],
        ]);

        // Customer wahi hai to purana snapshot waisa hi. Badla to naye customer ka.
        if ($customerChanged) {
            $invoice->customer_snapshot = $customer->only(['name', 'phone', 'email', 'gstin', 'address']);
        }

        $invoice->save();

        $invoice->items()->delete();

        foreach ($calc['items'] as $line) {
            $invoice->items()->forceCreate($line);
        }

        $invoice->refreshPaymentStatus();

        return $invoice->load('items');
    }
}