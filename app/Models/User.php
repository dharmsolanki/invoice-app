<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Support\Declaration;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function paymentClaims(): HasMany
    {
        return $this->hasMany(PaymentClaim::class);
    }

    public function businessProfile(): HasOne
    {
        return $this->hasOne(BusinessProfile::class);
    }

    public function declarationAcceptances(): HasMany
    {
        return $this->hasMany(DeclarationAcceptance::class);
    }

    public function hasAcceptedDeclaration(): bool
    {
        return $this->declarationAcceptances()
            ->where('version', Declaration::VERSION)
            ->exists();
    }

    public function acceptDeclaration(?string $ip = null): void
    {
        // Pehle se accept kiya hai to naya record nahi banta.
        $this->declarationAcceptances()->firstOrCreate(
            ['version' => Declaration::VERSION],
            ['ip_address' => $ip, 'accepted_at' => now()],
        );
    }
}
