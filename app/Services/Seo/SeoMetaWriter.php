<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\SeoMeta;
use Illuminate\Database\Eloquent\Model;

/**
 * Panel formlarindaki ortak SEO bolumunu okur ve kaydeder.
 *
 * Ayni alan seti urun, kategori, marka, etiket, sayfa ve blog yazisinda
 * kullanildigi icin kural ve yazma mantigi tek yerde tutulur.
 */
class SeoMetaWriter
{
    /**
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'seo' => ['array'],
            'seo.title' => ['nullable', 'string', 'max:255'],
            'seo.description' => ['nullable', 'string', 'max:500'],
            'seo.canonical' => ['nullable', 'string', 'max:500'],
            'seo.is_indexable' => ['boolean'],
            'seo.is_followable' => ['boolean'],
            'seo.og_title' => ['nullable', 'string', 'max:255'],
            'seo.og_description' => ['nullable', 'string', 'max:500'],
            'seo.og_image_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'seo.breadcrumb_title' => ['nullable', 'string', 'max:255'],
            'seo.focus_keyword' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function save(Model $model, array $input): void
    {
        $attributes = [
            'title' => $this->nullIfBlank($input['title'] ?? null),
            'description' => $this->nullIfBlank($input['description'] ?? null),
            'canonical' => $this->nullIfBlank($input['canonical'] ?? null),
            'is_indexable' => (bool) ($input['is_indexable'] ?? true),
            'is_followable' => (bool) ($input['is_followable'] ?? true),
            'og_title' => $this->nullIfBlank($input['og_title'] ?? null),
            'og_description' => $this->nullIfBlank($input['og_description'] ?? null),
            'og_image_media_id' => $input['og_image_media_id'] ?? null,
            'breadcrumb_title' => $this->nullIfBlank($input['breadcrumb_title'] ?? null),
            'focus_keyword' => $this->nullIfBlank($input['focus_keyword'] ?? null),
        ];

        /** @var SeoMeta|null $existing */
        $existing = $model->seoMeta()->first();

        // Tum alanlar bos ve indeksleme varsayilandaysa kayit tutulmaz.
        if ($this->isEmpty($attributes)) {
            $existing?->delete();

            return;
        }

        $existing !== null
            ? $existing->update($attributes)
            : $model->seoMeta()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function isEmpty(array $attributes): bool
    {
        if ($attributes['is_indexable'] === false || $attributes['is_followable'] === false) {
            return false;
        }

        foreach ($attributes as $key => $value) {
            if (in_array($key, ['is_indexable', 'is_followable'], true)) {
                continue;
            }

            if (filled($value)) {
                return false;
            }
        }

        return true;
    }

    private function nullIfBlank(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : $value;

        return blank($value) ? null : (string) $value;
    }
}
