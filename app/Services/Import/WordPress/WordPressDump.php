<?php

declare(strict_types=1);

namespace App\Services\Import\WordPress;

use DateTimeImmutable;
use Illuminate\Support\Str;
use Throwable;

/**
 * Salt okunur WordPress goruntusu. Testler bu DTO'yu bellekten kurar;
 * canli import DatabaseWordPressLoader ile doldurur.
 */
final class WordPressDump
{
    /**
     * @param  array<int, array<string, mixed>>  $posts
     * @param  array<int, array<string, string>>  $postMeta
     * @param  array<int, array<string, mixed>>  $terms
     * @param  array<int, array<string, mixed>>  $termTaxonomies
     * @param  list<array{object_id: int, term_taxonomy_id: int}>  $termRelationships
     * @param  array<int, array<string, string>>  $termMeta
     * @param  array<int, array<string, mixed>>  $users
     * @param  array<int, array<string, string>>  $userMeta
     * @param  array<int, array<string, mixed>>  $orders
     * @param  array<int, list<array<string, mixed>>>  $orderAddresses
     * @param  array<int, list<array<string, mixed>>>  $orderItems
     * @param  array<int, array<string, string>>  $orderItemMeta
     * @param  list<array<string, mixed>>  $redirections
     * @param  array<string, mixed>  $options
     * @param  list<array<string, mixed>>  $attributeTaxonomies
     */
    public function __construct(
        public array $posts = [],
        public array $postMeta = [],
        public array $terms = [],
        public array $termTaxonomies = [],
        public array $termRelationships = [],
        public array $termMeta = [],
        public array $users = [],
        public array $userMeta = [],
        public array $orders = [],
        public array $orderAddresses = [],
        public array $orderItems = [],
        public array $orderItemMeta = [],
        public array $redirections = [],
        public array $options = [],
        public array $attributeTaxonomies = [],
    ) {}

    /**
     * @param  list<string>  $statuses
     * @return list<array<string, mixed>>
     */
    public function postsOf(string $type, array $statuses = ['publish']): array
    {
        $rows = [];

        foreach ($this->posts as $post) {
            if (($post['post_type'] ?? '') !== $type) {
                continue;
            }

            if ($statuses !== [] && ! in_array($post['post_status'] ?? '', $statuses, true)) {
                continue;
            }

            $rows[] = $post;
        }

        usort($rows, fn (array $a, array $b): int => ((int) ($a['menu_order'] ?? 0)) <=> ((int) ($b['menu_order'] ?? 0)));

        return $rows;
    }

    public function post(int $id): ?array
    {
        return $this->posts[$id] ?? null;
    }

    public function meta(int $postId, string $key, ?string $default = null): ?string
    {
        $value = $this->postMeta[$postId][$key] ?? $default;

        return $value === null ? null : (string) $value;
    }

    /**
     * @return array<string, string>
     */
    public function allMeta(int $postId): array
    {
        return $this->postMeta[$postId] ?? [];
    }

    public function termMeta(int $termId, string $key, ?string $default = null): ?string
    {
        $value = $this->termMeta[$termId][$key] ?? $default;

        return $value === null ? null : (string) $value;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function termsOf(string $taxonomy): array
    {
        $ttByTerm = [];

        foreach ($this->termTaxonomies as $tt) {
            if (($tt['taxonomy'] ?? '') === $taxonomy) {
                $ttByTerm[(int) $tt['term_id']] = $tt;
            }
        }

        $rows = [];

        foreach ($ttByTerm as $termId => $tt) {
            $term = $this->terms[$termId] ?? null;

            if ($term === null) {
                continue;
            }

            $rows[] = [
                'term_id' => $termId,
                'term_taxonomy_id' => (int) $tt['term_taxonomy_id'],
                'name' => (string) $term['name'],
                'slug' => (string) $term['slug'],
                'parent' => (int) ($tt['parent'] ?? 0),
                'description' => (string) ($tt['description'] ?? ''),
                'count' => (int) ($tt['count'] ?? 0),
            ];
        }

        usort($rows, function (array $a, array $b): int {
            if ($a['parent'] === $b['parent']) {
                return $a['term_id'] <=> $b['term_id'];
            }

            return $a['parent'] <=> $b['parent'];
        });

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function objectTerms(int $objectId, string $taxonomy): array
    {
        $ttIds = [];

        foreach ($this->termRelationships as $rel) {
            if ((int) $rel['object_id'] === $objectId) {
                $ttIds[] = (int) $rel['term_taxonomy_id'];
            }
        }

        $wanted = [];

        foreach ($this->termTaxonomies as $tt) {
            if (($tt['taxonomy'] ?? '') === $taxonomy && in_array((int) $tt['term_taxonomy_id'], $ttIds, true)) {
                $wanted[] = $tt;
            }
        }

        $rows = [];

        foreach ($wanted as $tt) {
            $term = $this->terms[(int) $tt['term_id']] ?? null;

            if ($term === null) {
                continue;
            }

            $rows[] = [
                'term_id' => (int) $tt['term_id'],
                'term_taxonomy_id' => (int) $tt['term_taxonomy_id'],
                'name' => (string) $term['name'],
                'slug' => (string) $term['slug'],
            ];
        }

        return $rows;
    }

    public function userMeta(int $userId, string $key, ?string $default = null): ?string
    {
        $value = $this->userMeta[$userId][$key] ?? $default;

        return $value === null ? null : (string) $value;
    }

    /**
     * WP 0000-00-00 ve timezone kaymali -0001 tarihlerini MySQL'e yazma.
     * Yayinli iceriklerin slug'i degismez; tarih yoksa null doner.
     */
    public static function datetime(mixed $value): ?string
    {
        if ($value instanceof DateTimeImmutable) {
            return $value->format('Y-m-d H:i:s');
        }

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        if ($value === '' || str_starts_with($value, '0000-00-00') || str_starts_with($value, '-')) {
            return null;
        }

        try {
            $date = new DateTimeImmutable($value);
        } catch (Throwable) {
            return null;
        }

        if ((int) $date->format('Y') < 1970) {
            return null;
        }

        return $date->format('Y-m-d H:i:s');
    }

    /**
     * Canli URL'ler WP post_name ile birebir kalir. Bos slug yalnizca taslaklarda
     * gorulur; o zaman benzersiz bir yedek uretilir.
     */
    public static function slug(string $postName, string $title, int $id): string
    {
        $slug = trim($postName);

        if ($slug !== '') {
            return $slug;
        }

        $fromTitle = Str::slug(html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return ($fromTitle !== '' ? $fromTitle : 'icerik').'-'.$id;
    }

    /**
     * WP serialize / JSON / duz metin.
     */
    public static function maybeUnserialize(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        if (str_starts_with($value, '{') || str_starts_with($value, '[')) {
            $json = json_decode($value, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                return $json;
            }
        }

        if (! preg_match('/^(a|O|s|i|d|b|N):/', $value)) {
            return $value;
        }

        $unserialized = @unserialize($value, ['allowed_classes' => false]);

        return $unserialized === false && $value !== 'b:0;' ? $value : $unserialized;
    }
}
