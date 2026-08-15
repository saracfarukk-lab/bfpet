<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\ProjectReference;
use App\Services\Seo\SeoRenderer;
use Illuminate\View\View;

class ProjectReferenceController extends Controller
{
    public function __construct(private readonly SeoRenderer $seo) {}

    public function index(): View
    {
        $items = ProjectReference::query()
            ->where('is_published', true)
            ->orderBy('position')
            ->orderByDesc('id')
            ->paginate(12);

        return view('site.project-references.index', [
            'items' => $items,
            'seo' => $this->seo->utility('Referans projeler', '/referanslar/'),
        ]);
    }

    public function show(string $slug): View
    {
        $item = ProjectReference::query()
            ->where('is_published', true)
            ->where('slug', $slug)
            ->firstOrFail();

        return view('site.project-references.show', [
            'item' => $item,
            'seo' => $this->seo->utility($item->title, '/referanslar/'.$item->slug.'/'),
        ]);
    }
}
