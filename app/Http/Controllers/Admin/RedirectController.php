<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Redirect;
use App\Services\Seo\RedirectWriter;
use App\Support\Audit\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RedirectController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly RedirectWriter $writer,
    ) {}

    public function index(Request $request): View
    {
        $redirects = Redirect::query()
            ->when($request->string('q')->value(), function (Builder $query, string $term): void {
                $query->where(function (Builder $q) use ($term): void {
                    $q->where('source_path', 'like', "%{$term}%")
                        ->orWhere('target_path', 'like', "%{$term}%")
                        ->orWhere('notes', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('active'), fn (Builder $q) => $q->where('is_active', $request->boolean('active')))
            ->orderBy('position')
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();

        return view('admin.redirects.index', compact('redirects'));
    }

    public function create(): View
    {
        return view('admin.redirects.create', ['redirect' => new Redirect]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $redirect = Redirect::query()->create($data);

        $this->logger->log('redirect.created', "Yönlendirme eklendi: {$redirect->source_path}", $redirect);

        return redirect()->route('admin.redirects.index')->with('status', 'Yönlendirme eklendi.');
    }

    public function edit(Redirect $redirect): View
    {
        return view('admin.redirects.edit', compact('redirect'));
    }

    public function update(Request $request, Redirect $redirect): RedirectResponse
    {
        $redirect->update($this->validated($request, $redirect));

        $this->logger->log('redirect.updated', "Yönlendirme güncellendi: {$redirect->source_path}", $redirect);

        return redirect()->route('admin.redirects.index')->with('status', 'Yönlendirme güncellendi.');
    }

    public function destroy(Redirect $redirect): RedirectResponse
    {
        $path = $redirect->source_path;
        $redirect->delete();

        $this->logger->log('redirect.deleted', "Yönlendirme silindi: {$path}");

        return redirect()->route('admin.redirects.index')->with('status', 'Yönlendirme silindi.');
    }

    public function sync(): RedirectResponse
    {
        $count = $this->writer->syncLegacyRules();

        $this->logger->log('redirect.synced', "MU-plugin SEO kuralları senkronlandı ({$count})");

        return back()->with('status', "{$count} yerleşik kural senkronlandı.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Redirect $redirect = null): array
    {
        $data = $request->validate([
            'source_path' => [
                'required',
                'string',
                'max:500',
                Rule::unique('redirects', 'source_path')->where(fn ($q) => $q->where('is_regex', $request->boolean('is_regex')))
                    ->ignore($redirect?->id),
            ],
            'target_path' => ['nullable', 'string', 'max:500'],
            'status_code' => ['required', 'integer', Rule::in([301, 302, 307, 308, 410])],
            'is_regex' => ['boolean'],
            'is_active' => ['boolean'],
            'position' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'source_path.unique' => 'Bu kaynak adres için aynı türde bir kural zaten var.',
        ]);

        $data['is_regex'] = $request->boolean('is_regex');
        $data['is_active'] = $request->boolean('is_active', true);
        $data['position'] = (int) ($data['position'] ?? 0);
        $data['source'] = $redirect?->source ?? 'manual';

        if ($data['source_path'] !== '' && ! $data['is_regex']) {
            $data['source_path'] = str_starts_with($data['source_path'], '/') ? $data['source_path'] : '/'.$data['source_path'];
            if (! str_ends_with($data['source_path'], '/')) {
                $data['source_path'] .= '/';
            }
        }

        if (filled($data['target_path']) && ! str_starts_with((string) $data['target_path'], 'http') && ! $data['is_regex']) {
            $target = (string) $data['target_path'];
            $target = str_starts_with($target, '/') ? $target : '/'.$target;
            $data['target_path'] = str_ends_with($target, '/') ? $target : $target.'/';
        }

        return $data;
    }
}
