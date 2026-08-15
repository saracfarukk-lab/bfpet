<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use Tests\TestCase;

class DoctorCommandTest extends TestCase
{
    protected bool $seed = false;

    public function test_it_reports_isolation_and_safety_state(): void
    {
        $this->artisan('kosar:doctor --json')
            ->assertExitCode(0)
            ->expectsOutputToContain('allow_live_writes');
    }

    public function test_it_flags_a_source_database_used_as_the_application_database(): void
    {
        $applicationDatabase = config('database.connections.'.config('database.default').'.database');

        config(['database.connections.legacy_grup.database' => $applicationDatabase]);

        $this->artisan('kosar:doctor')->assertExitCode(1);
    }
}
