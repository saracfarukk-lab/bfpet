<?php

declare(strict_types=1);

namespace App\Auth;

/**
 * WordPress parola dogrulayici.
 *
 * WP 6.8+ `$wp$2y$`: `$wp` oneki + SHA-384 HMAC on-hash + bcrypt.
 * Eski phpass `$P$` / `$H$` ve duz bcrypt/argon2 de desteklenir.
 * Hash'ler loga yazilmaz.
 */
class WordPressPasswordHasher
{
    private const ITOA64 = './0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';

    private const WP_HMAC_KEY = 'wp-sha384';

    public function check(string $plain, string $hash): bool
    {
        if ($plain === '' || $hash === '') {
            return false;
        }

        if (strlen($plain) > 4096) {
            return false;
        }

        if (strlen($hash) <= 32) {
            return hash_equals($hash, md5($plain));
        }

        // WP 6.8: '$wp' . password_hash(hmac_sha384(password), bcrypt)
        if (str_starts_with($hash, '$wp')) {
            return password_verify($this->wordpressPrehash($plain), substr($hash, 3));
        }

        if (str_starts_with($hash, '$P$') || str_starts_with($hash, '$H$')) {
            $computed = $this->cryptPrivate($plain, $hash);

            return hash_equals($hash, $computed);
        }

        if (str_starts_with($hash, '$2y$') || str_starts_with($hash, '$2a$') || str_starts_with($hash, '$2b$') || str_starts_with($hash, '$argon2')) {
            return password_verify($plain, $hash);
        }

        return false;
    }

    /**
     * Test ve ornek hash uretimi. Canli WP hash'leriyle ayni algoritma.
     */
    public function wrapBcrypt(string $plain, int $cost = 4): string
    {
        return '$wp'.password_hash($this->wordpressPrehash($plain), PASSWORD_BCRYPT, ['cost' => $cost]);
    }

    private function wordpressPrehash(string $plain): string
    {
        return base64_encode(hash_hmac('sha384', $plain, self::WP_HMAC_KEY, true));
    }

    private function cryptPrivate(string $password, string $setting): string
    {
        $id = substr($setting, 0, 3);

        if ($id !== '$P$' && $id !== '$H$') {
            return '*0';
        }

        $countLog2 = strpos(self::ITOA64, $setting[3]);

        if ($countLog2 === false || $countLog2 < 7 || $countLog2 > 30) {
            return '*0';
        }

        $count = 1 << $countLog2;
        $salt = substr($setting, 4, 8);

        if (strlen($salt) !== 8) {
            return '*0';
        }

        $hash = md5($salt.$password, true);

        while ($count-- > 0) {
            $hash = md5($hash.$password, true);
        }

        return substr($setting, 0, 12).$this->encode64($hash, 16);
    }

    private function encode64(string $input, int $count): string
    {
        $output = '';
        $i = 0;

        do {
            $value = ord($input[$i++]);
            $output .= self::ITOA64[$value & 0x3F];

            if ($i < $count) {
                $value |= ord($input[$i]) << 8;
            }

            $output .= self::ITOA64[($value >> 6) & 0x3F];

            if ($i++ >= $count) {
                break;
            }

            if ($i < $count) {
                $value |= ord($input[$i]) << 16;
            }

            $output .= self::ITOA64[($value >> 12) & 0x3F];

            if ($i++ >= $count) {
                break;
            }

            $output .= self::ITOA64[($value >> 18) & 0x3F];
        } while ($i < $count);

        return $output;
    }
}
