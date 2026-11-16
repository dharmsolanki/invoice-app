<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    // line_subtotal / line_tax / line_total server calculate karega, form se nahi aayenge.
    protected $fillable = ['position', 'description', 'hsn_code', 'quantity', 'rate', 'gst_rate'];

    protected function casts(): array
    {
        return [
            'quantity'      => 'decimal:2',
            'rate'          => 'decimal:2',
            'gst_rate'      => 'decimal:2',
            'line_subtotal' => 'decimal:2',
            'line_tax'      => 'decimal:2',
            'line_total'    => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}