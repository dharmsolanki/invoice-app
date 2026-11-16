<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    // user_id, invoice_id, voided_at sirf server set karega.
    protected $fillable = ['amount', 'paid_on', 'method', 'reference', 'notes'];

    protected function casts(): array
    {
        return [
            'amount'    => 'decimal:2',
            'paid_on'   => 'date',
            'voided_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}