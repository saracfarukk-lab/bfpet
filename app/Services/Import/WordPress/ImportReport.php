<?php

declare(strict_types=1);

namespace App\Services\Import\WordPress;

final class ImportReport
{
    /** @var array<string, int> */
    public array $created = [];

    /** @var array<string, int> */
    public array $updated = [];

    /** @var array<string, int> */
    public array $skipped = [];

    /** @var list<string> */
    public array $warnings = [];

    public bool $dryRun = false;

    public function bump(string $type, string $action = 'created'): void
    {
        $bucket = match ($action) {
            'updated' => 'updated',
            'skipped' => 'skipped',
            default => 'created',
        };

        $this->{$bucket}[$type] = ($this->{$bucket}[$type] ?? 0) + 1;
    }

    public function warn(string $message): void
    {
        $this->warnings[] = $message;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'dry_run' => $this->dryRun,
            'created' => $this->created,
            'updated' => $this->updated,
            'skipped' => $this->skipped,
            'warnings' => $this->warnings,
        ];
    }
}
