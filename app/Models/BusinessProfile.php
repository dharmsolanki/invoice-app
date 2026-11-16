<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessProfile extends Model
{
    // user_id fillable nahi: owner relation se set hoga.
    protected $fillable = ['business_name', 'gstin', 'address', 'phone', 'email', 'upi_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}