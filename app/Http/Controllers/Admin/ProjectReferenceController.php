<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProjectReference;
use App\Support\Audit\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProjectReferenceController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(): View
    {
        return view('admin.project-references.index', [
            'items' => ProjectReference::query()->orderBy('position')->orderByDesc('id')->paginate(30),
        ]);
    }

    public function create(): View
    {
        return view('admin.project-references.form', ['item' => new ProjectReference]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $item = ProjectReference::query()->create($data);
        $this->logger->log('project_reference.created', $item->title, $item);

        return redirect()->route('admin.project-references.index')->with('status', 'Referans eklendi.');
    }

    public function edit(ProjectReference $projectReference): View
    {
        return view('admin.project-references.form', ['item' => $projectReference]);
    }

    public function update(Request $request, ProjectReference $projectReference): RedirectResponse
    {
        $projectReference->update($this->validated($request, $projectReference));
        $this->logger->log('project_reference.updated', $projectReference->title, $projectReference);

        return back()->with('status', 'Referans kaydedildi.');
    }

    public function destroy(ProjectReference $projectReference): RedirectResponse
    {
        $title = $projectReference->title;
        $projectReference->delete();
        $this->logger->log('project_reference.deleted', $title);

        return back()->with('status', 'Referans silindi.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?ProjectReference $item = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'string', 'max:190'],
            'client' => ['nullable', 'string', 'max:190'],
            'location' => ['nullable', 'string', 'max:190'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'body' => ['nullable', 'string', 'max:50000'],
            'cover_url' => ['nullable', 'string', 'max:500'],
            'is_published' => ['sometimes', 'boolean'],
            'position' => ['nullable', 'integer', 'min:0'],
        ]);

        $data['slug'] = $data['slug'] ?: Str::slug($data['title']);
        $data['is_published'] = $request->boolean('is_published');
        $data['position'] = (int) ($data['position'] ?? 0);

        return $data;
    }
}
