<?php

declare(strict_types=1);

namespace Tests;

use App\Http\Middleware\EnsureTrailingSlash;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Yetki katalogu olmadan panel testleri anlamli calismaz; RefreshDatabase
     * kullanan her testte otomatik yuklenir.
     */
    protected bool $seed = true;

    protected string $seeder = DatabaseSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // Laravel HTTP test istemcisi sondaki "/" karakterini siler; bu
        // middleware gercek isteklerde birim testiyle dogrulanir.
        $this->withoutMiddleware(EnsureTrailingSlash::class);
    }
}
