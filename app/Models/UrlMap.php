<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['path', 'routable_type', 'routable_id'])]
class UrlMap extends Model
{
    /**
     * @return MorphTo<Model, $this>
     */
    public function routable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Tum yollar bastan ve sondan "/" ile normalize edilir.
     * WooCommerce sondaki "/" duzenini kullaniyordu ve bu korunur.
     */
    public static function normalize(string $path): string
    {
        $path = '/'.trim(parse_url($path, PHP_URL_PATH) ?: $path, '/');

        if ($path === '/') {
            return '/';
        }

        if (str_contains(basename($path), '.')) {
            return $path;
        }

        return config('kosar.urls.trailing_slash') ? $path.'/' : $path;
    }

    public static function resolve(string $path): ?self
    {
        return self::query()
            ->with('routable')
            ->where('path', self::normalize($path))
            ->first();
    }
}
