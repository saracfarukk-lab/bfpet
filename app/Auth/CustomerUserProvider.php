<?php

declare(strict_types=1);

namespace App\Auth;

use App\Models\Customer;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Hashing\Hasher as HasherContract;

class CustomerUserProvider extends EloquentUserProvider
{
    public function __construct(HasherContract $hasher, WordPressPasswordHasher $wordpress)
    {
        parent::__construct($hasher, Customer::class);

        $this->wordpress = $wordpress;
    }

    private WordPressPasswordHasher $wordpress;

    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        $plain = (string) ($credentials['password'] ?? '');

        if (! $user instanceof Customer || $plain === '') {
            return parent::validateCredentials($user, $credentials);
        }

        if ($user->password_needs_rehash && filled($user->legacy_password_hash)) {
            if (! $this->wordpress->check($plain, (string) $user->legacy_password_hash)) {
                return false;
            }

            $user->forceFill([
                'password' => $plain,
                'legacy_password_hash' => null,
                'password_needs_rehash' => false,
            ])->save();

            return true;
        }

        return parent::validateCredentials($user, $credentials);
    }
}
