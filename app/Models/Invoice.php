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

    public function claims(): HasMany
    {
        return $this->hasMany(PaymentClaim::class);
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
