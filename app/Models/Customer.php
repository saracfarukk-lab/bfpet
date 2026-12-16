<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Notifications\PasswordResetNotifier;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Magaza musterisi. Panel kullanicilari ayri tabloda (users) tutulur.
 */
#[Fillable([
    'email', 'password', 'first_name', 'last_name', 'phone',
    'is_active', 'accepts_marketing', 'admin_note', 'credit_limit', 'legacy_wp_id',
])]
#[Hidden(['password', 'legacy_password_hash', 'remember_token'])]
class Customer extends Authenticatable implements CanResetPasswordContract
{
    use CanResetPassword, HasFactory, Notifiable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'accepts_marketing' => 'boolean',
            'password_needs_rehash' => 'boolean',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'credit_limit' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<CustomerAddress, $this>
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class);
    }

    /**
     * @return BelongsToMany<CustomerGroup, $this>
     */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(CustomerGroup::class)->orderBy('position')->orderBy('name');
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<Cart, $this>
     */
    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class);
    }

    public function defaultAddress(string $type): ?CustomerAddress
    {
        return $this->addresses()
            ->where('type', $type)
            ->orderByDesc('is_default')
            ->first();
    }

    public function fullName(): string
    {
        return trim("{$this->first_name} {$this->last_name}") ?: $this->email;
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        app(PasswordResetNotifier::class)->send($this, $token);
    }
}
