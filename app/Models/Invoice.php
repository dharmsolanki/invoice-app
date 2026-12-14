<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    // Number, totals, status, token yahan nahi: woh sirf server set karega.
    protected $fillable = ['customer_id', 'invoice_date', 'due_date', 'notes'];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'due_date'     => 'date',
            'subtotal'     => 'decimal:2',
            'tax_total'    => 'decimal:2',
            'total'        => 'decimal:2',
            'seller_snapshot' => 'array',
            'customer_snapshot' => 'array',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Invoice banate waqt ka customer data (snapshot).
     * Snapshot na ho to abhi ka customer (safety fallback).
     */
    public function customerDetails(): array
    {
        if (! empty($this->customer_snapshot)) {
            return $this->customer_snapshot;
        }

        $customer = $this->customer;

        return [
            'name'    => $customer?->name,
            'phone'   => $customer?->phone,
            'email'   => $customer?->email,
            'gstin'   => $customer?->gstin,
            'address' => $customer?->address,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('position');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    // Void nahi hui payments. Inke hote invoice cancel ya amount-edit nahi hota.
    public function hasActivePayments(): bool
    {
        return $this->payments()->whereNull('voided_at')->exists();
    }

    public function totalInPaise(): int
    {
        return (int) round(((float) $this->total) * 100);
    }

    public function paidAmountInPaise(): int
    {
        $sum = $this->payments()->whereNull('voided_at')->sum('amount');

        return (int) round(((float) $sum) * 100);
    }

    // Payments ke jod se status nikalta hai. Record aur void dono yahi use karenge.
    public function refreshPaymentStatus(): void
    {
        // Cancelled invoice ka status payments se kabhi nahi badlega.
        if ($this->isCancelled()) {
            return;
        }

        $paid  = $this->paidAmountInPaise();
        $total = $this->totalInPaise();

        $status = $paid <= 0 ? 'pending' : ($paid >= $total ? 'paid' : 'partial');

        if ($this->status !== $status) {
            $this->forceFill(['status' => $status])->save();
        }
    }

    // Overdue stored nahi hota: due date guzar gayi aur paid nahi hua.
    public function getDisplayStatusAttribute(): string
    {
        if ($this->isCancelled()) {
            return 'cancelled';
        }
        if ($this->status !== 'paid' && $this->due_date && $this->due_date->lt(today())) {
            return 'overdue';
        }

        return $this->status;
    }

    // GST laga hai to "Tax Invoice", nahi to simple "Invoice".
    public function getDocumentTitleAttribute(): string
    {
        return (float) $this->tax_total > 0 ? 'Tax Invoice' : 'Invoice';
    }
}
