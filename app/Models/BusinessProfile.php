<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessProfile extends Model
{
    // user_id fillable nahi: owner relation se set hoga.
    protected $fillable = [
        'business_name', 'gstin', 'address', 'phone', 'email', 'upi_id',
        'bank_name', 'account_holder', 'account_number', 'ifsc',
    ];

    // Teeno hon tabhi bank details "poori" maani jaayengi.
    public function hasBankDetails(): bool
    {
        return filled($this->bank_name) && filled($this->account_number) && filled($this->ifsc);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}