<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Redirect;
use App\Models\UrlMap;

class RedirectGraphAuditor
{
    /**
     * @return list<array{type: string, source: string, detail: string}>
     */
    public function audit(): array
    {
        $redirects = Redirect::query()->active()->orderBy('position')->orderBy('id')->get();
        $graph = [];
        $issues = [];

        foreach ($redirects as $redirect) {
            if ($redirect->target_path === null) {
                continue;
            }

            $source = $this->normalize((string) $redirect->source_path);
            $target = $this->normalize((string) $redirect->target_path);

            $isSelfTarget = $redirect->is_regex
                ? $redirect->source_path === $redirect->target_path
                : $this->isLocalPath((string) $redirect->target_path) && $source === $target;

            if ($isSelfTarget) {
                $issues[] = ['type' => 'self', 'source' => $source, 'detail' => $target];
            }

            if (! $redirect->is_regex && $this->isLocalPath((string) $redirect->target_path)) {
                $graph[$source] = $target;
            }
        }

        foreach ($graph as $source => $target) {
            if (isset($graph[$target]) && $source !== $target) {
                $issues[] = ['type' => 'chain', 'source' => $source, 'detail' => $source.' -> '.$target.' -> '.$graph[$target]];
            }

            $visited = [];
            $cursor = $source;

            while (isset($graph[$cursor])) {
                if (isset($visited[$cursor])) {
                    $cycle = array_keys($visited);
                    $cycle[] = $cursor;
                    $issues[] = ['type' => 'loop', 'source' => $source, 'detail' => implode(' -> ', $cycle)];

                    break;
                }

                $visited[$cursor] = true;
                $cursor = $graph[$cursor];
            }
        }

        return $this->unique($issues);
    }

    private function normalize(string $path): string
    {
        $urlPath = parse_url($path, PHP_URL_PATH);

        return UrlMap::normalize(is_string($urlPath) ? $urlPath : $path);
    }

    private function isLocalPath(string $target): bool
    {
        return str_starts_with($target, '/') && ! str_starts_with($target, '//');
    }

    /**
     * @param  list<array{type: string, source: string, detail: string}>  $issues
     * @return list<array{type: string, source: string, detail: string}>
     */
    private function unique(array $issues): array
    {
        $seen = [];

        return array_values(array_filter($issues, function (array $issue) use (&$seen): bool {
            $key = $issue['type'].'|'.$issue['detail'];

            if (isset($seen[$key])) {
                return false;
            }

            return $seen[$key] = true;
        }));
    }
}
