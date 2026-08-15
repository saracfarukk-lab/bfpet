<?php

declare(strict_types=1);

namespace App\Services\Import\WordPress;

use Illuminate\Database\Eloquent\Model;

class RankMathMapper
{
    public function __construct(private readonly ContentRewriter $rewrite) {}

    /**
     * @param  array<string, string>  $meta
     */
    public function apply(Model $model, array $meta): void
    {
        $robots = WordPressDump::maybeUnserialize($meta['rank_math_robots'] ?? '');
        $noindex = is_array($robots) && in_array('noindex', $robots, true);
        $nofollow = is_array($robots) && in_array('nofollow', $robots, true);

        $canonical = $this->canonical($meta['rank_math_canonical_url'] ?? $meta['rank_math_canonical'] ?? null);

        $attributes = [
            'title' => $this->blank($meta['rank_math_title'] ?? null),
            'description' => $this->blank($meta['rank_math_description'] ?? null),
            'canonical' => $canonical,
            'is_indexable' => ! $noindex,
            'is_followable' => ! $nofollow,
            'og_title' => $this->blank($meta['rank_math_facebook_title'] ?? null),
            'og_description' => $this->blank($meta['rank_math_facebook_description'] ?? null),
            'focus_keyword' => $this->blank($this->firstKeyword($meta['rank_math_focus_keyword'] ?? null)),
        ];

        $empty = $attributes['title'] === null
            && $attributes['description'] === null
            && $attributes['canonical'] === null
            && $attributes['og_title'] === null
            && $attributes['og_description'] === null
            && $attributes['focus_keyword'] === null
            && $attributes['is_indexable']
            && $attributes['is_followable'];

        if ($empty) {
            return;
        }

        $existing = $model->seoMeta()->first();

        if ($existing === null) {
            $model->seoMeta()->create($attributes);

            return;
        }

        $existing->update($attributes);
    }

    private function canonical(?string $value): ?string
    {
        $value = $this->blank($value);

        if ($value === null) {
            return null;
        }

        $rewritten = $this->rewrite->html($value);
        $path = parse_url($rewritten, PHP_URL_PATH) ?: $rewritten;

        return str_starts_with($path, '/') ? $path : '/'.$path;
    }

    private function firstKeyword(?string $value): ?string
    {
        $value = $this->blank($value);

        if ($value === null) {
            return null;
        }

        $parts = preg_split('/\s*,\s*/', $value) ?: [];

        return $this->blank($parts[0] ?? $value);
    }

    private function blank(?string $value): ?string
    {
        $value = is_string($value) ? trim($value) : $value;

        return $value === null || $value === '' ? null : $value;
    }
}
