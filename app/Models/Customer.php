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
use Illuminate\Support\Str;

/**
 * Magaza musterisi. Panel kullanicilari ayri tabloda (users) tutulur.
 */
#[Fillable([
    'email', 'password', 'first_name', 'last_name', 'phone',
    'company_name', 'tax_office', 'tax_number',
    'is_active', 'accepts_marketing', 'admin_note', 'credit_limit', 'legacy_wp_id',
    'created_by_user_id',
])]
#[Hidden(['password', 'legacy_password_hash', 'remember_token'])]
class Customer extends Authenticatable implements CanResetPasswordContract
{
    use CanResetPassword, HasFactory, Notifiable, SoftDeletes;

    public const PLACEHOLDER_EMAIL_SUFFIX = '@cari.invalid';

    public const APPROVAL_PENDING = 'pending';

    public const APPROVAL_APPROVED = 'approved';

    public const APPROVAL_REJECTED = 'rejected';

    /** @var array<string, mixed> */
    protected $attributes = [
        'approval_status' => self::APPROVAL_APPROVED,
    ];

    /** @var array<string, string> */
    public const APPROVAL_LABELS = [
        self::APPROVAL_PENDING => 'Onay bekliyor',
        self::APPROVAL_APPROVED => 'Onaylı',
        self::APPROVAL_REJECTED => 'Reddedildi',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'accepts_marketing' => 'boolean',
            'password_needs_rehash' => 'boolean',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'approved_at' => 'datetime',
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

    public function isApproved(): bool
    {
        return ($this->approval_status ?? self::APPROVAL_APPROVED) === self::APPROVAL_APPROVED;
    }

    public function isPendingApproval(): bool
    {
        return $this->approval_status === self::APPROVAL_PENDING;
    }

    public function isRejected(): bool
    {
        return $this->approval_status === self::APPROVAL_REJECTED;
    }

    public function approvalLabel(): string
    {
        return self::APPROVAL_LABELS[$this->approval_status ?? self::APPROVAL_APPROVED] ?? (string) $this->approval_status;
    }

    /**
     * Sahada e-postası alınmadan açılan carinin yer tutucu adresi. ".invalid"
     * hiçbir zaman gerçek bir alan adı olamaz; bu adrese e-posta gönderilmez.
     */
    public static function placeholderEmail(): string
    {
        return 'cari-'.Str::lower((string) Str::ulid()).self::PLACEHOLDER_EMAIL_SUFFIX;
    }

    /** Müşterinin gerçek e-postası; yer tutucu ise null. */
    public function contactEmail(): ?string
    {
        return str_ends_with((string) $this->email, self::PLACEHOLDER_EMAIL_SUFFIX) ? null : $this->email;
    }

    public function displayName(): string
    {
        return filled($this->company_name) ? (string) $this->company_name : $this->fullName();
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
