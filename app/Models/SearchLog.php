<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['term', 'results_count', 'ip'])]
class SearchLog extends Model
{
    protected function casts(): array
    {
        return [
            'results_count' => 'integer',
        ];
    }
}
