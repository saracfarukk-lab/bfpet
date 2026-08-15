<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InquiryStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'name', 'phone', 'email', 'product_id', 'subject', 'message', 'kvkk_accepted',
    'status', 'internal_note', 'ip_address',
])]
class ContactInquiry extends Model
{
    protected $attributes = [
        'status' => 'new',
        'kvkk_accepted' => false,
    ];

    protected function casts(): array
    {
        return [
            'status' => InquiryStatus::class,
            'kvkk_accepted' => 'boolean',
        ];
    }
}
