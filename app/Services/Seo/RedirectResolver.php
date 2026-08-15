<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Redirect;
use App\Models\UrlMap;

class RedirectResolver
{
    public function find(string $path): ?Redirect
    {
        $path = UrlMap::normalize($path);

        $exact = Redirect::query()
            ->active()
            ->where('is_regex', false)
            ->where('source_path', $path)
            ->first();

        if ($exact !== null) {
            return $exact;
        }

        $rules = Redirect::query()
            ->active()
            ->where('is_regex', true)
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        foreach ($rules as $rule) {
            if ($rule->matches($path)) {
                return $rule;
            }
        }

        return null;
    }
}
