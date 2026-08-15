<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Auth\WordPressPasswordHasher;
use PHPUnit\Framework\TestCase;

class WordPressPasswordHasherTest extends TestCase
{
    public function test_wordpress_68_hash_round_trips_without_double_dollar_prefix(): void
    {
        $hasher = new WordPressPasswordHasher;
        $hash = $hasher->wrapBcrypt('gizli-parola');

        $this->assertTrue(str_starts_with($hash, '$wp$2y$'));
        $this->assertFalse(str_contains($hash, '$wp$$'));
        $this->assertTrue($hasher->check('gizli-parola', $hash));
        $this->assertFalse($hasher->check('yanlis', $hash));
    }

    public function test_plain_bcrypt_hashes_are_accepted(): void
    {
        $hash = password_hash('abc', PASSWORD_BCRYPT, ['cost' => 4]);

        $this->assertTrue((new WordPressPasswordHasher)->check('abc', $hash));
        $this->assertFalse((new WordPressPasswordHasher)->check('xyz', $hash));
    }
}
